<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A promoted student's earlier dues stay collectable, one session at a time. */
class CollectPaymentPreviousSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Student $student;
    private AcademicSession $old;
    private AcademicSession $current;
    private FeeSet $oldSet;
    private FeeSet $currentSet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);
        $this->student = Student::create(['student_cid' => 'PRO-001', 'full_name_en' => 'Promoted Student', 'status' => 1]);
        [$this->old, $this->oldSet] = $this->enrol('2026', 'Four', false);
        [$this->current, $this->currentSet] = $this->enrol('2027', 'Five', true);
    }

    /** @return array{AcademicSession, FeeSet} */
    private function enrol(string $year, string $className, bool $isCurrent): array
    {
        $session = AcademicSession::create(['name_bn' => $year, 'name_en' => $year, 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => $className, 'name_en' => $className, 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => $isCurrent,
            'academic_status' => 'active',
        ]);

        return [$session, $this->feeSet($session, "Tuition - $className", 'both')];
    }

    private function feeSet(AcademicSession $session, string $name, string $studentType): FeeSet
    {
        $category = FeeCategory::create(['name' => $name, 'name_en' => $name, 'status' => 1, 'student_type' => $studentType]);
        $set = FeeSet::create(['name' => $name, 'academic_session_id' => $session->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $set->id, 'fee_category_id' => $category->id, 'amount' => 2000]);

        return $set;
    }

    private function fee(FeeSet $set, string $dueDate = '2026-11-30'): Fee
    {
        return Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $set->id,
            'amount' => 2000,
            'paid_amount' => 0,
            'status' => 'pending',
            'is_active' => true,
            'due_date' => $dueDate,
        ]);
    }

    private function page(array $query = [])
    {
        return $this->actingAs($this->user)
            ->get(route('fees.collect_payment', ['student_id' => $this->student->id] + $query))
            ->assertOk();
    }

    private function pay(array $feeIds)
    {
        return $this->withoutMiddleware()->actingAs($this->user)->postJson(route('fees.pay'), [
            'fees' => $feeIds,
            'discount_amount' => 0,
            'payment_date' => '2027-01-10',
            'payment_method' => 'Cash',
        ]);
    }

    public function test_current_session_is_selected_and_earlier_dues_are_announced(): void
    {
        $oldFee = $this->fee($this->oldSet);
        $newFee = $this->fee($this->currentSet, '2027-01-31');

        $response = $this->page();

        $this->assertSame([$newFee->id], $response->viewData('pendingFees')->pluck('id')->all());
        $response->assertSee('id="sessionSwitch"', false)
            ->assertSee('<option value="' . $this->current->id . '" selected>2027 (current)</option>', false)
            ->assertSee('<option value="' . $this->old->id . '" >2026</option>', false)
            ->assertSee('fcp-arrears', false)
            ->assertSee('৳ 2,000.00 is due from 2026. Select 2026 to collect it.');
        $this->assertNotContains($oldFee->id, $response->viewData('assignedFees')->pluck('id')->all());
    }

    public function test_selecting_the_earlier_session_lists_its_fees_including_new_student_ones(): void
    {
        $oldFee = $this->fee($this->oldSet);
        // Charged while the student was new; promotion must not hide it.
        $admission = $this->fee($this->feeSet($this->old, 'Admission', 'new'), '2026-12-31');
        $this->fee($this->currentSet, '2027-01-31');

        $response = $this->page(['session_id' => $this->old->id]);

        $this->assertSame([$oldFee->id, $admission->id], $response->viewData('pendingFees')->pluck('id')->all());
        $response->assertSee('Collecting 2026 dues: ৳ 4,000.00 outstanding.')
            ->assertSee('Assigned fees for 2026')
            // The header still shows the class the student is in now.
            ->assertSee('Class Five')
            // New charges and inventory belong to the current session.
            ->assertDontSee('data-target="#addIndividualFeeModal"', false)
            ->assertDontSee('id="invPanel"', false);
    }

    public function test_without_earlier_dues_there_is_no_banner_but_the_earlier_session_can_still_be_picked(): void
    {
        $this->fee($this->currentSet, '2027-01-31');

        $current = $this->page();
        $this->assertSame($this->current->id, $current->viewData('selectedSessionId'));
        $current->assertSee('id="sessionSwitch"', false)
            ->assertDontSee('is due from')
            ->assertSee('id="invPanel"', false);

        $this->assertSame($this->old->id, $this->page(['session_id' => $this->old->id])->viewData('selectedSessionId'));
    }

    public function test_saving_fee_switches_leaves_other_sessions_alone(): void
    {
        $oldFee = $this->fee($this->oldSet);
        $newFee = $this->fee($this->currentSet, '2027-01-31');

        $this->page()->assertSee('<input type="hidden" name="session_id" value="' . $this->current->id . '">', false);
        $this->withoutMiddleware()->actingAs($this->user)->post(route('fees.bulk-toggle-status'), [
            'student_id' => $this->student->id,
            'session_id' => $this->current->id,
            'active_fee_ids' => [],
        ]);

        $this->assertFalse((bool) $newFee->fresh()->is_active);
        $this->assertTrue((bool) $oldFee->fresh()->is_active);
    }

    public function test_one_payment_cannot_mix_two_sessions(): void
    {
        $oldFee = $this->fee($this->oldSet);
        $newFee = $this->fee($this->currentSet, '2027-01-31');

        $this->pay([$oldFee->id, $newFee->id])->assertStatus(422)
            ->assertJsonPath('message', 'Collect each session in a separate payment.');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_paying_the_earlier_due_clears_it_and_files_it_under_that_session(): void
    {
        $oldFee = $this->fee($this->oldSet);
        $this->fee($this->currentSet, '2027-01-31');

        $this->pay([$oldFee->id])->assertOk();
        $payment = Payment::firstOrFail();
        $response = $this->page();

        $this->assertSame('paid', $oldFee->fresh()->status);
        $this->assertSame($this->current->id, $response->viewData('selectedSessionId'));
        $this->assertSame($this->old->id, $response->viewData('paymentSessionIds')[$payment->id]);
        $response->assertDontSee('is due from')
            ->assertSee('data-history-session="' . $this->old->id . '"', false)
            ->assertSee('data-history-session="' . $this->current->id . '"', false);
        $this->actingAs($this->user)->get(route('payments.receipt', $payment->id))->assertOk();
    }

    public function test_a_payment_without_fees_is_filed_by_its_payment_date(): void
    {
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'amount' => 100,
            'gross_amount' => 100,
            'discount_amount' => 0,
            'payment_date' => '2026-05-01',
            'payment_method' => 'Cash',
            'receipt_no' => 'R-PRO-1',
        ]);

        $this->assertSame($this->old->id, $this->page()->viewData('paymentSessionIds')[$payment->id]);
    }

    public function test_editing_an_earlier_fee_returns_to_its_session(): void
    {
        $oldFee = $this->fee($this->oldSet);

        $this->withoutMiddleware()->actingAs($this->user)
            ->post(route('fees.update', $oldFee->id), ['amount' => 1800, 'return_to_collect' => 1])
            ->assertRedirect(route('fees.collect_payment', ['student_id' => $this->student->id, 'session_id' => $this->old->id]));
    }

    public function test_a_payment_request_for_an_earlier_fee_still_loads_it(): void
    {
        $oldFee = $this->fee($this->oldSet);
        $request = app(\App\Services\PaymentRequestService::class)->createForStudent($this->student, ['fees' => [['fee_id' => $oldFee->id]]]);

        $response = $this->withoutMiddleware()->actingAs($this->user)->get(\Illuminate\Support\Facades\URL::temporarySignedRoute(
            'fees.collect_payment', now()->addMinutes(15), ['student_id' => $this->student->id, 'payment_request' => $request->id]
        ))->assertOk();

        $this->assertSame($this->old->id, $response->viewData('selectedSessionId'));
        $this->assertContains($oldFee->id, $response->viewData('pendingFees')->pluck('id')->all());
    }
}
