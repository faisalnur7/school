<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AdmissionExam;
use App\Models\AdmissionFormSale;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;
use App\Models\User;
use App\Services\StudentStrengthReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentStrengthReportTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $s2026;
    private AcademicSession $s2027;
    private SchoolClass $one;
    private SchoolClass $two;
    private int $cid = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->s2026 = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $this->s2027 = AcademicSession::create(['name_bn' => '2027', 'name_en' => '2027', 'status' => 1]);
        $this->one = SchoolClass::create(['name_bn' => 'One', 'name_en' => 'One', 'status' => 1, 'order' => 1]);
        $this->two = SchoolClass::create(['name_bn' => 'Two', 'name_en' => 'Two', 'status' => 1, 'order' => 2]);
        SchoolClass::create(['name_bn' => 'Ten', 'name_en' => 'Ten', 'status' => 1, 'order' => 3]);

        // 2026: One has A, B, C (C drops out); Two has D (transferred out).
        $a = $this->enrol($this->s2026, $this->one, 'new_admission');
        $b = $this->enrol($this->s2026, $this->one, 'new_admission');
        $c = $this->enrol($this->s2026, $this->one, 'new_admission');
        $d = $this->enrol($this->s2026, $this->two, 'new_admission');
        $this->checkOut($c, 'dropout', '2026-06-01');
        $this->checkOut($d, 'transferred', '2026-07-01');

        // 2027: A promoted to Two, B kept back in One, E new in One, F and G new in Two.
        $this->enrol($this->s2027, $this->two, 'promoted', $a->student_id);
        $this->enrol($this->s2027, $this->one, 'retained', $b->student_id);
        $this->enrol($this->s2027, $this->one, 'new_admission');
        $f = $this->enrol($this->s2027, $this->two, 'new_admission');
        $g = $this->enrol($this->s2027, $this->two, 'new_admission');
        // F drops out on 1 Mar and comes back on 1 Apr; G transfers out on 1 Feb.
        $this->checkOut($f, 'dropout', '2027-03-01');
        $this->log($f, 'restore', 'dropout', '2027-04-01');
        $f->update(['academic_status' => 'active', 'is_current' => true, 'checkout_date' => null]);
        $this->checkOut($g, 'transferred', '2027-02-01');

        // Forms for 2027: two counter sales for One (one cancelled), one paid online application for Two.
        $this->formSale($this->one);
        $this->formSale($this->one, cancelled: true);
        $exam = AdmissionExam::create(['name' => 'Admission Test 2027', 'academic_session_id' => $this->s2027->id, 'exam_date' => '2026-12-15', 'form_fee' => 500, 'status' => true]);
        $application = AdmissionApplication::create([
            'admission_exam_id' => $exam->id, 'application_number' => '0001', 'application_no' => '0001',
            'academic_session_id' => $this->s2027->id, 'school_class_id' => $this->two->id, 'class_id' => $this->two->id,
            'full_name_en' => 'Online Applicant', 'applicant_data' => ['full_name_en' => 'Online Applicant'], 'payment_status' => 'paid',
        ]);
        $application->payment()->create(['amount' => 500, 'status' => 'paid', 'paid_at' => now()]);
    }

    public function test_rows_follow_the_sheet_and_count_leavers_by_date(): void
    {
        $report = app(StudentStrengthReport::class)->build($this->s2027, Carbon::parse('2027-03-15'));

        $this->assertSame('2026', $report['previous']->name_en);
        $this->assertSame(['One', 'Two'], $report['rows']->pluck('name')->all(), 'Classes with nothing in them are hidden.');

        $this->assertRow($report, 'One', [
            'prev' => 3, 'prev_dropout' => 1, 'available' => 2, 'seat' => 1, 'forms' => 1,
            'fresh' => 1, 'total' => 2, 'dropout' => 0, 'other_left' => 0, 'present' => 2,
        ]);
        $this->assertRow($report, 'Two', [
            'prev' => 1, 'prev_dropout' => 0, 'available' => 1, 'seat' => 1, 'forms' => 1,
            'fresh' => 2, 'total' => 3, 'dropout' => 1, 'other_left' => 1, 'present' => 1,
        ]);
        $this->assertSame(['prev' => 4, 'prev_dropout' => 1, 'available' => 3, 'seat' => 2, 'forms' => 2, 'fresh' => 3, 'total' => 5, 'dropout' => 1, 'other_left' => 1, 'present' => 3], $report['totals']);
    }

    public function test_a_dropout_who_came_back_is_not_counted_after_returning(): void
    {
        $report = app(StudentStrengthReport::class)->build($this->s2027, Carbon::parse('2027-05-01'));

        $this->assertRow($report, 'Two', ['dropout' => 0, 'other_left' => 1, 'present' => 2]);
        $this->assertSame($report['active_now'], $report['totals']['present'], 'Present total matches the students active now.');
    }

    public function test_a_session_without_a_previous_year_shows_blanks_for_last_year(): void
    {
        $report = app(StudentStrengthReport::class)->build($this->s2026, Carbon::parse('2026-12-31'));

        $this->assertNull($report['previous']);
        $this->assertRow($report, 'One', ['prev' => null, 'prev_dropout' => null, 'available' => null, 'fresh' => 3, 'dropout' => 1, 'present' => 2]);
        $this->assertNull($report['totals']['prev']);
    }

    public function test_empty_classes_can_be_shown(): void
    {
        $report = app(StudentStrengthReport::class)->build($this->s2027, Carbon::parse('2027-03-15'), hideEmpty: false);

        $this->assertSame(['One', 'Two', 'Ten'], $report['rows']->pluck('name')->all());
    }

    public function test_page_and_pdf_render_for_staff_with_the_permission_only(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)
            ->get(route('students.strength-report', ['academic_session_id' => $this->s2027->id, 'as_of' => '2027-03-15']))
            ->assertOk()
            ->assertSee('Student Strength Report')
            ->assertSee('Compared with session 2026')
            ->assertSee('Seat confirmation');

        $this->actingAs($admin)
            ->get(route('students.strength-report.pdf', ['academic_session_id' => $this->s2027->id, 'as_of' => '2027-03-15']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // The table now lives in Annual Survey Report 10, so the hub no longer links to this page.
        $this->actingAs($admin)->get(route('students.hub'))->assertOk()->assertDontSee(route('students.strength-report'));
        $this->actingAs($admin)->get(route('reports.hub'))->assertOk()->assertDontSee('Student Strength');

        $role = Role::create(['name' => 'Reports Viewer']);
        $role->permissions()->attach(Permission::create(['name' => 'view_reports_hub', 'display_name' => 'View Reports Hub']));
        $viewer = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($viewer)->get(route('students.strength-report'))->assertForbidden();
    }

    private function assertRow(array $report, string $class, array $expected): void
    {
        $row = $report['rows']->firstWhere('name', $class);
        $this->assertNotNull($row, "No row for {$class}.");
        foreach ($expected as $column => $value) {
            $this->assertSame($value, $row[$column], "{$class} · {$column}");
        }
    }

    private function enrol(AcademicSession $session, SchoolClass $class, string $promotion, ?int $studentId = null): StudentAcademicInformation
    {
        if (! $studentId) {
            $this->cid++;
            $studentId = Student::create(['full_name_en' => "Student {$this->cid}", 'student_cid' => "STD-{$this->cid}", 'status' => 1])->id;
        }
        StudentAcademicInformation::where('student_id', $studentId)->update(['is_current' => false]);

        return StudentAcademicInformation::create([
            'student_id' => $studentId,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'roll' => (string) $this->cid,
            'academic_status' => 'active',
            'promotion_status' => $promotion,
            'is_current' => true,
        ]);
    }

    private function checkOut(StudentAcademicInformation $enrolment, string $status, string $date): void
    {
        $enrolment->update(['academic_status' => $status, 'is_current' => false, 'checkout_date' => $date]);
        $this->log($enrolment, 'checkout', $status, $date);
    }

    private function log(StudentAcademicInformation $enrolment, string $action, string $status, string $date): void
    {
        StudentStatusLog::create([
            'student_id' => $enrolment->student_id,
            'student_academic_information_id' => $enrolment->id,
            'action' => $action,
            'status' => $status,
            'effective_date' => $date,
        ]);
    }

    private function formSale(SchoolClass $class, bool $cancelled = false): void
    {
        static $sequence = 0;
        $sequence++;
        AdmissionFormSale::create([
            'academic_session_id' => $this->s2027->id,
            'school_class_id' => $class->id,
            'sequence' => $sequence,
            'form_number' => AdmissionFormSale::formNumber($this->s2027, $sequence),
            'gross_amount' => 500,
            'discount_amount' => 0,
            'amount' => 500,
            'sold_at' => now(),
            'cancelled_at' => $cancelled ? now() : null,
            'cancel_reason' => $cancelled ? 'Duplicate' : null,
        ]);
    }
}
