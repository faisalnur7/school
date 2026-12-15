<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\AttendanceItem;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\TeacherSectionAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyAttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_lists_every_section_with_counts_and_absentees(): void
    {
        $user = $this->grantPermissions(User::factory()->create(), 'view_attendance', 'view_card_monthly_attendance_report', 'manage_teacher_section_assignments');
        [$session, $six, $seven] = $this->school();

        $attendance = Attendance::create(['session_id' => $session->id, 'class_id' => $six->school_class_id, 'section_id' => $six->id, 'date' => '2026-05-10', 'taken_by' => $user->id]);
        foreach (StudentAcademicInformation::where('section_id', $six->id)->orderBy('roll')->get() as $index => $info) {
            AttendanceItem::create(['attendance_id' => $attendance->id, 'student_id' => $info->student_id, 'status' => $index === 0 ? 'absent' : 'present']);
        }

        $response = $this->actingAs($user)->get('/teacher/attendance/report/daily?date=2026-05-10&session_id='.$session->id)->assertOk();

        $rows = $response->viewData('rows');
        $this->assertSame([$six->id, $seven->id], $rows->pluck('section.id')->all());
        $this->assertSame(1, $rows[0]['present']);
        $this->assertSame(['11'], $rows[0]['absent']->pluck('roll')->map(fn ($roll) => (string) $roll)->all());
        $this->assertNull($rows[1]['attendance']);
        $this->assertSame(['students' => 3, 'present' => 1, 'absent' => 1, 'taken' => 1, 'sections' => 2], $response->viewData('totals'));
        $response->assertSee('Not taken');
    }

    public function test_restricted_teacher_sees_only_assigned_sections(): void
    {
        $teacher = $this->grantPermissions(User::factory()->create(), 'view_attendance', 'view_card_monthly_attendance_report');
        [$session, $six] = $this->school();
        TeacherSectionAssignment::create(['user_id' => $teacher->id, 'session_id' => $session->id, 'class_id' => $six->school_class_id, 'section_id' => $six->id]);

        $rows = $this->actingAs($teacher)->get('/teacher/attendance/report/daily?session_id='.$session->id)->assertOk()->viewData('rows');

        $this->assertSame([$six->id], $rows->pluck('section.id')->all());
    }

    public function test_report_downloads_as_pdf(): void
    {
        $user = $this->grantPermissions(User::factory()->create(), 'view_attendance', 'view_card_monthly_attendance_report', 'manage_teacher_section_assignments');
        [$session] = $this->school();

        $response = $this->actingAs($user)->get('/teacher/attendance/report/daily/pdf?date=2026-05-10&session_id='.$session->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_report_needs_the_report_permission(): void
    {
        $teacher = $this->grantPermissions(User::factory()->create(), 'view_attendance');

        $this->actingAs($teacher)->get('/teacher/attendance/report/daily')->assertForbidden();
    }

    /** Two sections in two classes: two students in the first, one in the second. */
    private function school(): array
    {
        $session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $sections = [];
        foreach (['Six' => ['11', '12'], 'Seven' => ['21']] as $name => $rolls) {
            $class = SchoolClass::create(['name_bn' => $name, 'name_en' => $name, 'status' => 1]);
            $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
            foreach ($rolls as $roll) {
                StudentAcademicInformation::create([
                    'student_id' => Student::create(['full_name_en' => 'Student '.$roll])->id,
                    'academic_session_id' => $session->id,
                    'school_class_id' => $class->id,
                    'section_id' => $section->id,
                    'roll' => $roll,
                ]);
            }
            $sections[] = $section;
        }

        return [$session, ...$sections];
    }
}
