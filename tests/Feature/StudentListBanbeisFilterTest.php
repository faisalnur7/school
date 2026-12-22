<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\DisabilityType;
use App\Models\EthnicGroup;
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

class StudentListBanbeisFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
        $this->admin = User::factory()->create(['is_super_admin' => true]);

        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Six', 'name_bn' => 'Six', 'status' => 1]);
        $morningBangla = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A', 'shift_id' => Shift::where('name', 'Morning')->value('id'), 'version_id' => Version::where('name', 'Bangla')->value('id')]);
        $dayEnglish = Section::create(['school_class_id' => $class->id, 'name_en' => 'B', 'name_bn' => 'B', 'shift_id' => Shift::where('name', 'Day')->value('id'), 'version_id' => Version::where('name', 'English')->value('id')]);

        // "Matchy Moni" has every BANBEIS flag; "Plain Rafi" has none.
        $matchy = Student::create(['full_name_en' => 'Matchy Moni', 'student_cid' => 'STD-1', 'gender' => 2, 'religion' => Student::OTHERS, 'status' => 1, 'is_ethnic_minority' => true, 'ethnic_group_id' => EthnicGroup::where('name', 'Chakma')->value('id'), 'disable' => true]);
        $matchy->disabilityTypes()->attach(DisabilityType::where('name', 'Visual')->value('id'));
        $plain = Student::create(['full_name_en' => 'Plain Rafi', 'student_cid' => 'STD-2', 'gender' => 1, 'religion' => Student::ISLAM, 'status' => 1]);

        StudentAcademicInformation::create(['student_id' => $matchy->id, 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'section_id' => $morningBangla->id, 'roll' => '1', 'is_repeater' => true]);
        StudentAcademicInformation::create(['student_id' => $plain->id, 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'section_id' => $dayEnglish->id, 'roll' => '2']);
    }

    private function assertFilterMatchesOnlyMatchy(array $query): void
    {
        $this->actingAs($this->admin)->get(route('students.index', $query))
            ->assertOk()->assertSee('Matchy Moni')->assertDontSee('Plain Rafi');
    }

    public function test_religion_others_filter(): void
    {
        $this->assertFilterMatchesOnlyMatchy(['religion' => Student::OTHERS]);
    }

    public function test_shift_and_version_filters(): void
    {
        $this->assertFilterMatchesOnlyMatchy(['shift_id' => Shift::where('name', 'Morning')->value('id')]);
        $this->assertFilterMatchesOnlyMatchy(['version_id' => Version::where('name', 'Bangla')->value('id')]);
    }

    public function test_ethnic_minority_and_disability_filters(): void
    {
        $this->assertFilterMatchesOnlyMatchy(['is_ethnic_minority' => 1]);
        $this->assertFilterMatchesOnlyMatchy(['disable' => 1]);
        $this->actingAs($this->admin)->get(route('students.index', ['is_ethnic_minority' => 0]))
            ->assertOk()->assertSee('Plain Rafi')->assertDontSee('Matchy Moni');
    }

    public function test_repeater_filter(): void
    {
        $this->assertFilterMatchesOnlyMatchy(['is_repeater' => 1]);
        $this->actingAs($this->admin)->get(route('students.index', ['is_repeater' => 0]))
            ->assertOk()->assertSee('Plain Rafi')->assertDontSee('Matchy Moni');
    }

    public function test_filter_panel_keeps_religion_but_not_the_shift_version_or_banbeis_boxes(): void
    {
        // The list still answers those filters when they are in the URL (tests above); the page just no longer shows boxes for them.
        $this->actingAs($this->admin)->get(route('students.index'))->assertOk()
            ->assertSee('name="religion"', false)->assertSee('Others')
            ->assertDontSee('name="shift_id"', false)->assertDontSee('name="version_id"', false)
            ->assertDontSee('name="is_ethnic_minority"', false)->assertDontSee('name="disable"', false)
            ->assertDontSee('name="is_repeater"', false)->assertDontSee('name="is_stipend_holder"', false);
    }
}
