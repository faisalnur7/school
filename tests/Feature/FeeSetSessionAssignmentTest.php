<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeSetSessionAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $current;
    private AcademicSession $next;
    private SchoolClass $one;
    private SchoolClass $two;
    private FeeCategory $category;

    /** In One this year, not yet promoted. */
    private Student $waiting;
    /** In One this year, in Two next year. */
    private Student $promoted;
    /** In One next year. */
    private Student $admitted;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        $this->current = AcademicSession::create(['name_en' => '2026', 'name_bn' => '২০২৬', 'status' => 1]);
        $this->next = AcademicSession::create(['name_en' => '2027', 'name_bn' => '২০২৭', 'status' => 0]);
        $this->one = SchoolClass::create(['name_en' => 'One', 'name_bn' => 'One', 'status' => 1]);
        $this->two = SchoolClass::create(['name_en' => 'Two', 'name_bn' => 'Two', 'status' => 1]);
        $this->category = FeeCategory::create(['name' => 'Admission Fee', 'bn_name' => 'ভর্তি ফি', 'status' => 1, 'student_type' => 'both']);

        $this->waiting = $this->student('A', [[$this->current, $this->one]]);
        $this->promoted = $this->student('B', [[$this->current, $this->one], [$this->next, $this->two]]);
        $this->admitted = $this->student('C', [[$this->next, $this->one]]);
    }

    public function test_new_fee_set_is_assigned_only_to_that_sessions_students(): void
    {
        $this->post(route('fee-sets.store'), $this->payload($this->next))->assertRedirect();

        $this->assertAssignedTo([$this->admitted], FeeSet::firstOrFail());
    }

    public function test_edited_fee_set_is_assigned_only_to_that_sessions_students(): void
    {
        $feeSet = $this->feeSet($this->next);

        $this->put(route('fee-sets.update', $feeSet->id), $this->payload($this->next))->assertRedirect();

        $this->assertAssignedTo([$this->admitted], $feeSet);
    }

    public function test_duplicated_fee_set_is_assigned_only_to_the_target_sessions_students(): void
    {
        $source = $this->feeSet($this->current);

        $this->post(route('fee-sets.duplicate'), [
            'source_session_id' => $this->current->id,
            'target_session_id' => $this->next->id,
        ])->assertRedirect();

        $this->assertAssignedTo([$this->admitted], FeeSet::whereKeyNot($source->id)->firstOrFail());
    }

    public function test_current_session_fee_set_still_reaches_a_student_already_promoted(): void
    {
        $this->post(route('fee-sets.store'), $this->payload($this->current))->assertRedirect();

        $this->assertAssignedTo([$this->waiting, $this->promoted], FeeSet::firstOrFail());
    }

    public function test_fee_set_without_a_session_reaches_every_student_of_the_class(): void
    {
        $this->post(route('fee-sets.store'), $this->payload(null))->assertRedirect();

        $this->assertAssignedTo([$this->waiting, $this->promoted, $this->admitted], FeeSet::firstOrFail());
    }

    private function student(string $name, array $enrolments): Student
    {
        $student = Student::create(['full_name_en' => $name, 'student_cid' => $name, 'status' => 1]);

        foreach ($enrolments as $index => [$session, $class]) {
            $section = Section::firstOrCreate(
                ['school_class_id' => $class->id, 'name_en' => 'A'],
                ['name_bn' => 'A', 'status' => 1]
            );

            StudentAcademicInformation::create([
                'student_id' => $student->id,
                'academic_session_id' => $session->id,
                'school_class_id' => $class->id,
                'section_id' => $section->id,
                'roll' => (string) $student->id,
                'academic_status' => 'active',
                'is_current' => $index === count($enrolments) - 1,
            ]);
        }

        return $student;
    }

    private function feeSet(AcademicSession $session): FeeSet
    {
        $feeSet = FeeSet::create([
            'name' => 'Admission',
            'academic_session_id' => $session->id,
            'school_class_id' => $this->one->id,
            'frequency' => 'yearly',
            'due_date' => '2027-01-01',
        ]);
        $feeSet->items()->create(['fee_category_id' => $this->category->id, 'amount' => 1000]);

        return $feeSet;
    }

    private function payload(?AcademicSession $session): array
    {
        return [
            'name' => 'Admission',
            'academic_session_id' => $session?->id,
            'school_class_id' => $this->one->id,
            'frequency' => 'yearly',
            'due_date' => '2027-01-01',
            'fee_category_id' => [$this->category->id],
            'amount' => [1000],
        ];
    }

    private function assertAssignedTo(array $students, FeeSet $feeSet): void
    {
        $this->assertEqualsCanonicalizing(
            array_map(fn (Student $student) => $student->id, $students),
            Fee::where('fee_set_id', $feeSet->id)->pluck('student_id')->all()
        );
    }
}
