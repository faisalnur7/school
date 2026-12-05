<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\PoliceStation;
use App\Models\PostOffice;
use App\Models\Student;
use App\Models\User;
use App\Support\AddressOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Address dropdowns start with only the options a selected parent needs,
 * instead of every district, police station and post office.
 */
class StudentAddressOptionsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    /** @var array<string, \Illuminate\Database\Eloquent\Model> */
    private array $places = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->grantPermissions(User::factory()->create(), 'view_students', 'create_students', 'edit_students');

        // Two branches: Northvale → Savar → Savar PS → Savar PO / Ashulia PO, and Southmere → Jessore → Kotwali → Jessore PO.
        foreach (['dhaka' => 'Northvale', 'khulna' => 'Southmere'] as $key => $name) {
            $this->places[$key] = Division::create(['name' => $name, 'bn_name' => $name . ' বিভাগ']);
        }
        $this->places['savar'] = District::create(['name' => 'Savar District', 'bn_name' => 'সাভার', 'division_id' => $this->places['dhaka']->id]);
        $this->places['jessore'] = District::create(['name' => 'Jessore District', 'bn_name' => 'যশোর', 'division_id' => $this->places['khulna']->id]);
        $this->places['savar_ps'] = PoliceStation::create(['name' => 'Savar PS', 'bn_name' => 'সাভার থানা', 'district_id' => $this->places['savar']->id]);
        $this->places['kotwali'] = PoliceStation::create(['name' => 'Kotwali PS', 'bn_name' => 'কোতোয়ালি', 'district_id' => $this->places['jessore']->id]);
        $this->places['savar_po'] = PostOffice::create(['name' => 'Savar PO', 'bn_name' => 'সাভার ডাকঘর', 'police_station_id' => $this->places['savar_ps']->id]);
        $this->places['ashulia_po'] = PostOffice::create(['name' => 'Ashulia PO', 'bn_name' => 'আশুলিয়া', 'police_station_id' => $this->places['savar_ps']->id]);
        $this->places['jessore_po'] = PostOffice::create(['name' => 'Jessore PO', 'bn_name' => 'যশোর ডাকঘর', 'police_station_id' => $this->places['kotwali']->id]);
    }

    private function id(string $key): int
    {
        return $this->places[$key]->id;
    }

    public function test_new_student_forms_list_divisions_but_no_districts_police_stations_or_post_offices(): void
    {
        foreach (['students.create', 'students.admission'] as $route) {
            $this->actingAs($this->user)->get(route($route))->assertOk()
                ->assertSee('Northvale - Northvale বিভাগ')
                ->assertSee('Southmere - Southmere বিভাগ')
                ->assertDontSee('Savar District')
                ->assertDontSee('Kotwali PS')
                ->assertDontSee('Savar PO')
                ->assertDontSee('Jessore PO');
        }
    }

    public function test_edit_form_lists_the_saved_branch_for_each_address_and_selects_it(): void
    {
        $student = Student::create([
            'full_name_en' => 'Rahim',
            'present_division_id' => $this->id('dhaka'), 'present_district_id' => $this->id('savar'),
            'present_police_station_id' => $this->id('savar_ps'), 'present_post_office_id' => $this->id('ashulia_po'),
            'permanent_division_id' => $this->id('khulna'), 'permanent_district_id' => $this->id('jessore'),
            'permanent_police_station_id' => $this->id('kotwali'), 'permanent_post_office_id' => $this->id('jessore_po'),
        ]);

        $page = $this->actingAs($this->user)->get(route('students.edit', $student->id))->assertOk();

        $present = $this->section($page->getContent(), 'present_address_section');
        $permanent = $this->section($page->getContent(), 'permanent_address_section');

        // Present: Savar's branch, with both of Savar PS's post offices; nothing from Southmere.
        $this->assertStringContainsString('Savar District', $present);
        $this->assertStringContainsString('Savar PO', $present);
        $this->assertMatchesRegularExpression('#value="' . $this->id('ashulia_po') . '" selected#', $present);
        $this->assertStringNotContainsString('Jessore', $present);

        // Permanent: Southmere's branch only.
        $this->assertMatchesRegularExpression('#value="' . $this->id('jessore_po') . '" selected#', $permanent);
        $this->assertStringNotContainsString('Savar', $permanent);
    }

    public function test_a_saved_choice_outside_its_parent_stays_selected_so_saving_keeps_it(): void
    {
        // An older record: Jessore PO under Savar PS's slot (doesn't belong to it).
        $student = Student::create([
            'full_name_en' => 'Karim',
            'present_division_id' => $this->id('dhaka'), 'present_district_id' => $this->id('savar'),
            'present_police_station_id' => $this->id('savar_ps'), 'present_post_office_id' => $this->id('jessore_po'),
        ]);

        $present = $this->section(
            $this->actingAs($this->user)->get(route('students.edit', $student->id))->getContent(),
            'present_address_section'
        );

        $this->assertMatchesRegularExpression('#value="' . $this->id('jessore_po') . '" selected#', $present);
        $this->assertStringContainsString('Savar PO', $present);
    }

    public function test_after_a_failed_save_the_submitted_branch_is_listed_and_selected(): void
    {
        $page = $this->actingAs($this->user)
            ->withSession(['_old_input' => [
                'present_division_id' => (string) $this->id('khulna'),
                'present_district_id' => (string) $this->id('jessore'),
                'present_police_station_id' => (string) $this->id('kotwali'),
                'present_post_office_id' => (string) $this->id('jessore_po'),
            ]])
            ->get(route('students.create'))
            ->assertOk();

        $present = $this->section($page->getContent(), 'present_address_section');
        $this->assertMatchesRegularExpression('#value="' . $this->id('jessore') . '" selected#', $present);
        $this->assertMatchesRegularExpression('#value="' . $this->id('jessore_po') . '" selected#', $present);
        $this->assertStringNotContainsString('Savar', $present);
    }

    public function test_options_are_loaded_with_three_queries_for_both_addresses(): void
    {
        $selections = [
            'present' => ['division_id' => $this->id('dhaka'), 'district_id' => $this->id('savar'), 'police_station_id' => $this->id('savar_ps'), 'post_office_id' => null],
            'permanent' => ['division_id' => $this->id('khulna'), 'district_id' => null, 'police_station_id' => null, 'post_office_id' => null],
        ];

        \DB::enableQueryLog();
        $options = AddressOptions::forSelections($selections);
        $this->assertCount(3, \DB::getQueryLog());

        $this->assertSame(['Savar District'], $options['present']['districts']->pluck('name')->all());
        $this->assertSame(['Savar PO', 'Ashulia PO'], $options['present']['postOffices']->pluck('name')->all());
        $this->assertSame(['Jessore District'], $options['permanent']['districts']->pluck('name')->all());
        $this->assertTrue($options['permanent']['policeStations']->isEmpty());
        $this->assertTrue($options['permanent']['postOffices']->isEmpty());
    }

    public function test_public_admission_form_lists_no_districts_until_a_division_is_chosen(): void
    {
        // The form only shows while an admission exam is open.
        $session = \App\Models\AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = \App\Models\SchoolClass::create(['name_bn' => 'One', 'name_en' => 'Class One', 'status' => 1]);
        $exam = \App\Models\AdmissionExam::create(['name' => 'Admission Test', 'academic_session_id' => $session->id, 'exam_date' => '2026-12-01', 'form_fee' => 500, 'status' => true]);
        \App\Models\AdmissionExamClassSetting::create(['admission_exam_id' => $exam->id, 'school_class_id' => $class->id, 'pass_mark' => 40]);

        $this->get(route('public.admission.form'))->assertOk()
            ->assertSee('Northvale')
            ->assertDontSee('Savar District')
            ->assertDontSee('Jessore PO');

        $this->withSession(['_old_input' => [
                'present_division_id' => (string) $this->id('dhaka'),
                'present_district_id' => (string) $this->id('savar'),
                'present_police_station_id' => (string) $this->id('savar_ps'),
            ]])
            ->get(route('public.admission.form'))->assertOk()
            ->assertSee('Savar District')
            ->assertSee('Ashulia PO')
            ->assertDontSee('Jessore District');
    }

    public function test_student_list_no_longer_loads_every_police_station_and_post_office(): void
    {
        \DB::enableQueryLog();
        $this->actingAs($this->user)->get(route('students.index'))->assertOk();
        $placeQueries = collect(\DB::getQueryLog())->filter(fn ($q) => preg_match('/from "(police_stations|post_offices|districts)"/', $q['query']));

        $this->assertCount(0, $placeQueries);
    }

    private function section(string $html, string $id): string
    {
        $start = strpos($html, 'id="' . $id . '"');
        $this->assertNotFalse($start, "missing #$id");

        return substr($html, $start, strpos($html, '</textarea>', $start) - $start);
    }
}
