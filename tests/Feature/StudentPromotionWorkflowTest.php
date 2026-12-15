<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\StudentSubject;
use App\Models\Subject;
use App\Models\SubjectClassAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPromotionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function gradeForTotal(float $total): array
    {
        if ($total >= 80) {
            return ['letter' => 'A+', 'gpa' => 5];
        }

        if ($total >= 70) {
            return ['letter' => 'A', 'gpa' => 4.5];
        }

        if ($total >= 60) {
            return ['letter' => 'A-', 'gpa' => 4];
        }

        if ($total >= 50) {
            return ['letter' => 'B', 'gpa' => 3];
        }

        if ($total >= 33) {
            return ['letter' => 'C', 'gpa' => 2];
        }

        return ['letter' => 'F', 'gpa' => 0];
    }

    private function buildScenario(array $studentRows): array
    {
        $user = User::factory()->create();

        $sourceSession = AcademicSession::create([
            'name_en' => '2025',
            'name_bn' => '২০২৫',
            'status' => 1,
        ]);

        $targetSession = AcademicSession::create([
            'name_en' => '2026',
            'name_bn' => '২০২৬',
            'status' => 1,
        ]);

        $sourceClass = SchoolClass::create([
            'name_en' => 'Class 5',
            'name_bn' => 'Class 5',
            'status' => 1,
        ]);

        $targetClass = SchoolClass::create([
            'name_en' => 'Class 6',
            'name_bn' => 'Class 6',
            'status' => 1,
        ]);

        $section = Section::create([
            'school_class_id' => $sourceClass->id,
            'name_en' => 'A',
            'name_bn' => 'A',
        ]);

        $subjects = collect();
        $subjectCount = count($studentRows[0]['totals']);
        for ($i = 1; $i <= $subjectCount; $i++) {
            $subject = Subject::create([
                'name' => 'Subject ' . $i,
                'code' => 'S' . $i,
                'type' => 'mandatory',
                'has_multiple_papers' => false,
                'combine_papers_for_result' => false,
                'parent_id' => null,
                'is_parent' => false,
                'is_paper' => false,
                'creative_marks' => 25,
                'mcq_marks' => 25,
                'practical_marks' => 25,
                'viva_marks' => 25,
                'pass_mark' => 33,
                'is_active' => true,
            ]);

            foreach ([$sourceClass->id, $targetClass->id] as $classId) {
                SubjectClassAssignment::create([
                    'subject_id' => $subject->id,
                    'school_class_id' => $classId,
                    'group_id' => null,
                    'gender' => 'all',
                    'religion' => 'all',
                    'is_optional' => false,
                    'is_compulsory' => true,
                    'exclusive_group_key' => null,
                    'is_active' => true,
                ]);
            }

            $subjects->push($subject);
        }

        $feeCategory = FeeCategory::create([
            'name' => 'Tuition Fee',
            'bn_name' => 'Tuition Fee',
            'description' => 'Promotion fee category',
            'status' => 1,
            'is_transport' => 0,
            'student_type' => 'both',
        ]);

        $feeSet = FeeSet::create([
            'name' => 'Target Class Fee Set',
            'bn_name' => 'Target Class Fee Set',
            'academic_session_id' => $targetSession->id,
            'school_class_id' => $targetClass->id,
            'group_id' => null,
            'frequency' => 'yearly',
            'description' => 'Fee set for promoted students',
            'month' => null,
        ]);

        FeeSetItem::create([
            'fee_set_id' => $feeSet->id,
            'fee_category_id' => $feeCategory->id,
            'amount' => 150,
        ]);

        $exam = Exam::create([
            'name' => 'Terminal Final',
            'type' => Exam::TYPE_TERMINAL,
            'academic_session_id' => $sourceSession->id,
            'year' => 2025,
            'status' => Exam::STATUS_PUBLISHED,
        ]);

        $students = collect();
        foreach ($studentRows as $index => $row) {
            $student = Student::create([
                'full_name_en' => $row['name'],
                'student_cid' => $row['cid'],
                'status' => 1,
            ]);

            $academicInfo = StudentAcademicInformation::create([
                'student_id' => $student->id,
                'academic_session_id' => $sourceSession->id,
                'school_class_id' => $sourceClass->id,
                'section_id' => $section->id,
                'group_id' => null,
                'roll' => (string) ($index + 1),
                'academic_status' => 'active',
                'promotion_status' => 'new_admission',
                'is_current' => true,
            ]);

            foreach ($row['totals'] as $subjectIndex => $total) {
                $grade = $this->gradeForTotal((float) $total);

                ExamMark::create([
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'subject_id' => $subjects[$subjectIndex]->id,
                    'total' => $total,
                    'is_absent' => false,
                    'letter_grade' => $grade['letter'],
                    'gpa' => $grade['gpa'],
                ]);
            }

            $students->push([
                'student' => $student,
                'academic_info' => $academicInfo,
            ]);
        }

        return compact('user', 'sourceSession', 'targetSession', 'sourceClass', 'targetClass', 'section', 'subjects', 'exam', 'students', 'feeSet');
    }

    private function promotionPostPayload(array $scenario, array $rows, array $overrides = []): array
    {
        $payload = array_merge([
            'source_session_id' => $scenario['sourceSession']->id,
            'source_class_id' => $scenario['sourceClass']->id,
            'target_session_id' => $scenario['targetSession']->id,
            'target_class_id' => $scenario['targetClass']->id,
            'promotion_mode' => 'final_term_merit_list',
            'fail_threshold' => 1,
            'student_id' => null,
            'promotions' => $rows,
        ], $overrides);

        return $payload;
    }

    public function test_promote_page_renders_source_and_target_filters(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [80, 80]],
        ]);

        $response = $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->get(route('students.promote'));

        $response->assertOk();
        $response->assertSee('Source Session');
        $response->assertSee('Source Class');
        $response->assertSee('Target Session');
        $response->assertSee('Target Class');
        $response->assertSee('Student ID');
        $response->assertSee('Promotion Mode');
        $response->assertSee('Final Term Merit List');
        $response->assertSee('N Subjects Fail');
        $response->assertSee('Custom');
        $response->assertDontSee('Merit Rank');
    }

    public function test_single_student_promotion_promotes_only_the_selected_student(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [80, 80]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [70, 70]],
        ]);

        $student = $scenario['students'][0]['student'];
        $academicInfo = $scenario['students'][0]['academic_info'];

        $response = $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->get(route('students.promote', [
                'source_session_id' => $scenario['sourceSession']->id,
                'source_class_id' => $scenario['sourceClass']->id,
                'target_session_id' => $scenario['targetSession']->id,
                'target_class_id' => $scenario['targetClass']->id,
                'student_id' => $student->student_cid,
                'promotion_mode' => 'custom',
            ]));

        $response->assertOk();
        $response->assertSee($student->full_name_en);
        $response->assertDontSee('Beta Student');

        $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, [
                [
                    'selected' => 1,
                    'source_academic_information_id' => $academicInfo->id,
                    'student_id' => $student->id,
                    'target_section_id' => $scenario['section']->id,
                    'target_group_id' => null,
                    'target_roll' => 1,
                ],
            ], [
                'promotion_mode' => 'custom',
            ]))
            ->assertRedirect();

        $targetRecord = StudentAcademicInformation::query()
            ->where('student_id', $student->id)
            ->where('academic_session_id', $scenario['targetSession']->id)
            ->first();

        $this->assertNotNull($targetRecord);
        $this->assertSame($academicInfo->id, $targetRecord->previous_academic_information_id);
        $this->assertTrue($targetRecord->is_current);
        $this->assertSame('1', (string) $targetRecord->roll);
        $this->assertFalse((bool) $academicInfo->fresh()->is_current);

        $this->assertDatabaseHas('fees', [
            'student_id' => $student->id,
            'fee_set_id' => $scenario['feeSet']->id,
            'amount' => 150,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('student_subjects', [
            'student_id' => $student->id,
            'subject_id' => $scenario['subjects'][0]->id,
            'academic_session_id' => $scenario['targetSession']->id,
            'school_class_id' => $scenario['targetClass']->id,
            'is_optional' => 0,
            'is_mandatory' => 1,
        ]);
    }

    public function test_retained_student_is_marked_as_repeater_and_promoted_student_is_not(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [80, 80]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [20, 20]],
        ]);
        $row = fn (int $index) => [
            'selected' => 1,
            'source_academic_information_id' => $scenario['students'][$index]['academic_info']->id,
            'student_id' => $scenario['students'][$index]['student']->id,
            'target_section_id' => $scenario['section']->id,
            'target_group_id' => null,
            'target_roll' => $index + 1,
        ];
        $targetRecord = fn (int $index) => StudentAcademicInformation::query()
            ->where('student_id', $scenario['students'][$index]['student']->id)
            ->where('academic_session_id', $scenario['targetSession']->id)
            ->firstOrFail();

        $this->withoutMiddleware()->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, [$row(0)], ['promotion_mode' => 'custom']))
            ->assertRedirect();
        $this->withoutMiddleware()->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, [$row(1)], ['promotion_mode' => 'custom', 'target_class_id' => $scenario['sourceClass']->id]))
            ->assertRedirect();

        $this->assertSame('promoted', $targetRecord(0)->promotion_status);
        $this->assertFalse($targetRecord(0)->is_repeater);
        $this->assertSame('retained', $targetRecord(1)->promotion_status);
        $this->assertTrue($targetRecord(1)->is_repeater);
    }

    public function test_merit_mode_assigns_sequential_target_rolls(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [85, 85]],
            ['name' => 'Gamma Student', 'cid' => 'CID-003', 'totals' => [75, 75]],
        ]);

        $response = $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->get(route('students.promote', [
                'source_session_id' => $scenario['sourceSession']->id,
                'source_class_id' => $scenario['sourceClass']->id,
                'target_session_id' => $scenario['targetSession']->id,
                'target_class_id' => $scenario['targetClass']->id,
                'promotion_mode' => 'final_term_merit_list',
            ]));

        $response->assertOk();
        $response->assertSeeInOrder(['Alpha Student', 'Beta Student', 'Gamma Student']);

        $payloadRows = [];
        foreach ($scenario['students'] as $index => $row) {
            $payloadRows[$index] = [
                'selected' => 1,
                'source_academic_information_id' => $row['academic_info']->id,
                'student_id' => $row['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => $index + 1,
            ];
        }

        $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $payloadRows))
            ->assertRedirect();

        $targetRolls = StudentAcademicInformation::query()
            ->whereIn('student_id', $scenario['students']->pluck('student.id')->all())
            ->where('academic_session_id', $scenario['targetSession']->id)
            ->orderBy('student_id')
            ->pluck('roll')
            ->all();

        $this->assertSame(['1', '2', '3'], array_values($targetRolls));
    }

    public function test_skipped_row_in_merit_mode_keeps_later_target_rolls(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [85, 85]],
            ['name' => 'Gamma Student', 'cid' => 'CID-003', 'totals' => [75, 75]],
        ]);

        $payloadRows = [
            [
                'selected' => 1,
                'source_academic_information_id' => $scenario['students'][0]['academic_info']->id,
                'student_id' => $scenario['students'][0]['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => 1,
            ],
            [
                'source_academic_information_id' => $scenario['students'][1]['academic_info']->id,
                'student_id' => $scenario['students'][1]['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => 2,
            ],
            [
                'selected' => 1,
                'source_academic_information_id' => $scenario['students'][2]['academic_info']->id,
                'student_id' => $scenario['students'][2]['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => 3,
            ],
        ];

        $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $payloadRows))
            ->assertRedirect();

        $records = StudentAcademicInformation::query()
            ->where('academic_session_id', $scenario['targetSession']->id)
            ->orderBy('roll')
            ->get();

        $this->assertCount(2, $records);
        $this->assertSame(['1', '3'], $records->pluck('roll')->all());
        $this->assertSame([$scenario['students'][0]['student']->id, $scenario['students'][2]['student']->id], $records->pluck('student_id')->all());
    }

    public function test_custom_mode_rejects_duplicate_target_rolls(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [80, 80]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [70, 70]],
        ]);

        $payloadRows = [
            [
                'selected' => 1,
                'source_academic_information_id' => $scenario['students'][0]['academic_info']->id,
                'student_id' => $scenario['students'][0]['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => 1,
            ],
            [
                'selected' => 1,
                'source_academic_information_id' => $scenario['students'][1]['academic_info']->id,
                'student_id' => $scenario['students'][1]['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => 1,
            ],
        ];

        $response = $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $payloadRows, [
                'promotion_mode' => 'custom',
            ]));

        $response->assertSessionHasErrors('promotions');
        $this->assertDatabaseMissing('student_academic_information', [
            'academic_session_id' => $scenario['targetSession']->id,
        ]);
    }

    public function test_fail_based_cohort_loading_filters_by_threshold(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Failing Student', 'cid' => 'CID-001', 'totals' => [20, 20]],
            ['name' => 'Passing Student', 'cid' => 'CID-002', 'totals' => [80, 80]],
        ]);

        $response = $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->get(route('students.promote', [
                'source_session_id' => $scenario['sourceSession']->id,
                'source_class_id' => $scenario['sourceClass']->id,
                'target_session_id' => $scenario['targetSession']->id,
                'target_class_id' => $scenario['targetClass']->id,
                'promotion_mode' => 'n_subjects_fail',
                'fail_threshold' => 2,
            ]));

        $response->assertOk();
        $response->assertSee('Failing Student');
        $response->assertSee('Failed in 2 subject(s)');
        $response->assertSee('name="promotions[0][source_academic_information_id]"', false);
    }

    public function test_prevents_duplicate_current_records_for_target_session(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [80, 80]],
        ]);

        $student = $scenario['students'][0]['student'];
        $academicInfo = $scenario['students'][0]['academic_info'];

        StudentAcademicInformation::create([
            'student_id' => $student->id,
            'academic_session_id' => $scenario['targetSession']->id,
            'school_class_id' => $scenario['targetClass']->id,
            'section_id' => $scenario['section']->id,
            'group_id' => null,
            'roll' => '1',
            'academic_status' => 'active',
            'promotion_status' => 'promoted',
            'is_current' => true,
            'previous_academic_information_id' => $academicInfo->id,
        ]);

        $response = $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, [
                [
                    'selected' => 1,
                    'source_academic_information_id' => $academicInfo->id,
                    'student_id' => $student->id,
                    'target_section_id' => $scenario['section']->id,
                    'target_group_id' => null,
                    'target_roll' => 2,
                ],
            ]));

        $response->assertSessionHasErrors('target_session_id');
        $this->assertSame(1, StudentAcademicInformation::query()
            ->where('student_id', $student->id)
            ->where('academic_session_id', $scenario['targetSession']->id)
            ->count());
    }

    public function test_target_roll_is_disabled_by_default_except_in_custom_mode(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [80, 80]],
        ]);

        $page = fn (string $mode) => $this->withoutMiddleware()
            ->actingAs($scenario['user'])
            ->get(route('students.promote', [
                'source_session_id' => $scenario['sourceSession']->id,
                'source_class_id' => $scenario['sourceClass']->id,
                'target_session_id' => $scenario['targetSession']->id,
                'target_class_id' => $scenario['targetClass']->id,
                'promotion_mode' => $mode,
            ]))
            ->assertOk()
            ->assertSee('Enable Target Roll')
            ->getContent();

        $merit = $page('final_term_merit_list');
        $this->assertDoesNotMatchRegularExpression('/id="targetRollToggle"[^>]*\schecked/', $merit);
        $this->assertMatchesRegularExpression('/class="ds-input target-roll"[^>]*\sreadonly/', $merit);

        $custom = $page('custom');
        $this->assertMatchesRegularExpression('/id="targetRollToggle"[^>]*\schecked/', $custom);
        $this->assertDoesNotMatchRegularExpression('/class="ds-input target-roll"[^>]*\sreadonly/', $custom);
    }

    public function test_duplicate_target_rolls_in_one_section_are_rejected_in_every_mode(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [85, 85]],
        ]);

        foreach (['final_term_merit_list', 'n_subjects_fail', 'custom'] as $mode) {
            $rows = $scenario['students']->map(fn (array $row) => [
                'selected' => 1,
                'source_academic_information_id' => $row['academic_info']->id,
                'student_id' => $row['student']->id,
                'target_section_id' => $scenario['section']->id,
                'target_group_id' => null,
                'target_roll' => 1,
            ])->all();

            $this->withoutMiddleware()->actingAs($scenario['user'])
                ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $rows, ['promotion_mode' => $mode]))
                ->assertSessionHasErrors('promotions');
        }

        $this->assertDatabaseMissing('student_academic_information', ['academic_session_id' => $scenario['targetSession']->id]);
    }

    public function test_the_same_target_roll_is_allowed_in_different_sections(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [85, 85]],
        ]);
        $otherSection = Section::create(['school_class_id' => $scenario['targetClass']->id, 'name_en' => 'B', 'name_bn' => 'B']);

        $rows = $scenario['students']->map(fn (array $row, int $index) => [
            'selected' => 1,
            'source_academic_information_id' => $row['academic_info']->id,
            'student_id' => $row['student']->id,
            'target_section_id' => $index === 0 ? $scenario['section']->id : $otherSection->id,
            'target_group_id' => null,
            'target_roll' => 1,
        ])->all();

        $this->withoutMiddleware()->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $rows, ['promotion_mode' => 'custom']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, StudentAcademicInformation::where('academic_session_id', $scenario['targetSession']->id)->count());
    }

    private function targetSection(array $scenario, string $name = 'A'): Section
    {
        return Section::firstOrCreate(
            ['school_class_id' => $scenario['targetClass']->id, 'name_en' => $name],
            ['name_bn' => $name]
        );
    }

    private function occupyTargetRoll(array $scenario, int $roll, ?int $sectionId = null): StudentAcademicInformation
    {
        $student = Student::create(['full_name_en' => 'Already There ' . $roll, 'student_cid' => 'CID-OLD-' . $roll, 'status' => 1]);

        return StudentAcademicInformation::create([
            'student_id' => $student->id,
            'academic_session_id' => $scenario['targetSession']->id,
            'school_class_id' => $scenario['targetClass']->id,
            'section_id' => $sectionId ?? $this->targetSection($scenario)->id,
            'group_id' => null,
            'roll' => (string) $roll,
            'academic_status' => 'active',
            'promotion_status' => 'new_admission',
            'is_current' => true,
        ]);
    }

    private function loadPromotionPage(array $scenario)
    {
        return $this->withoutMiddleware()->actingAs($scenario['user'])
            ->get(route('students.promote', [
                'source_session_id' => $scenario['sourceSession']->id,
                'source_class_id' => $scenario['sourceClass']->id,
                'target_session_id' => $scenario['targetSession']->id,
                'target_class_id' => $scenario['targetClass']->id,
            ]))
            ->assertOk();
    }

    public function test_promoted_students_take_the_first_rolls_and_existing_ones_are_previewed_after_them(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [85, 85]],
        ]);
        $second = $this->occupyTargetRoll($scenario, 2);
        $first = $this->occupyTargetRoll($scenario, 1);

        $response = $this->loadPromotionPage($scenario);

        $this->assertSame([1, 2], $response->viewData('students')->pluck('target_roll')->all());
        $existing = $response->viewData('existingStudents');
        $this->assertSame([$first->id, $second->id], $existing->pluck('academic_info.id')->all());
        $this->assertSame([3, 4], $existing->pluck('new_roll')->all());
        $response->assertSee('Already There 1');
    }

    public function test_students_are_placed_in_the_target_class_section_with_the_same_name(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
        ]);
        $section = $this->targetSection($scenario);

        $students = $this->loadPromotionPage($scenario)->viewData('students');

        $this->assertSame($section->id, $students->first()['target_section_id']);
    }

    public function test_promoting_moves_existing_target_students_after_the_promoted_ones(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [85, 85]],
        ]);
        $section = $this->targetSection($scenario);
        $first = $this->occupyTargetRoll($scenario, 1);
        $second = $this->occupyTargetRoll($scenario, 2);
        $elsewhere = $this->occupyTargetRoll($scenario, 7, $this->targetSection($scenario, 'B')->id);

        $rows = $scenario['students']->map(fn (array $row, int $index) => [
            'selected' => 1,
            'source_academic_information_id' => $row['academic_info']->id,
            'student_id' => $row['student']->id,
            'target_section_id' => $section->id,
            'target_group_id' => null,
            'target_roll' => $index + 1,
        ])->all();

        $this->withoutMiddleware()->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $rows))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 student(s) promoted successfully. 2 student(s) already in the class moved to later rolls.');

        $this->assertSame('3', (string) $first->fresh()->roll);
        $this->assertSame('4', (string) $second->fresh()->roll);
        $this->assertSame('7', (string) $elsewhere->fresh()->roll);
    }

    public function test_rows_ticked_repeat_stay_in_the_source_class_after_its_existing_rolls(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
            ['name' => 'Beta Student', 'cid' => 'CID-002', 'totals' => [20, 20]],
            ['name' => 'Gamma Student', 'cid' => 'CID-003', 'totals' => [85, 85]],
        ]);
        // Someone is already in next year's source class with roll 4.
        $there = Student::create(['full_name_en' => 'Already Below', 'student_cid' => 'CID-BELOW', 'status' => 1]);
        $existing = StudentAcademicInformation::create([
            'student_id' => $there->id,
            'academic_session_id' => $scenario['targetSession']->id,
            'school_class_id' => $scenario['sourceClass']->id,
            'section_id' => $scenario['section']->id,
            'roll' => '4',
            'academic_status' => 'active',
            'promotion_status' => 'new_admission',
            'is_current' => true,
        ]);
        $section = $this->targetSection($scenario);

        $rows = $scenario['students']->map(fn (array $row, int $index) => [
            'selected' => 1,
            'source_academic_information_id' => $row['academic_info']->id,
            'student_id' => $row['student']->id,
            'target_section_id' => $section->id,
            'target_group_id' => null,
            // The repeater's roll is left to the server.
            'target_roll' => $index === 1 ? '' : ($index === 0 ? 1 : 2),
            'repeat' => $index === 1 ? 1 : null,
        ])->all();

        $this->withoutMiddleware()->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, $rows))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 student(s) promoted successfully. 1 student(s) retained in the same class.');

        $record = fn (int $index) => StudentAcademicInformation::query()
            ->where('student_id', $scenario['students'][$index]['student']->id)
            ->where('academic_session_id', $scenario['targetSession']->id)
            ->firstOrFail();

        $this->assertSame($scenario['sourceClass']->id, (int) $record(1)->school_class_id);
        $this->assertSame($scenario['section']->id, (int) $record(1)->section_id);
        $this->assertSame('retained', $record(1)->promotion_status);
        $this->assertTrue($record(1)->is_repeater);
        $this->assertSame('5', (string) $record(1)->roll);
        $this->assertSame('4', (string) $existing->fresh()->roll);
        $this->assertSame($scenario['targetClass']->id, (int) $record(0)->school_class_id);
        $this->assertSame('promoted', $record(2)->promotion_status);
        $this->assertSame('2', (string) $record(2)->roll);
    }

    public function test_repeat_column_shows_only_when_the_target_class_differs(): void
    {
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
        ]);

        $this->loadPromotionPage($scenario)->assertSee('promotions[0][repeat]', false);

        $scenario['targetClass'] = $scenario['sourceClass'];

        $this->loadPromotionPage($scenario)->assertDontSee('promotions[0][repeat]', false);
    }

    public function test_promotion_in_december_dates_fees_in_the_target_session_year(): void
    {
        \Carbon\Carbon::setTestNow('2025-12-15');
        $scenario = $this->buildScenario([
            ['name' => 'Alpha Student', 'cid' => 'CID-001', 'totals' => [95, 95]],
        ]);
        $row = $scenario['students'][0];

        $this->withoutMiddleware()->actingAs($scenario['user'])
            ->post(route('students.promote.store'), $this->promotionPostPayload($scenario, [[
                'selected' => 1,
                'source_academic_information_id' => $row['academic_info']->id,
                'student_id' => $row['student']->id,
                'target_section_id' => $this->targetSection($scenario)->id,
                'target_group_id' => null,
                'target_roll' => 1,
            ]]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-31', \App\Models\Fee::where('student_id', $row['student']->id)->firstOrFail()->due_date->toDateString());
    }
}
