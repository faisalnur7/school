<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationsFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function chatUser(string $name = 'Person'): User
    {
        return $this->grantPermissions(User::factory()->create(['name' => $name]), 'view_communications');
    }

    private function conversation(array $users, bool $group = false, ?string $name = null): ChatConversation
    {
        $conversation = ChatConversation::create([
            'name' => $name,
            'is_group' => $group,
            'created_by_user_id' => $users[0]->id,
        ]);

        foreach ($users as $index => $user) {
            $conversation->participants()->attach($user->id, ['is_admin' => $index === 0, 'last_read_at' => now()->subHour()]);
        }

        return $conversation;
    }

    private function message(ChatConversation $conversation, User $sender, string $body = 'Hi'): ChatMessage
    {
        return ChatMessage::create(['chat_conversation_id' => $conversation->id, 'sender_id' => $sender->id, 'body' => $body]);
    }

    public function test_only_people_who_can_open_chat_are_listed_or_added(): void
    {
        $me = $this->chatUser('Me');
        $colleague = $this->chatUser('Colleague');
        $student = User::factory()->create(['name' => 'Student']);

        $ids = collect($this->actingAs($me)->getJson(route('communications.index'))->assertOk()->json('users'))->pluck('id');
        $this->assertTrue($ids->contains($colleague->id));
        $this->assertFalse($ids->contains($student->id));

        $this->postJson(route('communications.conversations.store'), ['participant_id' => $student->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('participant_ids');
        $this->assertDatabaseCount('chat_conversations', 0);
    }

    public function test_an_old_chat_with_someone_who_cannot_open_it_takes_no_new_messages(): void
    {
        $me = $this->chatUser();
        $conversation = $this->conversation([$me, User::factory()->create()]);

        $this->actingAs($me)->getJson(route('communications.conversations.show', $conversation))
            ->assertOk()
            ->assertJsonPath('conversation.can_send', false);

        $this->postJson(route('communications.messages.store', $conversation), ['body' => 'Hello?'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('body');

        $this->get(route('communications.index', ['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee('new messages cannot be sent');
    }

    public function test_edits_and_deletes_raise_the_revision_the_other_screen_watches(): void
    {
        $me = $this->chatUser();
        $other = $this->chatUser();
        $conversation = $this->conversation([$me, $other]);
        $first = $this->message($conversation, $me, 'first');
        $this->message($conversation, $me, 'latest');

        $this->actingAs($me)->patchJson(route('communications.messages.update', [$conversation, $first]), ['body' => 'changed'])->assertOk();
        $this->assertSame(1, (int) $conversation->fresh()->revision);

        $this->deleteJson(route('communications.messages.destroy', [$conversation, $first]))->assertOk();
        $this->assertSame(2, (int) $conversation->fresh()->revision);

        $this->actingAs($other)->getJson(route('communications.conversations.show', $conversation))
            ->assertJsonPath('conversation.revision', 2);
    }

    public function test_unread_messages_show_on_the_sidebar_until_the_chat_is_opened(): void
    {
        $me = $this->chatUser();
        $other = $this->chatUser();
        $conversation = $this->conversation([$me, $other]);
        $this->message($conversation, $other);
        $this->message($conversation, $other);
        $this->message($conversation, $me);

        $this->assertSame(2, ChatMessage::unreadCountFor($me->id));

        $this->actingAs($me)->getJson(route('communications.conversations.show', $conversation))->assertOk();
        $this->assertSame(0, ChatMessage::unreadCountFor($me->id));

        $this->get(route('communications.index'))->assertOk()->assertSee('data-chat-nav-badge', false);
    }

    public function test_older_messages_can_be_loaded(): void
    {
        $me = $this->chatUser();
        $conversation = $this->conversation([$me, $this->chatUser()]);
        foreach (range(1, 205) as $number) {
            $this->message($conversation, $me, "Message {$number}");
        }

        $this->actingAs($me);
        $newest = $this->getJson(route('communications.conversations.show', $conversation))->assertJsonPath('has_older', true)->json('messages');
        $this->assertSame('Message 6', $newest[0]['body']);

        $all = $this->getJson(route('communications.conversations.show', $conversation) . '?older_than=' . $newest[0]['id'])
            ->assertJsonPath('has_older', false)
            ->json('messages');
        $this->assertCount(205, $all);
        $this->assertSame('Message 1', $all[0]['body']);

        $this->get(route('communications.index', ['conversation' => $conversation->id]))->assertSee('Load older messages');
    }

    public function test_older_chats_can_be_listed(): void
    {
        $me = $this->chatUser();
        $other = $this->chatUser();
        foreach (range(1, 14) as $number) {
            $this->conversation([$me, $other]);
        }

        $this->actingAs($me);
        $this->getJson(route('communications.index'))->assertJsonCount(12, 'conversations')->assertJsonPath('has_more_chats', true);
        $this->getJson(route('communications.index', ['chats' => 24]))->assertJsonCount(14, 'conversations')->assertJsonPath('has_more_chats', false);
    }

    public function test_group_admin_can_rename_add_and_remove_and_members_can_leave(): void
    {
        $admin = $this->chatUser('Ada');
        $member = $this->chatUser('Ben');
        $new = $this->chatUser('Cat');
        $group = $this->conversation([$admin, $member], true, 'Old name');

        $this->actingAs($admin)->patchJson(route('communications.conversations.update', $group), ['name' => 'Teachers'])->assertOk();
        $this->postJson(route('communications.participants.store', $group), ['participant_ids' => [$new->id]])->assertOk();
        $this->deleteJson(route('communications.participants.destroy', [$group, $member]))->assertOk();

        $this->assertSame('Teachers', $group->fresh()->name);
        $this->assertEqualsCanonicalizing([$admin->id, $new->id], $group->participants()->pluck('users.id')->all());
        $this->assertSame(
            ['Ada renamed the group to “Teachers”', 'Ada added Cat', 'Ada removed Ben'],
            $group->messages()->where('is_system', true)->orderBy('id')->pluck('body')->all()
        );

        // Removed people lose access; the last admin leaving passes the role on.
        $this->actingAs($member)->getJson(route('communications.conversations.show', $group))->assertForbidden();
        $this->actingAs($admin)->deleteJson(route('communications.participants.destroy', [$group, $admin]))->assertOk();
        $this->assertTrue((bool) $group->participants()->where('users.id', $new->id)->first()->pivot->is_admin);

        $this->actingAs($new)->deleteJson(route('communications.participants.destroy', [$group, $new]))->assertOk();
        $this->assertDatabaseMissing('chat_conversations', ['id' => $group->id]);
    }

    public function test_only_group_admins_manage_a_group(): void
    {
        $admin = $this->chatUser();
        $member = $this->chatUser();
        $group = $this->conversation([$admin, $member], true, 'Group');
        $direct = $this->conversation([$admin, $member]);

        $this->actingAs($member);
        $this->patchJson(route('communications.conversations.update', $group), ['name' => 'Mine'])->assertForbidden();
        $this->postJson(route('communications.participants.store', $group), ['participant_ids' => [$this->chatUser()->id]])->assertForbidden();
        $this->deleteJson(route('communications.participants.destroy', [$group, $admin]))->assertForbidden();

        $this->actingAs($admin);
        $this->patchJson(route('communications.conversations.update', $direct), ['name' => 'No'])->assertNotFound();
        $this->deleteJson(route('communications.participants.destroy', [$direct, $admin]))->assertNotFound();
    }
}
