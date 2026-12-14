<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\EducationalQualification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeFormDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_create_form_has_clear_sections_and_preserves_existing_fields(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        EducationalQualification::create([
            'name' => 'Bachelor of Education',
            'abbreviation' => 'B.Ed.',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('hr.employees.create'))
            ->assertOk()
            ->assertSee('ds-page-header', false)
            ->assertSee('ds-split', false)
            ->assertSee('Add employee')
            ->assertDontSee('employee-form-page', false)
            ->assertDontSee('#4f46e5', false)
            ->assertSee('Personal')
            ->assertSee('Job')
            ->assertSee('Contact &amp; ID', false)
            ->assertSee('Qualifications')
            ->assertSee('Photo')
            ->assertSee('Payment Method')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="employee_type"', false)
            ->assertSee('name="designation_id"', false)
            ->assertSee('name="academic_session_ids[]"', false)
            ->assertSee('name="payment_method"', false)
            ->assertSee('Payment Method <b>*</b>', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Select gender')
            ->assertSee('B.Ed. - Bachelor of Education')
            ->assertSee('name="qualifications[0][qualification_id]"', false)
            ->assertSee('name="qualifications[0][institution_name]"', false)
            ->assertSee("template.querySelectorAll('.select2-container').forEach(element => element.remove())", false)
            ->assertSee("document.createElement('input')", false)
            ->assertSee("employee-file-dropzone__filename", false)
            ->assertSee("preview.innerHTML = ''", false)
            ->assertSee('name="national_id"', false)
            ->assertSee('name="passport_number"', false)
            ->assertSee('name="emergency_contact_name"', false)
            ->assertSee('name="emergency_contact_phone"', false)
            ->assertSee('id="employeeImageDropzone"', false)
            ->assertSee('id="employeePhotoCrop"', false)
            ->assertSee('data-crop-canvas', false)
            ->assertSee('you crop it to 300 × 450 px next')
            ->assertSee('accept=".pdf,.jpg,.jpeg,.png,.webp"', false)
            ->assertSee('Maximum 2 MB. PDF, JPEG, PNG, or WebP only.', false)
            ->assertSee('employee-file-dropzone', false)
            ->assertSee('qualification-document-dropzone', false)
            ->assertSee('data-file-preview', false)
            ->assertSee('Remove selected file', false)
            ->assertSee('remove-qualification-row', false)
            ->assertSee('Swal.fire', false)
            ->assertSee('Save employee')
            ->assertSee('Cancel');

        $this->assertStringNotContainsString('employee-payment-heading', $this->get(route('hr.employees.create'))->getContent());
    }

    public function test_date_of_birth_is_inside_personal_information_section(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $html = $this->actingAs($user)->get(route('hr.employees.create'))->getContent();

        $personalStart = strpos($html, 'id="employee-personal-heading"');
        $employmentStart = strpos($html, 'id="employee-employment-heading"');
        $dateOfBirth = strpos($html, 'id="employeeDob"');

        $this->assertNotFalse($personalStart);
        $this->assertNotFalse($employmentStart);
        $this->assertNotFalse($dateOfBirth);
        $this->assertGreaterThan($personalStart, $dateOfBirth);
        $this->assertLessThan($employmentStart, $dateOfBirth);
    }

    public function test_address_is_last_and_hr_notes_are_not_in_the_form(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);
        $html = $this->actingAs($user)->get(route('hr.employees.create'))->getContent();

        $this->assertStringNotContainsString('name="notes"', $html);
        $this->assertGreaterThan(strpos($html, 'name="emergency_contact_relation"'), strpos($html, 'name="address"'));
    }
}
