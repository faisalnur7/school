<?php

namespace Tests\Feature;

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
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentEditEnrolmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private AcademicSession $lastYear;
    private AcademicSession $thisYear;
    private SchoolClass $six;
    private SchoolClass $seven;
    private Section $sixA;
    private Section $sevenA;
    private Section $sevenB;
    private Student $student;
    private StudentAcademicInformation $old;
    private StudentAcademicInformation $current;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->lastYear = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $this->thisYear = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $this->six = SchoolClass::create(['name_en' => 'Six', 'name_bn' => 'Six', 'status' => 1]);
        $this->seven = SchoolClass::create(['name_en' => 'Seven', 'name_bn' => 'Seven', 'status' => 1]);
        $this->sixA = Section::create(['school_class_id' => $this->six->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $this->sevenA = Section::create(['school_class_id' => $this->seven->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $this->sevenB = Section::create(['school_class_id' => $this->seven->id, 'name_en' => 'B', 'name_bn' => 'B']);

        $this->student = Student::create(['full_name_en' => 'Karim', 'student_cid' => 'STD-1', 'gender' => 1, 'religion' => 1, 'status' => 1]);
        $this->old = StudentAcademicInformation::create([
            'student_id' => $this->student->id, 'academic_session_id' => $this->lastYear->id,
            'school_class_id' => $this->six->id, 'section_id' => $this->sixA->id, 'roll' => '4',
            'academic_status' => 'promoted', 'promotion_status' => 'new_admission', 'is_current' => false,
            'is_stipend_holder' => false, 'result_status' => 'passed',
        ]);
        $this->current = StudentAcademicInformation::create([
            'student_id' => $this->student->id, 'academic_session_id' => $this->thisYear->id,
            'school_class_id' => $this->seven->id, 'section_id' => $this->sevenA->id, 'roll' => '9',
            'academic_status' => 'active', 'promotion_status' => 'promoted', 'is_current' => true,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name_en' => 'Karim',
            'student_cid' => 'STD-1',
            'gender' => 1,
            'religion' => 1,
            'disable' => 0,
            'academic_session_id' => $this->thisYear->id,
            'school_class_id' => $this->seven->id,
            'section_id' => $this->sevenB->id,
            'roll' => '12',
            'is_stipend_holder' => 0,
        ], $overrides);
    }

    public function test_edit_form_shows_the_latest_enrolment(): void
    {
        $this->actingAs($this->admin)->get(route('students.edit', $this->student->id))
            ->assertOk()
            ->assertViewHas('academicInfo', fn ($info) => $info->id === $this->current->id);
    }

    public function test_saving_a_promoted_student_changes_this_year_not_last_year(): void
    {
        $this->actingAs($this->admin)->post(route('students.update', $this->student->id), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));

        $old = $this->old->fresh();
        $this->assertSame($this->lastYear->id, (int) $old->academic_session_id);
        $this->assertSame($this->six->id, (int) $old->school_class_id);
        $this->assertSame($this->sixA->id, (int) $old->section_id);
        $this->assertSame('4', (string) $old->roll);
        $this->assertSame('passed', $old->result_status);

        $current = $this->current->fresh();
        $this->assertSame($this->sevenB->id, (int) $current->section_id);
        $this->assertSame('12', (string) $current->roll);
        $this->assertSame(2, StudentAcademicInformation::where('student_id', $this->student->id)->count());
    }

    public function test_saving_without_changing_the_class_keeps_the_fees(): void
    {
        $feeSet = FeeSet::create(['name' => 'Last year', 'academic_session_id' => $this->lastYear->id, 'school_class_id' => $this->six->id, 'frequency' => 'yearly']);
        $fee = Fee::create(['student_id' => $this->student->id, 'fee_set_id' => $feeSet->id, 'amount' => 500, 'paid_amount' => 500, 'due_date' => now(), 'status' => 'paid']);

        $this->actingAs($this->admin)->post(route('students.update', $this->student->id), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));

        $this->assertNotNull($fee->fresh());
    }

    public function test_a_student_with_no_enrolment_gets_one_on_save(): void
    {
        StudentAcademicInformation::query()->delete();

        $this->actingAs($this->admin)->post(route('students.update', $this->student->id), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));

        $this->assertSame(1, StudentAcademicInformation::where('student_id', $this->student->id)->count());
    }

    public function test_moving_this_year_into_a_session_another_enrolment_uses_is_refused(): void
    {
        $this->actingAs($this->admin)->post(route('students.update', $this->student->id), $this->payload(['academic_session_id' => $this->lastYear->id]))
            ->assertSessionHasErrors('academic_session_id');

        $this->assertSame($this->thisYear->id, (int) $this->current->fresh()->academic_session_id);
    }

    private function feeSet(AcademicSession $session, SchoolClass $class, string $name): FeeSet
    {
        return FeeSet::create(['name' => $name, 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'frequency' => 'yearly']);
    }

    private function fee(FeeSet $set, array $extra = []): Fee
    {
        return Fee::create(array_merge(['student_id' => $this->student->id, 'fee_set_id' => $set->id, 'amount' => 500, 'paid_amount' => 0, 'due_date' => now(), 'status' => 'pending'], $extra));
    }

    public function test_changing_the_class_switches_off_old_class_fees_instead_of_deleting(): void
    {
        $lastYearFee = $this->fee($this->feeSet($this->lastYear, $this->six, 'Six 2026'), ['paid_amount' => 500, 'status' => 'paid']);
        $sevenSet = $this->feeSet($this->thisYear, $this->seven, 'Seven 2027');
        $unpaid = $this->fee($sevenSet);
        $paid = $this->fee($sevenSet, ['paid_amount' => 500, 'status' => 'paid']);
        $partly = $this->fee($sevenSet, ['paid_amount' => 200, 'status' => 'partial']);
        $sixSet = $this->feeSet($this->thisYear, $this->six, 'Six 2027');
        $tuition = FeeCategory::create(['name' => 'Tuition', 'bn_name' => 'Tuition', 'status' => 1, 'student_type' => 'both']);
        FeeSetItem::create(['fee_set_id' => $sixSet->id, 'fee_category_id' => $tuition->id, 'amount' => 800]);

        $this->actingAs($this->admin)->post(route('students.update', $this->student->id), $this->payload(['school_class_id' => $this->six->id, 'section_id' => $this->sixA->id]))
            ->assertSessionHasNoErrors()->assertRedirect(route('students.index'));

        $this->assertSame(4, Fee::where('fee_set_id', '!=', $sixSet->id)->count(), 'no fee row is deleted');
        $this->assertFalse($unpaid->fresh()->is_active);
        $this->assertTrue($paid->fresh()->is_active);
        $this->assertTrue($partly->fresh()->is_active);
        $this->assertTrue($lastYearFee->fresh()->is_active);
        $this->assertTrue(Fee::where('fee_set_id', $sixSet->id)->where('is_active', true)->exists(), 'new class fees are set up');
    }
}
