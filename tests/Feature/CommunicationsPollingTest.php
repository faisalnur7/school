<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationsPollingTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_show_returns_only_messages_after_the_given_id_for_polling(): void
    {
        $viewer = $this->grantPermissions(User::factory()->create(), 'view_communications');
        $sender = $this->grantPermissions(User::factory()->create(), 'view_communications');

        $conversation = ChatConversation::create([
            'name' => null,
            'is_group' => false,
            'created_by_user_id' => $viewer->id,
        ]);

        $conversation->participants()->attach([
            $viewer->id => [
                'is_admin' => true,
                'last_read_at' => now(),
            ],
            $sender->id => [
                'is_admin' => false,
                'last_read_at' => now(),
            ],
        ]);

        $firstMessage = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'First message',
            'is_system' => false,
        ]);

        $secondMessage = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'Second message',
            'is_system' => false,
        ]);

        $response = $this->actingAs($viewer)->getJson(route('communications.conversations.show', [
            'conversation' => $conversation->id,
            'after_id' => $firstMessage->id,
        ]));

        $response->assertOk();
        $response->assertJsonCount(1, 'messages');
        $response->assertJsonPath('messages.0.id', $secondMessage->id);
        $response->assertJsonPath('conversation.id', $conversation->id);
    }

    public function test_a_long_conversation_loads_its_newest_messages_oldest_first(): void
    {
        $viewer = $this->grantPermissions(User::factory()->create(), 'view_communications');

        $conversation = ChatConversation::create(['name' => null, 'is_group' => false, 'created_by_user_id' => $viewer->id]);
        $conversation->participants()->attach([$viewer->id => ['is_admin' => true, 'last_read_at' => now()]]);

        $start = now()->subDay();
        ChatMessage::insert(array_map(fn (int $n) => [
            'chat_conversation_id' => $conversation->id,
            'sender_id' => $viewer->id,
            'body' => "Message {$n}",
            'is_system' => false,
            'created_at' => $start->copy()->addSeconds($n),
            'updated_at' => $start->copy()->addSeconds($n),
        ], range(1, 205)));

        $messages = $this->actingAs($viewer)
            ->getJson(route('communications.conversations.show', $conversation))
            ->assertOk()
            ->json('messages');

        $this->assertCount(200, $messages);
        $this->assertSame('Message 6', $messages[0]['body']);
        $this->assertSame('Message 205', $messages[199]['body']);
    }
}
