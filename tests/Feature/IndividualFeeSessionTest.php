<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndividualFeeSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Student $student;
    private FeeCategory $category;
    private AcademicSession $session2026;
    private AcademicSession $session2027;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->session2026 = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $this->session2027 = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $play = SchoolClass::create(['name_en' => 'Play', 'name_bn' => 'Play', 'status' => 1]);
        $nursery = SchoolClass::create(['name_en' => 'Nursery', 'name_bn' => 'Nursery', 'status' => 1]);
        $this->category = FeeCategory::create(['name_en' => 'Admission Form', 'name' => 'Admission Form', 'status' => 1, 'is_transport' => 0]);

        // Promoted: 2026 in Play, now current in 2027 Nursery.
        $this->student = Student::create(['full_name_en' => 'Aynun Jariya', 'student_cid' => '0309', 'gender' => 2, 'status' => 1]);
        StudentAcademicInformation::create(['student_id' => $this->student->id, 'academic_session_id' => $this->session2026->id, 'school_class_id' => $play->id, 'roll' => '1', 'is_current' => false]);
        StudentAcademicInformation::create(['student_id' => $this->student->id, 'academic_session_id' => $this->session2027->id, 'school_class_id' => $nursery->id, 'roll' => '1', 'is_current' => true]);
    }

    private function addFee(array $overrides = [])
    {
        return $this->actingAs($this->admin)->post(route('fees.individual.store', $this->student), array_merge([
            'fee_category_id' => $this->category->id,
            'name' => 'Form fee',
            'month' => 1,
            'amount' => 200,
        ], $overrides));
    }

    public function test_due_date_uses_the_chosen_sessions_year(): void
    {
        $this->addFee(['academic_session_id' => $this->session2026->id])->assertRedirect();

        $fee = Fee::with('feeSet')->where('student_id', $this->student->id)->sole();
        $this->assertSame('2026-01-31', $fee->due_date instanceof \DateTimeInterface ? $fee->due_date->format('Y-m-d') : substr($fee->due_date, 0, 10));
        $this->assertSame($this->session2026->id, (int) $fee->feeSet->academic_session_id);
    }

    public function test_without_a_session_it_uses_the_current_session_and_its_year(): void
    {
        $this->addFee(['month' => 3])->assertRedirect();

        $fee = Fee::with('feeSet')->where('student_id', $this->student->id)->sole();
        $this->assertSame('2027-03-31', $fee->due_date instanceof \DateTimeInterface ? $fee->due_date->format('Y-m-d') : substr($fee->due_date, 0, 10));
        $this->assertSame($this->session2027->id, (int) $fee->feeSet->academic_session_id);
    }

    public function test_same_category_and_month_is_allowed_in_another_session(): void
    {
        $this->addFee(['academic_session_id' => $this->session2026->id]);
        $this->addFee(['academic_session_id' => $this->session2027->id]);

        $this->assertSame(2, Fee::where('student_id', $this->student->id)->count());
    }

    public function test_accepts_a_session_the_student_is_not_enrolled_in(): void
    {
        $other = AcademicSession::create(['name_en' => '2028', 'name_bn' => '2028', 'status' => 1]);

        $this->addFee(['academic_session_id' => $other->id, 'month' => 5])->assertSessionHasNoErrors();

        $fee = Fee::with('feeSet')->where('student_id', $this->student->id)->sole();
        $this->assertSame('2028-05-31', $fee->due_date instanceof \DateTimeInterface ? $fee->due_date->format('Y-m-d') : substr($fee->due_date, 0, 10));
        $this->assertSame($other->id, (int) $fee->feeSet->academic_session_id);
    }

    public function test_modal_lists_every_session_with_the_current_one_selected(): void
    {
        AcademicSession::create(['name_en' => '2028', 'name_bn' => '2028', 'status' => 0]);

        $html = $this->actingAs($this->admin)->get(route('fees.collect_payment', ['student_id' => $this->student->id, 'session_id' => $this->session2026->id]))
            ->assertOk()
            ->getContent();

        preg_match('/<select[^>]*id="individualFeeSession".*?<\/select>/s', $html, $select);
        $this->assertNotEmpty($select);
        $options = preg_replace('/\s+/', ' ', $select[0]);
        $this->assertMatchesRegularExpression('/2028.*2027 \(current\).*2026/', $options);
        $this->assertMatchesRegularExpression('/value="'.$this->session2027->id.'" selected/', $options);
        $this->assertDoesNotMatchRegularExpression('/value="'.$this->session2026->id.'" selected/', $options);
    }
}
