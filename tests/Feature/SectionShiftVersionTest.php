<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use App\Models\Version;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionShiftVersionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolClass $class;
    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->class = SchoolClass::create(['name_en' => 'Six', 'name_bn' => 'Six', 'status' => 1]);
        $this->section = Section::create(['school_class_id' => $this->class->id, 'name_en' => 'Rose', 'name_bn' => 'গোলাপ']);
    }

    public function test_section_saves_shift_and_version(): void
    {
        $morning = Shift::where('name', 'Morning')->value('id');
        $english = Version::where('name', 'English')->value('id');

        $this->actingAs($this->admin)->get(route('sections.edit', $this->section->id))
            ->assertOk()->assertSee('name="shift_id"', false)->assertSee('name="version_id"', false);

        $this->actingAs($this->admin)->post(route('sections.update', $this->section->id), [
            'school_class_id' => $this->class->id, 'name_en' => 'Rose', 'name_bn' => 'গোলাপ',
            'shift_id' => $morning, 'version_id' => $english,
        ])->assertRedirect(route('sections.index'));

        $this->section->refresh();
        $this->assertSame($morning, $this->section->shift_id);
        $this->assertSame($english, $this->section->version_id);
        $this->actingAs($this->admin)->get(route('sections.index'))->assertOk()->assertSee('Morning')->assertSee('English');
    }

    public function test_section_create_accepts_shift_and_version_and_rejects_unknown_ids(): void
    {
        $day = Shift::where('name', 'Day')->value('id');

        $this->actingAs($this->admin)->get(route('sections.create'))->assertOk()->assertSee('name="shift_id"', false);
        $this->actingAs($this->admin)->post(route('sections.store'), ['school_class_id' => $this->class->id, 'name_en' => 'Lily', 'name_bn' => 'শাপলা', 'shift_id' => 999])
            ->assertSessionHasErrors('shift_id');
        $this->actingAs($this->admin)->post(route('sections.store'), ['school_class_id' => $this->class->id, 'name_en' => 'Lily', 'name_bn' => 'শাপলা', 'shift_id' => $day])
            ->assertSessionHasNoErrors();
        $this->assertSame($day, Section::where('name_en', 'Lily')->value('shift_id'));
    }

    public function test_profile_shows_the_section_shift_and_version_but_the_form_does_not(): void
    {
        $this->section->update(['shift_id' => Shift::where('name', 'Day')->value('id'), 'version_id' => Version::where('name', 'Bangla')->value('id')]);
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $student = Student::create(['full_name_en' => 'Nila', 'student_cid' => 'STD-5', 'gender' => 2, 'religion' => 1, 'status' => 1]);
        StudentAcademicInformation::create(['student_id' => $student->id, 'academic_session_id' => $session->id, 'school_class_id' => $this->class->id, 'section_id' => $this->section->id, 'roll' => '3']);

        $this->actingAs($this->admin)->get(route('students.show', $student->id))->assertOk()->assertSee('Day')->assertSee('Bangla');
        // The form no longer repeats shift · version under the section; the profile shows it.
        $this->actingAs($this->admin)->get(route('students.edit', $student->id))->assertOk()
            ->assertDontSee('id="sectionSelect_hint"', false)->assertDontSee('Shift · version')->assertDontSee('data-shift=', false);
    }
}
