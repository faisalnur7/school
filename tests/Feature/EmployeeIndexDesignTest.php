<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeIndexDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_actions_use_the_shared_row_actions_menu(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($user)
            ->get(route('hr.employees.index'))
            ->assertOk()
            ->assertDontSee('employee-action-btn', false);
    }
}
