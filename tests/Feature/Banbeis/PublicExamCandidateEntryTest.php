<?php

namespace Tests\Feature\Banbeis;

use App\Models\AcademicSession;
use App\Models\Group;
use App\Models\Permission;
use App\Models\PublicExamCandidate;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicExamCandidateEntryTest extends TestCase
{
    use RefreshDatabase, BuildsBanbeisSchool;

    private AcademicSession $session;
    private SchoolClass $ten;
    private StudentAcademicInformation $a;
    private StudentAcademicInformation $b;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->session = $this->makeSession('2026');
        $this->ten = $this->makeClass('Ten', 1);
        $science = Group::create(['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান', 'status' => 1]);
        $this->a = $this->enrolStudent($this->session, $this->ten, ['full_name_en' => 'Anika'], ['group_id' => $science->id]);
        $this->b = $this->enrolStudent($this->session, $this->ten, ['full_name_en' => 'Babul']);
        $left = $this->enrolStudent($this->session, $this->ten, ['full_name_en' => 'Left Already']);
        $this->logStatus($left, 'checkout', 'transferred', '2026-02-01');
        $this->admin = User::factory()->create(['is_super_admin' => true]);
    }

    private function save(array $rows)
    {
        return $this->actingAs($this->admin)->post(route('annual-survey.public-exams.save'), [
            'academic_session_id' => $this->session->id, 'exam' => 'SSC', 'school_class_id' => $this->ten->id, 'rows' => $rows,
        ]);
    }

    public function test_page_lists_the_class_active_students(): void
    {
        $this->actingAs($this->admin)
            ->get(route('annual-survey.public-exams.index', ['academic_session_id' => $this->session->id, 'exam' => 'SSC', 'school_class_id' => $this->ten->id]))
            ->assertOk()
            ->assertSee('Public Exam Candidates')
            ->assertSee('Anika')
            ->assertSee('Babul')
            ->assertDontSee('Left Already')
            ->assertSee('Mark all registered');
    }

    public function test_saving_creates_and_updates_candidates_and_copies_the_group(): void
    {
        $this->save([
            $this->a->student_id => ['is_registered' => '1', 'registration_no' => '1234', 'exam_roll' => '55', 'has_appeared' => '1', 'result_status' => 'passed', 'gpa' => '4.75'],
            $this->b->student_id => ['is_registered' => '1', 'registration_no' => '1235'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $a = PublicExamCandidate::where('student_id', $this->a->student_id)->first();
        $this->assertTrue($a->has_appeared);
        $this->assertSame('passed', $a->result_status);
        $this->assertSame('4.75', (string) $a->gpa);
        $this->assertSame($this->a->group_id, $a->group_id);
        $this->assertSame('SSC', $a->exam);

        $this->save([
            $this->a->student_id => ['is_registered' => '1', 'registration_no' => '1234', 'has_appeared' => '1', 'result_status' => 'failed'],
            $this->b->student_id => ['is_registered' => '1', 'registration_no' => '1235', 'result_status' => 'absent'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, PublicExamCandidate::count());
        $this->assertSame('failed', $a->fresh()->result_status);
        $this->assertNull($a->fresh()->gpa);
        $this->assertSame('absent', PublicExamCandidate::where('student_id', $this->b->student_id)->value('result_status'));
    }

    public function test_passed_requires_appeared_and_not_appeared_cannot_fail(): void
    {
        $this->save([$this->a->student_id => ['is_registered' => '1', 'result_status' => 'passed']])
            ->assertSessionHasErrors('rows.' . $this->a->student_id . '.result_status');
        $this->save([$this->a->student_id => ['is_registered' => '1', 'result_status' => 'failed']])
            ->assertSessionHasErrors('rows.' . $this->a->student_id . '.result_status');
        $this->assertSame(0, PublicExamCandidate::count());
    }

    public function test_students_outside_the_class_are_rejected(): void
    {
        $other = $this->enrolStudent($this->session, $this->makeClass('Nine', 2));

        $this->save([$other->student_id => ['is_registered' => '1']])->assertSessionHasErrors('rows');
        $this->assertSame(0, PublicExamCandidate::count());
    }

    public function test_a_candidate_who_left_later_stays_on_the_page_and_can_be_edited(): void
    {
        $this->save([$this->b->student_id => ['is_registered' => '1', 'registration_no' => '1235']])->assertSessionHasNoErrors();
        $this->logStatus($this->b->fresh(), 'checkout', 'transferred', '2026-11-01');

        $this->actingAs($this->admin)
            ->get(route('annual-survey.public-exams.index', ['academic_session_id' => $this->session->id, 'exam' => 'SSC', 'school_class_id' => $this->ten->id]))
            ->assertOk()
            ->assertSee('Babul')
            ->assertSee('Left the school')
            ->assertDontSee('Left Already');

        $this->save([$this->b->student_id => ['is_registered' => '1', 'registration_no' => '1235', 'has_appeared' => '1', 'result_status' => 'passed']])
            ->assertSessionHasNoErrors();
        $this->assertSame('passed', PublicExamCandidate::where('student_id', $this->b->student_id)->value('result_status'));
    }

    public function test_rows_can_arrive_as_one_json_field(): void
    {
        $this->actingAs($this->admin)->post(route('annual-survey.public-exams.save'), [
            'academic_session_id' => $this->session->id, 'exam' => 'SSC', 'school_class_id' => $this->ten->id,
            'expected_rows' => 2,
            'rows_json' => json_encode([
                $this->a->student_id => ['is_registered' => '1', 'registration_no' => '1234', 'has_appeared' => '1', 'result_status' => 'passed', 'gpa' => '5.00'],
                $this->b->student_id => ['is_registered' => '1', 'registration_no' => '1235'],
            ]),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, PublicExamCandidate::count());
        $this->assertSame('passed', PublicExamCandidate::where('student_id', $this->a->student_id)->value('result_status'));
    }

    public function test_a_save_missing_rows_is_refused_instead_of_partly_saved(): void
    {
        // What PHP's max_input_vars does to a big class: the last rows never arrive.
        $this->actingAs($this->admin)->post(route('annual-survey.public-exams.save'), [
            'academic_session_id' => $this->session->id, 'exam' => 'SSC', 'school_class_id' => $this->ten->id,
            'expected_rows' => 2,
            'rows' => [$this->a->student_id => ['is_registered' => '1']],
        ])->assertSessionHasErrors('rows');

        $this->assertSame(0, PublicExamCandidate::count());
    }

    public function test_appeared_requires_registered(): void
    {
        $this->save([$this->a->student_id => ['is_registered' => '0', 'has_appeared' => '1']])
            ->assertSessionHasErrors('rows.' . $this->a->student_id . '.has_appeared');
        $this->assertSame(0, PublicExamCandidate::count());
    }

    public function test_students_who_graduated_or_left_after_the_reference_date_can_be_entered(): void
    {
        $graduate = $this->enrolStudent($this->session, $this->ten, ['full_name_en' => 'Graduated Gita']);
        $this->logStatus($graduate, 'checkout', 'graduated', '2026-12-20');
        $lateLeaver = $this->enrolStudent($this->session, $this->ten, ['full_name_en' => 'Late Leaver']);
        $this->logStatus($lateLeaver, 'checkout', 'transferred', '2026-10-01'); // after 15 Sep

        $this->actingAs($this->admin)
            ->get(route('annual-survey.public-exams.index', ['academic_session_id' => $this->session->id, 'exam' => 'SSC', 'school_class_id' => $this->ten->id]))
            ->assertSee('Graduated Gita')
            ->assertSee('Late Leaver')
            ->assertDontSee('Left Already'); // left in February, before the reference date

        $this->save([$graduate->student_id => ['is_registered' => '1', 'has_appeared' => '1', 'result_status' => 'passed']])
            ->assertSessionHasNoErrors();
        $this->assertSame('passed', PublicExamCandidate::where('student_id', $graduate->student_id)->value('result_status'));
    }

    public function test_staff_without_the_permission_get_403(): void
    {
        $role = Role::create(['name' => 'Viewer']);
        $role->permissions()->attach(Permission::firstOrCreate(['name' => 'view_annual_survey_reports'], ['display_name' => 'View Annual Survey Reports']));
        $viewer = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($viewer)->get(route('annual-survey.public-exams.index'))->assertForbidden();
        $this->actingAs($viewer)->post(route('annual-survey.public-exams.save'), [])->assertForbidden();
    }
}
