<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\Income;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 2026 is the current session; 2027 is active too (set up early) and must stay off the dashboard. */
class DashboardCurrentSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private AcademicSession $session2026;
    private AcademicSession $session2027;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-09 10:00:00');

        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->session2026 = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $this->session2027 = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Play', 'name_bn' => 'Play', 'status' => 1]);
        $category = FeeCategory::create(['name_en' => 'Tuition', 'name' => 'Tuition', 'status' => 1, 'is_transport' => 0]);

        // In 2026 (and promoted into 2027), and one who is only in 2027.
        $inBoth = Student::create(['full_name_en' => 'In Both', 'student_cid' => 'S-1', 'gender' => 1, 'status' => 1]);
        $only2027 = Student::create(['full_name_en' => 'Only 2027', 'student_cid' => 'S-2', 'gender' => 2, 'status' => 1]);
        StudentAcademicInformation::create(['student_id' => $inBoth->id, 'academic_session_id' => $this->session2026->id, 'school_class_id' => $class->id, 'roll' => '1']);
        StudentAcademicInformation::create(['student_id' => $inBoth->id, 'academic_session_id' => $this->session2027->id, 'school_class_id' => $class->id, 'roll' => '1', 'is_current' => true]);
        StudentAcademicInformation::create(['student_id' => $only2027->id, 'academic_session_id' => $this->session2027->id, 'school_class_id' => $class->id, 'roll' => '2', 'is_current' => true]);

        // 2026: 1,000 due, 400 paid. 2027: 5,000 due, 2,000 paid.
        foreach ([[$this->session2026, 1000, 400, '2026-03-10'], [$this->session2027, 5000, 2000, '2026-11-20']] as [$session, $amount, $paid, $paidOn]) {
            $set = FeeSet::create(['name' => 'Tuition '.$session->name_en, 'academic_session_id' => $session->id, 'student_id' => $inBoth->id, 'scope' => 'individual', 'frequency' => 'others', 'month' => 1]);
            $set->items()->create(['fee_category_id' => $category->id, 'amount' => $amount]);
            $fee = Fee::create(['student_id' => $inBoth->id, 'fee_set_id' => $set->id, 'amount' => $amount, 'due_date' => $session->year().'-01-31', 'status' => 'partial', 'is_active' => true]);
            $payment = Payment::create(['student_id' => $inBoth->id, 'amount' => $paid, 'receipt_no' => 'R-'.$session->name_en, 'payment_date' => $paidOn, 'payment_method' => 'Cash', 'collected_by' => $this->admin->id, 'status' => 'completed']);
            PaymentItem::create(['payment_id' => $payment->id, 'fee_id' => $fee->id, 'amount' => $paid]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_current_session_is_this_years_even_when_a_later_one_is_active(): void
    {
        $this->assertSame($this->session2026->id, AcademicSession::current()->id);
    }

    public function test_counts_and_fees_cover_only_the_current_session(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();

        $this->assertSame($this->session2026->id, $response->viewData('current_session')->id);
        $this->assertSame(1, $response->viewData('total_students'));
        $this->assertEquals(1000, $response->viewData('total_fees_due'));
        $this->assertEquals(400, $response->viewData('total_fees_paid'));
        $this->assertEquals(40, $response->viewData('fee_collection_rate'));
        $this->assertSame(1, collect($response->viewData('student_distribution'))->sum('count'));
        $response->assertSee('Showing session 2026');
    }

    public function test_session_money_total_leaves_out_other_years(): void
    {
        Income::forceCreate(['amount' => 300, 'income_date' => '2026-05-01'] + $this->incomeExtras());
        Income::forceCreate(['amount' => 900, 'income_date' => '2025-12-31'] + $this->incomeExtras());

        $response = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();

        $this->assertEquals(300, $response->viewData('alltime_income'));
    }

    /** The other columns an income row needs. */
    private function incomeExtras(): array
    {
        $category = \App\Models\IncomeCategory::firstOrCreate(['slug' => 'donation'], ['name' => 'Donation', 'is_active' => 1]);

        return ['income_category_id' => $category->id, 'title' => 'Donation', 'recorded_by' => $this->admin->id];
    }
}
