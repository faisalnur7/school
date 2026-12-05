<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Rules\MaxImageSize;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentFormTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = $this->grantPermissions(User::factory()->create(), 'view_students', 'create_students', 'edit_students');
    }

    private function payload(array $overrides = []): array
    {
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Class 1', 'name_bn' => 'Class 1', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);

        return array_merge([
            'full_name_en' => 'Test Student',
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'disable' => 0,
        ], $overrides);
    }

    private function studentWithScan(): Student
    {
        $student = Student::create(['full_name_en' => 'Saved Student']);
        $path = UploadedFile::fake()->create('old.pdf', 10, 'application/pdf')->store('student-documents/' . $student->id, 'local');
        $student->update(['father_nid_file' => $path]);

        return $student;
    }

    public function test_admission_form_posts_to_the_admission_route_and_has_every_upload(): void
    {
        $response = $this->actingAs($this->user)->get(route('students.admission'))->assertOk();

        $response->assertSee('action="' . route('students.admission.store') . '"', false);
        $response->assertSee('value="another"', false);
        // Photos are cropped to 300 × 450 before they are sent.
        $response->assertSee('id="studentPhotoCrop"', false);
        $response->assertSee('data-crop-canvas', false);
        // Typed fields that come after the dropdowns must not turn into dropdowns themselves.
        foreach (['present_address', 'permanent_address', 'guardian_address'] as $name) {
            $response->assertSee('<textarea id="' . $name . '"', false);
        }
        foreach (['previous_school', 'previous_class_appeared', 'tc_number', 'annual_income'] as $name) {
            $response->assertSee('<input id="' . $name . '" type="text"', false);
        }
        foreach (array_keys(Student::DOCUMENTS) as $column) {
            $response->assertSee('name="' . $column . '"', false);
        }
    }

    public function test_edit_form_keeps_saved_values(): void
    {
        $student = $this->studentWithScan();
        $student->update(['guardian_type' => 3, 'guardian_address' => '12 Lake Road']);

        $response = $this->actingAs($this->user)->get(route('students.edit', $student->id))->assertOk();

        $response->assertSee('action="' . route('students.update', $student->id) . '"', false);
        $response->assertSee('12 Lake Road');
        $response->assertSee(route('students.document', [$student->id, 'father_nid_file']), false);
        $response->assertSee('name="remove_father_nid_file"', false);
        $response->assertDontSee('name="remove_mother_nid_file"', false);
        $response->assertDontSee('value="another"', false);
        // No saved date of birth must stay empty, not turn into today.
        $response->assertSee('name="date_of_birth" value=""', false);
    }

    public function test_view_link_is_hidden_from_staff_who_cannot_open_documents(): void
    {
        $student = $this->studentWithScan();
        $editor = $this->grantPermissions(User::factory()->create(), 'edit_students');

        $this->actingAs($editor)->get(route('students.edit', $student->id))
            ->assertOk()
            ->assertDontSee(route('students.document', [$student->id, 'father_nid_file']), false);
        $this->actingAs($editor)->get(route('students.document', [$student->id, 'father_nid_file']))->assertForbidden();
    }

    public function test_saving_stores_the_scan_privately_and_returns_to_the_form_for_another(): void
    {
        $this->actingAs($this->user)->post(route('students.admission.store'), $this->payload([
            'father_nid_file' => UploadedFile::fake()->image('nid.jpg'),
            'save_action' => 'another',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('students.admission'));

        $student = Student::firstOrFail();
        Storage::disk('local')->assertExists($student->father_nid_file);
        $this->actingAs($this->user)->get(route('students.document', [$student->id, 'father_nid_file']))->assertOk();
        $this->actingAs($this->user)->get(route('students.document', [$student->id, 'full_name_en']))->assertNotFound();
    }

    public function test_photos_of_documents_have_the_image_limit_but_pdfs_can_be_larger(): void
    {
        $this->actingAs($this->user)->post(route('students.admission.store'), $this->payload([
            'father_nid_file' => UploadedFile::fake()->image('nid.jpg')->size(MaxImageSize::KB + 1),
        ]))->assertSessionHasErrors('father_nid_file');

        $this->actingAs($this->user)->post(route('students.admission.store'), $this->payload([
            'father_nid_file' => UploadedFile::fake()->image('nid.jpg')->size(MaxImageSize::KB),
            'birth_certificate_file' => UploadedFile::fake()->create('birth.pdf', 1800, 'application/pdf'),
        ]))->assertSessionHasNoErrors();
    }

    public function test_updating_replaces_and_removes_scans(): void
    {
        $student = $this->studentWithScan();
        $old = $student->father_nid_file;
        $payload = $this->payload();

        $this->actingAs($this->user)->post(route('students.update', $student->id), $payload + [
            'father_nid_file' => UploadedFile::fake()->image('new.png'),
            'remove_father_nid_file' => 0,
        ])->assertSessionHasNoErrors();
        $new = $student->refresh()->father_nid_file;
        $this->assertNotSame($old, $new);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);

        $this->actingAs($this->user)->post(route('students.update', $student->id), $payload + ['remove_father_nid_file' => 1])
            ->assertSessionHasNoErrors();
        $this->assertNull($student->refresh()->father_nid_file);
        Storage::disk('local')->assertMissing($new);
    }

    public function test_wrong_document_type_is_shown_beside_its_row(): void
    {
        $this->actingAs($this->user)->from(route('students.admission'))->followingRedirects()
            ->post(route('students.admission.store'), $this->payload([
                'mother_nid_file' => UploadedFile::fake()->create('nid.docx', 10, 'application/msword'),
            ]))
            ->assertOk()
            ->assertSee('data-error-field="mother_nid_file"', false)
            ->assertSee('value="Test Student"', false);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_create_page_opens(): void
    {
        $this->actingAs($this->user)->get(route('students.create'))
            ->assertOk()
            ->assertSee('action="' . route('students.store') . '"', false);
    }

    public function test_uploads_come_first_on_narrow_screens_and_save_stays_in_reach(): void
    {
        $response = $this->actingAs($this->user)->get(route('students.create'))->assertOk();

        // The side column (photo, documents) moves above the fields when the columns stack.
        $response->assertSee('class="ds-split ds-split--side-first"', false);
        // One sticky bar holds both save buttons.
        $response->assertSeeInOrder(['class="ds-form-bar"', 'value="another"', __('Save student'), '</form>'], false);
        // "Same as present address" sits in the permanent address heading, before its fields.
        $response->assertSeeInOrder(['id="permanentHeading"', 'id="same_address"', 'id="permanent_address_section"'], false);
    }
}
