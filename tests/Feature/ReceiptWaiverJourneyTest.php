<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentController;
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
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReceiptWaiverJourneyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Student $student;
    private Fee $tuition;
    private Fee $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(["is_super_admin" => true]);
        $session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'Nine', 'name_en' => 'Nine', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        $this->student = Student::create(['student_cid' => '0383', 'full_name_en' => 'Waiver Student', 'status' => 1]);
        $academic = StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => true,
            'academic_status' => 'active',
        ]);

        $tuitionCategory = FeeCategory::create(['name' => 'Tuition Fee', 'name_en' => 'Tuition Fee']);
        $transportCategory = FeeCategory::create(['name' => 'Transport Fee', 'name_en' => 'Transport Fee', 'is_transport' => 1]);

        $tuitionSet = FeeSet::create(['name' => 'Tuition Fee - Nine', 'academic_session_id' => $session->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $tuitionSet->id, 'fee_category_id' => $tuitionCategory->id, 'amount' => 2560]);
        $transportSet = FeeSet::create(['name' => 'Transport Fee - 2026', 'academic_session_id' => $session->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $transportSet->id, 'fee_category_id' => $transportCategory->id, 'amount' => 800]);

        $this->tuition = $this->fee($tuitionSet, 2560);
        $this->transport = $this->fee($transportSet, 800);

        FreeStudentship::create([
            'student_id' => $this->student->id,
            'student_academic_information_id' => $academic->id,
            'name' => 'Tuition Fee Free Studentship 2026',
            'type' => 'fixed',
            'amount' => 1560,
            'academic_session_id' => $session->id,
            'fee_category_id' => $tuitionCategory->id,
            'status' => 'active',
        ]);
    }

    public function test_free_studentship_is_not_saved_or_shown_as_scholarship(): void
    {
        $payment = $this->pay([$this->tuition->id => 1000, $this->transport->id => 400]);

        $this->assertEquals(0, $payment->scholarship_amount);
        $this->assertEquals(1560, $payment->items->firstWhere('fee_id', $this->tuition->id)->free_studentship_amount);

        $this->assertSummary($payment, [
            'subtotal' => 3360.0,
            'scholarshipAmt' => 0.0,
            'freeStudentshipAmt' => 1560.0,
            'previouslyPaid' => 0.0,
            'totalDue' => 1800.0,
            'totalPaid' => 1400.0,
            'balanceDue' => 400.0,
        ]);
    }

    public function test_waiver_is_recorded_once_and_earlier_instalments_are_taken_off(): void
    {
        $first = $this->pay([$this->tuition->id => 500]);
        $second = $this->pay([$this->tuition->id => 500]);

        $this->assertEquals(1560, $first->items->first()->free_studentship_amount);
        $this->assertEquals(0, $second->items->first()->free_studentship_amount);
        $this->assertSame('paid', $this->tuition->fresh()->status);

        $this->assertSummary($first, [
            'subtotal' => 2560.0,
            'freeStudentshipAmt' => 1560.0,
            'previouslyPaid' => 0.0,
            'totalDue' => 1000.0,
            'totalPaid' => 500.0,
            'balanceDue' => 500.0,
        ]);
        $this->assertSummary($second, [
            'subtotal' => 2560.0,
            'freeStudentshipAmt' => 1560.0,
            'previouslyPaid' => 500.0,
            'totalDue' => 500.0,
            'totalPaid' => 500.0,
            'balanceDue' => 0.0,
        ]);
    }

    public function test_deleting_the_payment_that_holds_the_waiver_moves_it_to_the_next_payment(): void
    {
        $first = $this->pay([$this->tuition->id => 500]);
        $second = $this->pay([$this->tuition->id => 500]);

        $this->actingAs($this->user)
            ->delete(route('payments.destroy', $first))
            ->assertRedirect();

        $second->refresh()->load('items.fee');
        $this->assertEquals(1560, $second->items->first()->free_studentship_amount);

        $tuition = $this->tuition->fresh();
        $this->assertEquals(500, $tuition->paid_amount);
        $this->assertSame('partial', $tuition->status);

        $this->assertSummary($second, [
            'freeStudentshipAmt' => 1560.0,
            'previouslyPaid' => 0.0,
            'totalDue' => 1000.0,
            'balanceDue' => 500.0,
        ]);
    }

    public function test_removing_the_item_that_holds_the_waiver_moves_it_to_the_next_payment(): void
    {
        $first = $this->pay([$this->tuition->id => 500, $this->transport->id => 400]);
        $second = $this->pay([$this->tuition->id => 500]);

        $this->actingAs($this->user)
            ->deleteJson(route('payment-items.remove', $first->items->firstWhere('fee_id', $this->tuition->id)))
            ->assertOk();

        $this->assertEquals(1560, $second->items()->first()->free_studentship_amount);
        $this->assertSame('partial', $this->tuition->fresh()->status);
    }

    public function test_editing_a_payment_keeps_a_waived_fee_paid(): void
    {
        $payment = $this->pay([$this->tuition->id => 1000]);
        $item = $payment->items->first();

        $this->actingAs($this->user)
            ->put(route('payments.update', $payment), [
                'payment_date' => '2026-12-06',
                'payment_method' => 'Cash',
                'items' => [$item->id => ['amount' => 1000]],
            ])
            ->assertRedirect();

        $tuition = $this->tuition->fresh();
        $this->assertEquals(1000, $item->fresh()->amount);
        $this->assertEquals(1000, $tuition->paid_amount);
        $this->assertSame('paid', $tuition->status);
    }

    public function test_data_fix_splits_old_payments_and_removes_repeated_waivers(): void
    {
        // Old behaviour: waiver repeated on every instalment, and payments.scholarship_amount
        // holding the free studentship.
        $first = $this->legacyPayment('R-1', '2026-11-29', 500, 1560);
        $second = $this->legacyPayment('R-2', '2026-12-01', 500, 1560);

        $migration = require database_path('migrations/2026_12_06_000004_fix_receipt_waiver_amounts.php');
        $migration->up();

        $this->assertEquals(0, $first->fresh()->scholarship_amount);
        $this->assertEquals(0, $second->fresh()->scholarship_amount);
        $this->assertEquals(1560, $first->items()->first()->free_studentship_amount);
        $this->assertEquals(0, $second->items()->first()->free_studentship_amount);
    }

    private function fee(FeeSet $feeSet, int $amount): Fee
    {
        return Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $feeSet->id,
            'amount' => $amount,
            'paid_amount' => 0,
            'due_date' => '2026-12-31',
            'status' => 'pending',
            'is_active' => true,
        ]);
    }

    private function pay(array $amounts): Payment
    {
        $this->actingAs($this->user)
            ->postJson(route('fees.pay'), [
                'student_id' => $this->student->id,
                'fees' => collect($amounts)->map(fn ($amount, $feeId) => ['fee_id' => $feeId, 'amount' => $amount])->values()->all(),
                'payment_date' => '2026-12-06',
                'payment_method' => 'Cash',
            ])
            ->assertOk();

        return Payment::with('items.fee')->latest('id')->first();
    }

    private function legacyPayment(string $receiptNo, string $date, float $amount, float $waiver): Payment
    {
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'amount' => $amount,
            'gross_amount' => 2560,
            'scholarship_amount' => $waiver,
            'discount_amount' => 0,
            'payment_date' => $date,
            'payment_method' => 'Cash',
            'receipt_no' => $receiptNo,
            'collected_by' => $this->user->id,
        ]);
        PaymentItem::create([
            'payment_id' => $payment->id,
            'fee_id' => $this->tuition->id,
            'amount' => $amount,
            'scholarship_amount' => 0,
            'free_studentship_amount' => $waiver,
        ]);

        return $payment;
    }

    private function assertSummary(Payment $payment, array $expected): void
    {
        $summary = app(PaymentController::class)->buildReceiptSummary($payment->fresh()->load('items.fee'));

        foreach ($expected as $key => $value) {
            $this->assertEqualsWithDelta($value, $summary[$key], 0.001, "{$key} on {$payment->receipt_no}");
        }
    }
}
