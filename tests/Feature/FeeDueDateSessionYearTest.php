<?php

namespace Tests\Feature;

use App\Http\Controllers\StudentController;
use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fees belong to the session's year, even when they are created the December before. */
class FeeDueDateSessionYearTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;
    private SchoolClass $class;
    private Student $student;
    private FeeCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15');

        $this->session = AcademicSession::create(['name_en' => '2027', 'name_bn' => '২০২৭', 'status' => 1]);
        $this->class = SchoolClass::create(['name_en' => 'Class 2', 'name_bn' => 'Class 2', 'status' => 1]);
        $section = Section::create(['school_class_id' => $this->class->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $this->student = Student::create(['full_name_en' => 'Next Year Student', 'student_cid' => 'STU-1', 'status' => 1]);
        StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class->id,
            'section_id' => $section->id,
            'roll' => '1',
            'academic_status' => 'active',
            'is_current' => true,
        ]);
        $this->category = FeeCategory::create(['name' => 'Tuition Fee', 'bn_name' => 'Tuition Fee', 'status' => 1, 'student_type' => 'both']);
    }

    private function monthlyFeeSet(): FeeSet
    {
        $feeSet = FeeSet::create(['name' => 'Tuition', 'academic_session_id' => $this->session->id, 'school_class_id' => $this->class->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $feeSet->id, 'fee_category_id' => $this->category->id, 'amount' => 500]);

        return $feeSet;
    }

    private function assertFeesAreMonthlyIn2027(): void
    {
        $dates = Fee::where('student_id', $this->student->id)->orderBy('due_date')->get()
            ->map(fn (Fee $fee) => $fee->due_date->toDateString());

        $this->assertCount(12, $dates);
        $this->assertSame('2027-01-31', $dates->first());
        $this->assertSame('2027-12-31', $dates->last());
    }

    public function test_saving_a_fee_set_dates_fees_in_the_session_year(): void
    {
        $this->actingAs(User::factory()->create())->post(route('fee-sets.store'), [
            'name' => 'Tuition',
            'academic_session_id' => $this->session->id,
            'school_class_id' => $this->class->id,
            'frequency' => 'monthly',
            'fee_category_id' => [$this->category->id],
            'amount' => [500],
        ])->assertRedirect();

        $this->assertFeesAreMonthlyIn2027();
    }

    public function test_adding_a_student_to_a_class_dates_fees_in_the_session_year(): void
    {
        $this->monthlyFeeSet();

        (new \ReflectionMethod(StudentController::class, 'applyFeeSetsToStudentWithDueDates'))
            ->invoke(app(StudentController::class), $this->student, $this->class->id, $this->session->id);

        $this->assertFeesAreMonthlyIn2027();
    }

    public function test_assigning_transport_dates_fees_in_the_session_year(): void
    {
        FeeCategory::create(['name' => 'Transport', 'bn_name' => 'Transport', 'status' => 1, 'student_type' => 'both', 'is_transport' => 1]);

        $this->withoutMiddleware()->actingAs(User::factory()->create())
            ->postJson(route('transports.store-bulk'), [
                'academic_session_id' => $this->session->id,
                'transports' => [['student_id' => $this->student->id, 'amount' => 300, 'status' => 'active']],
            ])->assertOk();

        $this->assertFeesAreMonthlyIn2027();
    }
}
