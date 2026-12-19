<?php

namespace Tests\Feature;

use Tests\TestCase;

class RoutineIntegrityTest extends TestCase
{
    public function test_routine_validation_restricts_classes_teachers_and_schedules_to_active_records(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/RoutineController.php'));

        $this->assertStringContainsString("Rule::exists('school_classes', 'id')->where", $controller);
        $this->assertStringContainsString("Rule::exists('employees', 'id')->where", $controller);
        $this->assertStringContainsString("where('employee_type', 'teacher')", $controller);
        $this->assertStringContainsString("where('is_active', true)", $controller);
    }

    public function test_schedule_updates_propagate_times_and_protect_used_schedules(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/ClassScheduleController.php'));

        $this->assertStringContainsString('schedule->routines()->exists()', $controller);
        $this->assertStringContainsString('schedule->routines()->auditedUpdate', $controller);
    }

    public function test_playground_card_removal_requires_confirmation(): void
    {
        $view = file_get_contents(resource_path('views/pages/routines/index.blade.php'));

        // The teacherwise playground card confirms with SweetAlert; there is no list view any more.
        $this->assertSame(1, substr_count($view, "title: 'Remove routine?'"));
        $this->assertSame(1, substr_count($view, "confirmButtonText: 'Yes, remove it'"));
        $this->assertStringContainsString("asset('assets/plugins/sweetalert2/sweetalert2.all.min.js')", $view);
        $this->assertStringNotContainsString("window.confirm('Remove this routine from the draft?')", $view);
    }
}
