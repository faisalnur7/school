<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentListPromotionBadgeTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $s2026;
    private AcademicSession $s2027;
    private SchoolClass $play;
    private SchoolClass $nursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->s2026 = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $this->s2027 = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $this->play = SchoolClass::create(['name_en' => 'Play', 'name_bn' => 'Play', 'status' => 1]);
        $this->nursery = SchoolClass::create(['name_en' => 'Nursery', 'name_bn' => 'Nursery', 'status' => 1]);
    }

    /** A student in Play 2026 (roll 0291) who then moved to the given class for 2027 (roll 1). */
    private function movedUp(SchoolClass $class, string $promotionStatus): Student
    {
        $student = Student::create(['full_name_en' => 'Moved Student', 'student_cid' => '0291', 'status' => 1]);
        $old = StudentAcademicInformation::create([
            'student_id' => $student->id, 'academic_session_id' => $this->s2026->id, 'school_class_id' => $this->play->id,
            'roll' => '0291', 'academic_status' => 'active', 'promotion_status' => 'new_admission', 'is_current' => false,
        ]);
        StudentAcademicInformation::create([
            'student_id' => $student->id, 'academic_session_id' => $this->s2027->id, 'school_class_id' => $class->id,
            'roll' => '1', 'academic_status' => 'active', 'promotion_status' => $promotionStatus, 'is_current' => true,
            'previous_academic_information_id' => $old->id,
        ]);

        return $student;
    }

    private function list(array $query)
    {
        return $this->withoutMiddleware()->get(route('students.index', $query))->assertOk();
    }

    public function test_old_enrolment_of_a_promoted_student_says_promoted_not_checked_out(): void
    {
        $this->movedUp($this->nursery, 'promoted');

        $this->list(['academic_session_id' => $this->s2026->id])
            ->assertSeeInOrder(['Moved Student', '>Promoted<'], false)
            ->assertDontSee('>Checked out<', false)
            ->assertDontSee('students-row is-checked-out', false);
    }

    public function test_old_enrolment_of_a_retained_student_says_retained(): void
    {
        $this->movedUp($this->play, 'retained');

        $this->list(['academic_session_id' => $this->s2026->id])
            ->assertSeeInOrder(['Moved Student', '>Retained<'], false)
            ->assertDontSee('>Checked out<', false);
    }

    public function test_each_session_shows_that_sessions_class_and_roll(): void
    {
        $this->movedUp($this->nursery, 'promoted');

        foreach ([[$this->s2026, 'Play', '0291'], [$this->s2027, 'Nursery', '1'], ['all', 'Nursery', '1']] as [$session, $class, $roll]) {
            $groups = $this->list(['academic_session_id' => $session instanceof AcademicSession ? $session->id : $session])
                ->viewData('groupedStudents');

            $this->assertSame($class, $groups->first()['class_name']);
            $this->assertSame($roll, $groups->first()['sections']->first()['students']->first()->academicInformations->last()->roll);
        }
    }

    public function test_class_filter_applies_to_the_chosen_session(): void
    {
        $this->movedUp($this->nursery, 'promoted');

        $this->list(['academic_session_id' => $this->s2027->id, 'school_class_id' => $this->play->id])
            ->assertDontSee('Moved Student');
        $this->list(['academic_session_id' => $this->s2027->id, 'school_class_id' => $this->nursery->id])
            ->assertSee('Moved Student');
    }
}
