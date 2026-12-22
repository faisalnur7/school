<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Carbon\Carbon;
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

    /** Students only in 2026 and only in 2027, with 2026 the current session. */
    private function twoSessions(): array
    {
        Carbon::setTestNow('2026-12-09');
        $admin = User::factory()->create(['is_super_admin' => true]);
        $s2026 = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $s2027 = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Play', 'name_bn' => 'Play', 'status' => 1]);
        foreach ([[$s2026, 'Twenty Six Kid'], [$s2027, 'Twenty Seven Kid']] as $i => [$session, $name]) {
            $student = Student::create(['full_name_en' => $name, 'student_cid' => 'S-'.$i, 'gender' => 1, 'status' => 1]);
            StudentAcademicInformation::create(['student_id' => $student->id, 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'roll' => (string) ($i + 1), 'is_current' => true]);
        }

        return [$admin, $s2026, $s2027];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_opens_on_the_current_session(): void
    {
        [$admin, $s2026] = $this->twoSessions();

        $html = $this->actingAs($admin)->get(route('students.index'))
            ->assertOk()
            ->assertSee('Twenty Six Kid')
            ->assertDontSee('Twenty Seven Kid')
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$s2026->id.'" selected>\s*Session 2026/', $html);
    }

    public function test_all_sessions_lists_everyone(): void
    {
        [$admin] = $this->twoSessions();

        $html = $this->actingAs($admin)->get(route('students.index', ['academic_session_id' => 'all', 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Twenty Six Kid')
            ->assertSee('Twenty Seven Kid')
            ->getContent();

        $this->assertStringContainsString('<option value="all" selected>', $html);
    }

    public function test_picking_another_session_shows_only_its_students(): void
    {
        [$admin, , $s2027] = $this->twoSessions();

        $this->actingAs($admin)->get(route('students.index', ['academic_session_id' => $s2027->id]))
            ->assertOk()
            ->assertSee('Twenty Seven Kid')
            ->assertDontSee('Twenty Six Kid');
    }
}
