<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentListSessionFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_filter_lists_inactive_sessions_newest_first(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        AcademicSession::create(['name_en' => 'Session-Past', 'name_bn' => 'Session-Past', 'status' => 0]);
        AcademicSession::create(['name_en' => 'Session-Current', 'name_bn' => 'Session-Current', 'status' => 1]);

        $this->actingAs($admin)->get(route('students.index'))
            ->assertOk()
            ->assertSeeInOrder(['Session-Current', 'Session-Past']);
    }
}
