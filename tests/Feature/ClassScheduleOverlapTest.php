<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassScheduleOverlapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Migrations seed default periods; these tests define their own.
        ClassSchedule::query()->delete();
    }

    private function slot(string $name, string $start, string $end): ClassSchedule
    {
        return ClassSchedule::create([
            'name' => $name, 'kind' => 'teaching', 'start_time' => $start,
            'end_time' => $end, 'sort_order' => 1, 'is_active' => true,
        ]);
    }

    private function input(string $start, string $end): array
    {
        return ['name' => 'Typed name', 'kind' => 'teaching', 'start_time' => $start, 'end_time' => $end, 'sort_order' => 2, 'is_active' => 1];
    }

    public function test_overlapping_create_returns_to_the_form_with_an_error_and_input(): void
    {
        $this->slot('1st Period', '08:30', '09:15');

        $this->actingAs(User::factory()->create(['is_super_admin' => true]))
            ->from(route('class-schedules.create'))
            ->post(route('class-schedules.store'), $this->input('09:00', '09:45'))
            ->assertRedirect(route('class-schedules.create'))
            ->assertSessionHasErrors(['start_time' => 'This time overlaps 1st Period (8:30 AM – 9:15 AM).'])
            ->assertSessionHasInput('name', 'Typed name');

        $this->assertSame(1, ClassSchedule::count());
    }

    public function test_overlapping_update_returns_to_the_form_and_changes_nothing(): void
    {
        $this->slot('1st Period', '08:30', '09:15');
        $second = $this->slot('2nd Period', '09:15', '10:00');

        $this->actingAs(User::factory()->create(['is_super_admin' => true]))
            ->from(route('class-schedules.edit', $second->id))
            ->post(route('class-schedules.update', $second->id), $this->input('09:00', '10:00'))
            ->assertRedirect(route('class-schedules.edit', $second->id))
            ->assertSessionHasErrors('start_time')
            ->assertSessionHasInput('name', 'Typed name');

        $this->assertSame('2nd Period', $second->fresh()->name);
    }
}
