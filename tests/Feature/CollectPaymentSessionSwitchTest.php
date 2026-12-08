<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A student in 2026 with a fee already set up for 2027 (not yet enrolled there). */
class CollectPaymentSessionSwitchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Student $student;
    private AcademicSession $session2026;
    private AcademicSession $session2027;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->session2026 = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $this->session2027 = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Play', 'name_bn' => 'Play', 'status' => 1]);
        $category = FeeCategory::create(['name_en' => 'Tuition', 'name' => 'Tuition', 'status' => 1, 'is_transport' => 0]);

        $this->student = Student::create(['full_name_en' => 'Aynun Jariya', 'student_cid' => '0309', 'gender' => 2, 'status' => 1]);
        StudentAcademicInformation::create(['student_id' => $this->student->id, 'academic_session_id' => $this->session2026->id, 'school_class_id' => $class->id, 'roll' => '1', 'is_current' => true]);

        foreach ([[$this->session2026, 'Fee Twenty-Six', '2026-01-31'], [$this->session2027, 'Fee Twenty-Seven', '2027-01-31']] as [$session, $name, $due]) {
            $set = FeeSet::create(['name' => $name, 'academic_session_id' => $session->id, 'student_id' => $this->student->id, 'scope' => 'individual', 'frequency' => 'others', 'month' => 1]);
            $set->items()->create(['fee_category_id' => $category->id, 'amount' => 500]);
            Fee::create(['student_id' => $this->student->id, 'fee_set_id' => $set->id, 'amount' => 500, 'due_date' => $due, 'status' => 'pending', 'is_active' => true]);
        }
    }

    private function collectPage(array $query = [])
    {
        return $this->actingAs($this->admin)
            ->get(route('fees.collect_payment', array_merge(['student_id' => $this->student->id], $query)))
            ->assertOk();
    }

    public function test_opens_on_the_current_session_with_a_switch_to_the_other(): void
    {
        $html = $this->collectPage()
            ->assertSee('Fee Twenty-Six')
            ->assertDontSee('Fee Twenty-Seven')
            ->getContent();

        preg_match('/<select[^>]*id="sessionSwitch".*?<\/select>/s', $html, $select);
        $this->assertNotEmpty($select, 'The session switch is shown.');
        $options = preg_replace('/\s+/', ' ', $select[0]);
        $this->assertMatchesRegularExpression('/2027.*2026 \(current\)/', $options);
        $this->assertMatchesRegularExpression('/value="'.$this->session2026->id.'" selected/', $options);
    }

    public function test_picking_2027_shows_its_fees(): void
    {
        $this->collectPage(['session_id' => $this->session2027->id])
            ->assertSee('Fee Twenty-Seven')
            ->assertDontSee('Fee Twenty-Six')
            ->assertSee('Showing 2027, not the current session.');
    }

    public function test_no_switch_when_the_student_has_only_one_session(): void
    {
        Fee::whereHas('feeSet', fn ($set) => $set->where('academic_session_id', $this->session2027->id))->delete();

        $this->collectPage()->assertDontSee('id="sessionSwitch"', false);
    }

    public function test_a_session_with_nothing_for_the_student_falls_back_to_current(): void
    {
        $empty = AcademicSession::create(['name_en' => '2028', 'name_bn' => '2028', 'status' => 1]);

        $this->collectPage(['session_id' => $empty->id])->assertSee('Fee Twenty-Six')->assertDontSee('Fee Twenty-Seven');
    }
}
