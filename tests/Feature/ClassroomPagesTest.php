<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassroomPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_rooms_with_total_seats_and_search(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        Classroom::create(['name_en' => 'Room 101', 'name_bn' => 'রুম ১০১', 'capacity' => 40, 'location' => 'Main building']);
        Classroom::create(['name_en' => 'Lab', 'name_bn' => 'ল্যাব', 'capacity' => 20, 'location' => 'Annex']);

        $this->actingAs($user)->get(route('classrooms.index'))
            ->assertOk()->assertSee('Room 101')->assertSee('Lab')->assertSee('<strong>60</strong>', false);

        $this->actingAs($user)->get(route('classrooms.index', ['search' => 'Annex']))
            ->assertOk()->assertSee('Lab')->assertDontSee('Room 101')->assertSee('<strong>20</strong>', false);
    }

    public function test_create_and_edit_forms_render(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $room = Classroom::create(['name_en' => 'Room 7', 'name_bn' => 'রুম ৭', 'capacity' => 30]);

        $this->actingAs($user)->get(route('classrooms.create'))
            ->assertOk()->assertSee(route('classrooms.store'), false);
        $this->actingAs($user)->get(route('classrooms.edit', $room->id))
            ->assertOk()->assertSee(route('classrooms.update', $room->id), false)->assertSee('Room 7');
    }
}
