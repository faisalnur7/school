<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\RoutineHiddenTeacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoutineTeacherVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The routine list sorts days with MySQL's FIELD(); give SQLite an equivalent.
        $pdo = DB::connection()->getPdo();
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->sqliteCreateFunction('FIELD', function ($value, ...$list) {
                $index = array_search($value, $list, true);

                return $index === false ? 0 : $index + 1;
            });
        }
    }

    private function teacher(string $name, string $code): Employee
    {
        return Employee::create([
            'user_id' => User::factory()->create()->id,
            'designation_id' => Designation::firstOrCreate(
                ['name' => 'Teacher'],
                ['employee_type' => 'teacher', 'hierarchy_level' => 1, 'status' => 'active'],
            )->id,
            'employee_id' => $code,
            'name' => $name,
            'employee_type' => 'teacher',
            'gender' => 'male',
            'joining_date' => '2024-01-01',
            'status' => 'active',
        ]);
    }

    public function test_teacherwise_playground_lists_teachers_not_linked_to_the_session(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $oldSession = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $newSession = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $teacher = $this->teacher('Only Old Session Teacher', 'T-001');
        $teacher->academicSessions()->sync([$oldSession->id]);

        $response = $this
            ->actingAs($user)
            ->get(route('routines.index', ['view' => 'teacherwise-playground', 'academic_session_id' => $newSession->id]));

        $response->assertOk();
        $response->assertSee('data-teacher-id="' . $teacher->id . '"', false);
        $response->assertSee('id="teacherwise-teachers-modal"', false);
    }

    public function test_hidden_teacher_row_is_kept_out_of_view_and_unchecked_in_the_modal(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $shown = $this->teacher('Shown Teacher', 'T-001');
        $hidden = $this->teacher('Hidden Teacher', 'T-002');
        RoutineHiddenTeacher::create(['teacher_id' => $hidden->id]);

        $response = $this
            ->actingAs($user)
            ->get(route('routines.index', ['view' => 'teacherwise-playground']));

        $response->assertOk();
        $response->assertSee('aria-label="Reorder Hidden Teacher" hidden', false);
        $response->assertSee('aria-label="Reorder Shown Teacher">', false);
        $response->assertSee('id="teacherwise-teacher-' . $shown->id . '" value="' . $shown->id . '" checked', false);
        $response->assertDontSee('id="teacherwise-teacher-' . $hidden->id . '" value="' . $hidden->id . '" checked', false);
    }

    public function test_saving_the_teacher_list_hides_unchecked_teachers(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $keep = $this->teacher('Keep Teacher', 'T-001');
        $hide = $this->teacher('Hide Teacher', 'T-002');
        RoutineHiddenTeacher::create(['teacher_id' => $keep->id]);

        $this->withoutMiddleware()
            ->actingAs($user)
            ->postJson(route('routines.teacherwise-playground.teachers'), ['visible_teacher_ids' => [$keep->id]])
            ->assertOk();

        $this->assertSame([$hide->id], RoutineHiddenTeacher::pluck('teacher_id')->all());
    }
}
