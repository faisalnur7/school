<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassScheduleIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_tabs_and_filters_narrow_the_list_and_counts(): void
    {
        ClassSchedule::query()->delete();
        $slot = fn ($name, $kind, $active) => ClassSchedule::create([
            'name' => $name, 'kind' => $kind, 'start_time' => '08:00', 'end_time' => '08:30',
            'sort_order' => 1, 'is_active' => $active,
        ]);
        $slot('Alpha period', 'teaching', true);
        $slot('Bravo period', 'teaching', false);
        $slot('Charlie break', 'tiffin', true);

        $this->actingAs(User::factory()->create(['is_super_admin' => true]));

        $response = $this->get(route('class-schedules.index', ['kind' => 'teaching', 'status' => 'inactive']))->assertOk();
        $this->assertSame(['all' => 2, 'active' => 1, 'inactive' => 1], $response->viewData('tabCounts'));
        $this->assertSame(['Bravo period'], $response->viewData('schedules')->pluck('name')->all());

        $response = $this->get(route('class-schedules.index', ['search' => 'Charlie', 'status' => 'nonsense']))->assertOk();
        $this->assertSame('all', $response->viewData('status'));
        $this->assertSame(['Charlie break'], $response->viewData('schedules')->pluck('name')->all());
    }
}
