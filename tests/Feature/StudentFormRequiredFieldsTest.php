<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The fields marked * on the student form are the ones the server insists on.
class StudentFormRequiredFieldsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Class 1', 'name_bn' => 'Class 1', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);

        return array_merge([
            'full_name_en' => 'Test Student',
            'gender' => Student::MALE,
            'religion' => Student::ISLAM,
            'father_name' => 'Test Father',
            'mother_name' => 'Test Mother',
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'disable' => 0,
        ], $overrides);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    public function test_only_the_required_fields_are_enough_to_admit_a_student(): void
    {
        $this->actingAs($this->admin())->post(route('students.admission.store'), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Student::count());
    }

    public function test_each_required_field_is_refused_when_missing(): void
    {
        $admin = $this->admin();

        foreach (['full_name_en', 'gender', 'religion', 'father_name', 'mother_name', 'academic_session_id', 'school_class_id', 'section_id'] as $field) {
            $this->actingAs($admin)->post(route('students.admission.store'), array_merge($this->payload(), [$field => null]))
                ->assertSessionHasErrors($field);
        }

        $this->assertSame(0, Student::count());
    }

    public function test_the_form_offers_a_required_fields_only_switch_for_new_students_only(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('students.admission'))->assertOk()
            ->assertSee('id="minimalView"', false)
            ->assertSee('data-minimal-hide', false);

        $student = Student::create(['full_name_en' => 'Saved', 'student_cid' => 'STD-1', 'gender' => 1, 'religion' => 1, 'status' => 1]);
        $this->actingAs($admin)->get(route('students.edit', $student->id))->assertOk()
            ->assertDontSee('id="minimalView"', false);
    }
}
