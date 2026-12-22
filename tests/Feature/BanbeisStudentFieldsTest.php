<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\DisabilityType;
use App\Models\EthnicGroup;
use App\Models\IncomeRange;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use App\Models\Student;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisStudentFieldsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $placement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Class 1', 'name_bn' => 'Class 1', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $this->placement = ['academic_session_id' => $session->id, 'school_class_id' => $class->id, 'section_id' => $section->id];
    }

    private function payload(array $overrides = []): array
    {
        return array_merge($this->placement, [
            'full_name_en' => 'Mong Marma',
            'gender' => Student::MALE,
            'religion' => Student::BUDDHIST,
            'father_name' => 'Test Father',
            'mother_name' => 'Test Mother',
            'disable' => 0,
        ], $overrides);
    }

    private function enrolled(array $attributes = []): Student
    {
        $student = Student::create(array_merge(['full_name_en' => 'Old Student', 'student_cid' => 'STD-9', 'gender' => 1, 'religion' => 1, 'status' => 1], $attributes));
        StudentAcademicInformation::create(['student_id' => $student->id, 'roll' => '1'] + $this->placement);

        return $student;
    }

    private function group(string $name): int
    {
        return EthnicGroup::where('name', $name)->value('id');
    }

    public function test_student_has_new_relations_and_defaults(): void
    {
        $student = Student::create(['full_name_en' => 'Mong Marma', 'student_cid' => 'STD-1', 'status' => 1])->fresh();

        $this->assertSame('Bangladeshi', $student->nationality);
        $this->assertFalse($student->is_ethnic_minority);

        $student->disabilityTypes()->attach(DisabilityType::where('name', 'Visual')->value('id'));
        $this->assertSame(1, $student->disabilityTypes()->count());
        $this->assertNull($student->ethnicGroup);
        $this->assertNull($student->monthlyIncomeRange);
    }

    public function test_ethnic_group_required_when_minority(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_ethnic_minority' => 1]))
            ->assertSessionHasErrors('ethnic_group_id');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_ethnic_minority' => 1, 'ethnic_group_id' => $this->group('Marma')]))
            ->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertTrue($student->is_ethnic_minority);
        $this->assertSame('Marma', $student->ethnicGroup->name);
    }

    public function test_ethnic_group_is_cleared_when_not_minority(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_ethnic_minority' => 0, 'ethnic_group_id' => $this->group('Marma')]))
            ->assertSessionHasNoErrors();

        $this->assertNull(Student::firstOrFail()->ethnic_group_id);
    }

    public function test_disability_type_required_when_disabled_and_cleared_when_not(): void
    {
        $visual = DisabilityType::where('name', 'Visual')->value('id');
        $hearing = DisabilityType::where('name', 'Hearing')->value('id');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['disable' => 1]))
            ->assertSessionHasErrors('disability_type_ids');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['disable' => 1, 'disability_type_ids' => [$visual, $hearing]]))
            ->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertSame(2, $student->disabilityTypes()->count());

        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['disable' => 0, 'disability_type_ids' => [$visual], 'student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $student->disabilityTypes()->count());
    }

    public function test_new_personal_address_and_income_fields_are_saved(): void
    {
        $range = IncomeRange::where('name', '10,000–20,000')->value('id');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload([
            'admission_date' => '2026-01-05',
            'monthly_income_range_id' => $range,
            'present_union_ward' => 'Ward 4',
            'present_village' => 'Kaptai',
            'permanent_union_ward' => 'Ward 2',
            'permanent_village' => 'Rajasthali',
        ]))->assertSessionHasNoErrors();

        $student = Student::firstOrFail();
        $this->assertSame('2026-01-05', $student->admission_date->toDateString());
        $this->assertSame('Bangladeshi', $student->nationality);
        $this->assertSame($range, $student->monthly_income_range_id);
        $this->assertSame('Kaptai', $student->present_village);
        $this->assertSame('Ward 2', $student->permanent_union_ward);
    }

    public function test_nationality_is_not_on_the_form_and_saves_as_bangladeshi(): void
    {
        $this->actingAs($this->admin)->get(route('students.create'))->assertOk()->assertDontSee('name="nationality"', false);

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['nationality' => 'Indian']))
            ->assertSessionHasNoErrors();
        $student = Student::firstOrFail();
        $this->assertSame('Bangladeshi', $student->nationality, 'The form cannot send another nationality');

        $this->actingAs($this->admin)->get(route('students.edit', $student->id))->assertOk()->assertDontSee('name="nationality"', false);

        // An empty value is filled in on edit; a value saved before keeps its place.
        $student->forceFill(['nationality' => ''])->save();
        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors();
        $this->assertSame('Bangladeshi', $student->fresh()->nationality);

        $student->forceFill(['nationality' => 'Myanmar'])->save();
        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['student_cid' => $student->student_cid, 'nationality' => 'Indian']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Myanmar', $student->fresh()->nationality);
    }

    public function test_admission_number_is_not_on_the_form_or_saved_from_it(): void
    {
        $this->actingAs($this->admin)->get(route('students.create'))->assertOk()
            ->assertDontSee('name="admission_no"', false)
            ->assertDontSee('Admission record');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['admission_no' => 'ADM-1']))
            ->assertSessionHasNoErrors();
        $this->assertNull(Student::firstOrFail()->admission_no);
    }

    public function test_admission_date_comes_before_the_session_and_starts_as_today(): void
    {
        $html = $this->actingAs($this->admin)->get(route('students.create'))->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'name="academic_session_id"'), strpos($html, 'name="admission_date"'));
        $this->assertStringContainsString('ds-form-grid--one-row', $html, 'Class placement sits on one row on desktop');
        $this->assertStringContainsString('name="admission_date" value="' . now()->toDateString() . '"', $html);

        // Editing shows the saved date, and a student without one is not given today's date.
        $dated = $this->enrolled(['admission_date' => '2026-01-05']);
        $this->actingAs($this->admin)->get(route('students.edit', $dated->id))->assertOk()
            ->assertSee('name="admission_date" value="2026-01-05"', false);
        $undated = $this->enrolled(['student_cid' => 'STD-10']);
        $this->actingAs($this->admin)->get(route('students.edit', $undated->id))->assertOk()
            ->assertSee('name="admission_date" value=""', false);
    }

    public function test_inactive_ethnic_group_kept_on_edit(): void
    {
        $tripura = $this->group('Tripura');
        $student = $this->enrolled(['is_ethnic_minority' => true, 'ethnic_group_id' => $tripura]);
        EthnicGroup::whereKey($tripura)->update(['status' => 'inactive']);

        $this->actingAs($this->admin)->get(route('students.edit', $student->id))
            ->assertOk()
            ->assertSee('<option value="' . $tripura . '" selected', false);

        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['is_ethnic_minority' => 1, 'ethnic_group_id' => $tripura, 'student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors();
        $this->assertSame($tripura, $student->fresh()->ethnic_group_id);
    }

    public function test_old_student_without_new_fields_still_saves(): void
    {
        $student = $this->enrolled(['annual_income' => '2 lakh']);

        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['full_name_en' => 'Old Student', 'student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('students.index'));
        $this->assertSame('2 lakh', $student->fresh()->annual_income);
    }

    public function test_show_and_pdf_render_new_fields(): void
    {
        $student = $this->enrolled([
            'is_ethnic_minority' => true,
            'ethnic_group_id' => $this->group('Garo'),
            'present_village' => 'Haluaghat',
            'admission_no' => 'ADM-77',
            'disable' => true,
            'annual_income' => '2 lakh',
        ]);
        $student->disabilityTypes()->attach(DisabilityType::where('name', 'Speech')->value('id'));

        $this->actingAs($this->admin)->get(route('students.show', $student->id))
            ->assertOk()->assertSee('Garo')->assertSee('Haluaghat')->assertSee('ADM-77')->assertSee('Speech');
        $this->actingAs($this->admin)->get(route('students.edit', $student->id))
            ->assertOk()->assertSee('2 lakh', false)->assertDontSee('name="annual_income"', false);
        $this->actingAs($this->admin)->get(route('students.pdf', $student->id))->assertOk();
    }

    public function test_admission_date_in_day_month_year_is_read_correctly(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['admission_date' => '05/01/2026']))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-01-05', Student::firstOrFail()->admission_date->toDateString());
    }

    public function test_yes_only_fields_take_a_grid_cell(): void
    {
        // .ds-form-grid takes any child that is not a .ds-field out of the flow, so the show/hide wrappers must be fields.
        $this->actingAs($this->admin)->get(route('students.create'))->assertOk()
            ->assertSee('id="ethnicGroupField" class="ds-field"', false);
    }

    public function test_hidden_yes_only_dropdowns_are_disabled_so_the_browser_lets_the_form_submit(): void
    {
        // A required select that is hidden but enabled stops the browser from submitting the form at all.
        $html = $this->actingAs($this->admin)->get(route('students.create'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<select id="ethnic_group_id"[^>]*\sdisabled/', $html);
    }

    public function test_shown_yes_only_dropdowns_are_enabled(): void
    {
        $old = ['is_ethnic_minority' => '1'];
        $html = $this->actingAs($this->admin)->withSession(['_old_input' => $old])->get(route('students.create'))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<select id="ethnic_group_id"[^>]*\sdisabled/', $html);
    }
}
