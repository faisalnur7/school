<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\FreeStudentship;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Collect payment page after the UI audit: same figures, clearer labels. */
class CollectPaymentPageAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Student $student;
    private FeeSet $tuitionSet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);
        $session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'Six', 'name_en' => 'Six', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        $this->student = Student::create(['student_cid' => 'AUD-001', 'full_name_en' => 'Audit Student', 'status' => 1]);
        $academic = StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => true,
            'academic_status' => 'active',
        ]);

        $tuition = FeeCategory::create(['name' => 'Tuition Fee', 'name_en' => 'Tuition Fee', 'status' => 1]);
        $this->tuitionSet = FeeSet::create(['name' => 'Tuition Fee - Six', 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $this->tuitionSet->id, 'fee_category_id' => $tuition->id, 'amount' => 1200]);

        FreeStudentship::create([
            'student_id' => $this->student->id,
            'student_academic_information_id' => $academic->id,
            'name' => 'Tuition Free Studentship',
            'type' => 'fixed',
            'amount' => 720,
            'academic_session_id' => $session->id,
            'fee_category_id' => $tuition->id,
            'status' => 'active',
        ]);
    }

    private function fee(bool $active = true): Fee
    {
        return Fee::create([
            'student_id' => $this->student->id,
            'fee_set_id' => $this->tuitionSet->id,
            'amount' => 1200,
            'paid_amount' => 0,
            'status' => 'pending',
            'is_active' => $active,
            'due_date' => '2026-12-31',
        ]);
    }

    private function page()
    {
        return $this->actingAs($this->user)
            ->get(route('fees.collect_payment', ['student_id' => $this->student->id]))
            ->assertOk();
    }

    public function test_fees_tab_shows_the_waiver_next_to_the_gross_amount(): void
    {
        $this->fee();

        $response = $this->page();

        // 1,200 gross − 720 free studentship = 480 due; the waiver is shown, not hidden in Due.
        $response->assertSee('−720.00 Free studentship', false);
        $response->assertSee('Free studentship', false);
        $groups = collect($response->viewData('assignedFeeGroups'));
        $this->assertEqualsWithDelta(720, $groups->sum('total_waived'), 0.001);
        $this->assertEqualsWithDelta(480, $groups->sum('total_due'), 0.001);
    }

    public function test_inactive_fee_switch_is_labelled_inactive(): void
    {
        $this->fee(false);

        $this->page()
            ->assertSee('assigned-fee-active-text is-inactive', false)
            ->assertSee('Not charged', false);
    }

    public function test_back_link_goes_to_collect_fees(): void
    {
        $this->fee();

        $this->page()->assertSee('href="' . route('fees.collect') . '"', false);
    }

    public function test_page_without_a_student_shows_the_finder_and_no_tabs(): void
    {
        $this->actingAs($this->user)
            ->get(route('fees.collect_payment'))
            ->assertOk()
            ->assertSee('Find a student to collect fees')
            ->assertSee('id="studentCidSwitch"', false)
            ->assertDontSee('id="mainTabs"', false);
    }

    public function test_history_row_deletes_through_the_menu_with_a_confirm(): void
    {
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'amount' => 480,
            'gross_amount' => 480,
            'discount_amount' => 0,
            'payment_date' => '2026-11-24',
            'payment_method' => 'Cash',
            'receipt_no' => 'R-AUDIT-1',
        ]);

        $html = $this->page()->getContent();

        $this->assertStringContainsString('id="paymentDeleteForm' . $payment->id . '"', $html);
        $this->assertStringContainsString('class="d-none js-payment-delete-form"', $html);
        // The menu item submits that form (so the confirm dialog runs) and is styled as dangerous.
        $this->assertMatchesRegularExpression('#<button type="submit"(?=[^>]*form="paymentDeleteForm' . $payment->id . '")(?=[^>]*row-actions__item--danger)[^>]*>#', $html);
        $this->assertStringContainsString('payment-history-receipt-btn', $html);
    }
}
