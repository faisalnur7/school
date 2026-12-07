<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\FreeStudentship;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The situation of student 0383: tuition 2,560 with a 1,560 free studentship, paid at 1,000;
 * September paid at 1,000 before the free studentship was entered, then switched off;
 * January switched off and unpaid; December transport 800 with 400 paid. Only 400 is due.
 */
class AdminFeeWaiverDuesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AcademicSession $session;
    private Student $student;
    private Fee $september;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);
        $this->session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'Nine', 'name_en' => 'Nine', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        $this->student = Student::create(['student_cid' => '0383', 'full_name_en' => 'Waiver Student', 'status' => 1]);
        $academic = StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => true,
            'academic_status' => 'active',
        ]);

        $tuition = FeeCategory::create(['name' => 'Tuition Fee', 'name_en' => 'Tuition Fee', 'status' => 1]);
        $transport = FeeCategory::create(['name' => 'Transport Fee', 'name_en' => 'Transport Fee', 'status' => 1, 'is_transport' => 1]);
        $tuitionSet = FeeSet::create(['name' => 'Tuition Fee - Nine', 'academic_session_id' => $this->session->id, 'school_class_id' => $class->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $tuitionSet->id, 'fee_category_id' => $tuition->id, 'amount' => 2560]);
        $transportSet = FeeSet::create(['name' => 'Transport Fee - 2026', 'academic_session_id' => $this->session->id, 'school_class_id' => $class->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $transportSet->id, 'fee_category_id' => $transport->id, 'amount' => 800]);

        $this->fee($tuitionSet, 2560, 0, '2026-01-31', 'pending', false);
        $this->september = $this->fee($tuitionSet, 2560, 1000, '2026-09-30', 'partial', false, 0, '2026-09-05');
        $this->fee($tuitionSet, 2560, 1000, '2026-10-31', 'paid', true, 1560, '2026-10-13');
        $this->fee($transportSet, 800, 400, '2026-12-20', 'partial', true, 0, '2026-12-06');

        FreeStudentship::create([
            'student_id' => $this->student->id,
            'student_academic_information_id' => $academic->id,
            'name' => 'Tuition Fee Free Studentship 2026',
            'type' => 'fixed',
            'amount' => 1560,
            'academic_session_id' => $this->session->id,
            'fee_category_id' => $tuition->id,
            'status' => 'active',
        ]);
    }

    public function test_student_profile_totals_leave_out_switched_off_fees_and_take_off_waivers(): void
    {
        $response = $this->actingAs($this->user)->get(route('students.show', $this->student->id))->assertOk();

        $this->assertEqualsWithDelta(400, $response->viewData('totalDue'), 0.001);
        $this->assertEqualsWithDelta(1400, $response->viewData('totalPaid'), 0.001);
        $this->assertEqualsWithDelta(1800, $response->viewData('totalAmount'), 0.001);
    }

    public function test_collect_page_assigned_fees_due(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('fees.collect_payment', ['student_id' => $this->student->id]))
            ->assertOk();

        $this->assertEqualsWithDelta(400, collect($response->viewData('assignedFeeGroups'))->sum('total_due'), 0.001);
    }

    public function test_student_due_report(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('fees.student-due-report', ['session_id' => $this->session->id, 'student_id' => '0383']))
            ->assertOk();

        $this->assertEqualsWithDelta(400, $response->viewData('totals')['due'], 0.001);
    }

    public function test_month_by_month_ledger(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('fees.student-ledger.index', ['session_id' => $this->session->id, 'student_id' => '0383']))
            ->assertOk();

        $this->assertEqualsWithDelta(400, $response->viewData('reports')->first()['totals']['due'], 0.001);
    }

    public function test_payment_ledger_balances_to_what_is_due(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('fees.student-ledger.show', ['student' => $this->student->id, 'session_id' => $this->session->id]))
            ->assertOk()
            ->assertSee('less free studentship 1,560.00');

        $this->assertEqualsWithDelta(400, $response->viewData('total_dues') - $response->viewData('total_received'), 0.001);
    }

    public function test_receivable_report(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('fees.student-receivable-report', [
                'session_id' => $this->session->id,
                'student_id' => '0383',
                'from_date' => '2026-01-01',
                'to_date' => '2026-12-31',
            ]))
            ->assertOk();

        $this->assertEqualsWithDelta(400, collect($response->viewData('rows'))->sum('due_total'), 0.001);
        $this->assertEqualsWithDelta(1800, $response->viewData('totals')['total'], 0.001);
    }

    public function test_data_fix_marks_fees_covered_by_payments_and_waivers_as_paid(): void
    {
        $migration = require database_path('migrations/2026_12_06_000005_mark_waived_fees_paid.php');
        $migration->up();

        $this->assertSame('paid', $this->september->fresh()->status);
        $this->assertSame(1, Fee::where('status', 'partial')->count()); // transport, 400 still due
    }

    private function fee(FeeSet $set, float $amount, float $paid, string $due, string $status, bool $active, float $freeStudentship = 0, ?string $paidOn = null): Fee
    {
        $fee = Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $set->id,
            'amount' => $amount,
            'paid_amount' => $paid,
            'due_date' => $due,
            'status' => $status,
            'is_active' => $active,
        ]);

        if ($paid > 0) {
            $payment = Payment::create([
                'student_id' => $this->student->id,
                'amount' => $paid,
                'gross_amount' => $amount,
                'scholarship_amount' => 0,
                'discount_amount' => 0,
                'payment_date' => $paidOn,
                'payment_method' => 'Cash',
                'receipt_no' => 'R-' . $fee->id,
                'collected_by' => $this->user->id,
            ]);
            PaymentItem::create([
                'payment_id' => $payment->id,
                'fee_id' => $fee->id,
                'amount' => $paid,
                'free_studentship_amount' => $freeStudentship,
            ]);
        }

        return $fee;
    }
}
