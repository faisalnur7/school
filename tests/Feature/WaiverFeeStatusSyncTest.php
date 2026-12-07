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
use App\Models\Scholarship;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use App\Services\FeeWaiverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaiverFeeStatusSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AcademicSession $session;
    private Student $student;
    private StudentAcademicInformation $academic;
    private FeeCategory $tuition;
    private FeeSet $tuitionSet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);
        $this->session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'Nine', 'name_en' => 'Nine', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        $this->student = Student::create(['student_cid' => '0383', 'full_name_en' => 'Waiver Student', 'status' => 1]);
        $this->academic = StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => true,
            'academic_status' => 'active',
        ]);
        $this->tuition = FeeCategory::create(['name' => 'Tuition Fee', 'name_en' => 'Tuition Fee', 'status' => 1]);
        $this->tuitionSet = FeeSet::create(['name' => 'Tuition Fee - Nine', 'academic_session_id' => $this->session->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $this->tuitionSet->id, 'fee_category_id' => $this->tuition->id, 'amount' => 2560]);
    }

    public function test_adding_a_free_studentship_marks_a_fee_paid_at_the_reduced_amount_as_paid(): void
    {
        $fee = $this->paidFee(1000, 'partial');

        $this->freeStudentship();

        $this->assertSame('paid', $fee->fresh()->status);
    }

    public function test_deleting_or_switching_off_the_free_studentship_makes_the_fee_partial_again(): void
    {
        $fee = $this->paidFee(1000, 'partial');
        $waiver = $this->freeStudentship();
        $this->assertSame('paid', $fee->fresh()->status);

        $waiver->update(['status' => 'inactive']);
        $this->assertSame('partial', $fee->fresh()->status);

        $waiver->update(['status' => 'active']);
        $this->assertSame('paid', $fee->fresh()->status);

        $waiver->delete();
        $this->assertSame('partial', $fee->fresh()->status);
    }

    public function test_a_fee_paid_with_a_cart_discount_stays_paid(): void
    {
        $fee = $this->paidFee(2300, 'paid', 260);
        $waiver = $this->freeStudentship();

        $waiver->delete();

        $this->assertSame('paid', $fee->fresh()->status);
    }

    public function test_a_waiver_covering_the_whole_fee_marks_an_unpaid_fee_paid(): void
    {
        $fee = Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $this->tuitionSet->id,
            'amount' => 2560,
            'paid_amount' => 0,
            'status' => 'pending',
            'is_active' => true,
        ]);

        $this->freeStudentship(['type' => 'percentage', 'amount' => null, 'percentage' => 100]);

        $this->assertSame('paid', $fee->fresh()->status);
    }

    public function test_an_all_category_percentage_scholarship_is_not_shrunk_by_a_part_payment(): void
    {
        $fee = Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $this->tuitionSet->id,
            'amount' => 2560,
            'paid_amount' => 0,
            'status' => 'pending',
            'is_active' => true,
        ]);
        Scholarship::create([
            'student_id' => $this->student->id,
            'student_academic_information_id' => $this->academic->id,
            'name' => 'Merit 10%',
            'type' => 'percentage',
            'percentage' => 10,
            'academic_session_id' => $this->session->id,
            'fee_category_id' => null,
            'status' => 'active',
        ]);

        $this->pay($fee, 1000);
        $this->pay($fee, null); // the rest

        $fee->refresh();
        $this->assertEqualsWithDelta(2304, (float) $fee->paid_amount, 0.001); // 2,560 less 10%
        $this->assertSame('paid', $fee->status);
    }

    public function test_a_fee_from_another_session_does_not_get_this_sessions_waiver(): void
    {
        $previous = AcademicSession::create(['name_bn' => '2025', 'name_en' => '2025', 'status' => 1]);
        $oldSet = FeeSet::create(['name' => 'Tuition Fee - Eight', 'academic_session_id' => $previous->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $oldSet->id, 'fee_category_id' => $this->tuition->id, 'amount' => 2000]);
        $oldFee = Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $oldSet->id,
            'amount' => 2000,
            'paid_amount' => 0,
            'status' => 'pending',
            'is_active' => true,
        ]);
        $this->freeStudentship();

        $waiver = app(FeeWaiverService::class)->forFees(collect([$oldFee]))[$oldFee->id];

        $this->assertEqualsWithDelta(0, $waiver->free_studentship, 0.001);
        $this->assertEqualsWithDelta(2000, $waiver->due, 0.001);
    }

    private function freeStudentship(array $overrides = []): FreeStudentship
    {
        return FreeStudentship::create(array_merge([
            'student_id' => $this->student->id,
            'student_academic_information_id' => $this->academic->id,
            'name' => 'Tuition Fee Free Studentship 2026',
            'type' => 'fixed',
            'amount' => 1560,
            'academic_session_id' => $this->session->id,
            'fee_category_id' => $this->tuition->id,
            'status' => 'active',
        ], $overrides));
    }

    private function paidFee(float $paid, string $status, float $cartDiscount = 0): Fee
    {
        $fee = Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $this->tuitionSet->id,
            'amount' => 2560,
            'paid_amount' => $paid,
            'status' => $status,
            'is_active' => true,
        ]);
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'amount' => $paid,
            'gross_amount' => 2560,
            'scholarship_amount' => 0,
            'discount_amount' => $cartDiscount,
            'payment_date' => '2026-09-05',
            'payment_method' => 'Cash',
            'receipt_no' => 'R-' . $fee->id,
            'collected_by' => $this->user->id,
        ]);
        PaymentItem::create(['payment_id' => $payment->id, 'fee_id' => $fee->id, 'amount' => $paid]);

        return $fee;
    }

    private function pay(Fee $fee, ?float $amount): void
    {
        $line = ['fee_id' => $fee->id] + ($amount === null ? [] : ['amount' => $amount]);

        $this->actingAs($this->user)
            ->postJson(route('fees.pay'), [
                'student_id' => $this->student->id,
                'fees' => [$line],
                'payment_date' => '2026-12-06',
                'payment_method' => 'Cash',
            ])
            ->assertOk();
    }
}
