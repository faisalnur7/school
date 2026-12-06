<?php

namespace Tests\Feature\Banbeis;

use App\Models\AcademicSession;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Banbeis\Reports\ReportRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisReportPagesTest extends TestCase
{
    use RefreshDatabase, BuildsBanbeisSchool;

    private AcademicSession $session;
    private SchoolClass $six;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->session = $this->makeSession('2026');
        $this->six = $this->makeClass('Six', 1);
        $this->admin = User::factory()->create(['is_super_admin' => true]);

        $this->enrolStudent($this->session, $this->six, ['full_name_en' => 'Rahim Boy']);
        $this->enrolStudent($this->session, $this->six, ['full_name_en' => 'Karima NoReligion', 'gender' => Student::FEMALE, 'religion' => null]);
        $this->enrolStudent($this->session, $this->six, ['full_name_en' => 'Salma Islam', 'gender' => Student::FEMALE]);
        $gone = $this->enrolStudent($this->session, $this->six, ['full_name_en' => 'Gone Girl', 'gender' => Student::FEMALE, 'religion' => null]);
        $this->logStatus($gone, 'checkout', 'transferred', '2026-02-01');
    }

    public function test_index_lists_the_eleven_reports(): void
    {
        $response = $this->actingAs($this->admin)->get(route('annual-survey.reports.index'))->assertOk();
        foreach (ReportRegistry::all() as $report) {
            $response->assertSee($report->titleEn());
        }
    }

    public function test_report_shows_the_survey_dates_and_links_numbers_to_students(): void
    {
        $this->actingAs($this->admin)
            ->get(route('annual-survey.reports.show', ['number' => 4, 'academic_session_id' => $this->session->id]))
            ->assertOk()
            ->assertSee('Students by religion')
            ->assertSee('15 Sep 2026')
            ->assertSee('01 Jan 2026')
            ->assertSee('Not recorded')
            ->assertSee(e(route('annual-survey.reports.cell', ['number' => 4, 'academic_session_id' => $this->session->id, 'row' => 'class:' . $this->six->id, 'group' => 'missing', 'gender' => 'girl'])), false);
    }

    public function test_cell_lists_exactly_the_students_counted_in_it(): void
    {
        $url = fn (string $group, string $gender) => route('annual-survey.reports.cell', ['number' => 4, 'academic_session_id' => $this->session->id, 'row' => 'class:' . $this->six->id, 'group' => $group, 'gender' => $gender]);

        $this->actingAs($this->admin)->get($url('missing', 'girl'))
            ->assertOk()
            ->assertSee('Karima NoReligion')
            ->assertDontSee('Gone Girl')
            ->assertDontSee('Salma Islam')
            ->assertViewHas('items', fn ($items) => $items->pluck('name')->all() === ['Karima NoReligion']);

        $this->actingAs($this->admin)->get($url('religion:1', 'total'))
            ->assertViewHas('items', fn ($items) => $items->pluck('name')->sort()->values()->all() === ['Rahim Boy', 'Salma Islam']);

        $this->actingAs($this->admin)->get($url('no-such-group', 'girl'))
            ->assertOk()
            ->assertViewHas('items', fn ($items) => $items->isEmpty());
    }

    public function test_row_column_and_grand_totals_link_to_their_students(): void
    {
        $six = 'class:' . $this->six->id;
        $url = fn (string $row, string $group, string $gender = 'total') => route('annual-survey.reports.cell', ['number' => 4, 'academic_session_id' => $this->session->id, 'row' => $row, 'group' => $group, 'gender' => $gender]);

        $this->actingAs($this->admin)->get(route('annual-survey.reports.show', ['number' => 4, 'academic_session_id' => $this->session->id]))
            ->assertSee(e($url($six, '*', 'girl')), false)
            ->assertSee(e($url('*', 'missing')), false)
            ->assertSee(e($url('*', '*')), false);

        $names = fn ($items) => $items->pluck('name')->sort()->values()->all();
        $this->actingAs($this->admin)->get($url($six, '*', 'girl'))
            ->assertViewHas('items', fn ($items) => $names($items) === ['Karima NoReligion', 'Salma Islam']);
        $this->actingAs($this->admin)->get($url('*', 'religion:1'))
            ->assertViewHas('items', fn ($items) => $names($items) === ['Rahim Boy', 'Salma Islam']);
        $this->actingAs($this->admin)->get($url('*', '*'))
            ->assertViewHas('items', fn ($items) => $items->count() === 3);
    }

    public function test_report_3_says_it_adds_up_only_for_the_classes_shown(): void
    {
        $this->actingAs($this->admin)
            ->get(route('annual-survey.reports.show', ['number' => 3, 'academic_session_id' => $this->session->id]))
            ->assertSee('Adds up to Report 1 for the classes shown.')
            ->assertDontSee('Adds up to Report 1. Students');

        $this->actingAs($this->admin)
            ->get(route('annual-survey.reports.show', ['number' => 4, 'academic_session_id' => $this->session->id]))
            ->assertSee('Adds up to Report 1. Students');
    }

    public function test_public_exam_entry_and_report_11_are_gone(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('annual-survey.public-exams.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('public_exam_candidates'));
        $this->actingAs($this->admin)->get('/annual-survey/public-exams')->assertNotFound();
        $this->actingAs($this->admin)->get(route('annual-survey.reports.show', ['number' => 11, 'academic_session_id' => $this->session->id]))->assertNotFound();
        $this->actingAs($this->admin)->get(route('students.hub'))->assertDontSee('Public Exam Candidates');
        $this->actingAs($this->admin)->get(route('annual-survey.reports.index', ['academic_session_id' => $this->session->id]))->assertDontSee('Public exams');
    }

    public function test_the_row_label_column_stays_in_place_when_the_grid_scrolls_sideways(): void
    {
        $css = file_get_contents(resource_path('css/admin.css'));
        $this->assertMatchesRegularExpression('/\.ds-bgrid th:first-child,\s*\.ds-bgrid td:first-child\s*\{[^}]*position:\s*sticky;[^}]*left:\s*0/s', $css);

        $this->actingAs($this->admin)
            ->get(route('annual-survey.reports.show', ['number' => 6, 'academic_session_id' => $this->session->id]))
            ->assertSee('ds-bgrid', false);
    }

    public function test_report_10_shows_the_strength_table_on_screen_and_in_print_all(): void
    {
        $show = route('annual-survey.reports.show', ['number' => 10, 'academic_session_id' => $this->session->id]);
        $this->actingAs($this->admin)->get($show)
            ->assertOk()
            ->assertSee('Student Strength Report')
            ->assertSee('Seat confirmation')
            ->assertSee('Present total')
            ->assertDontSee('Stipend');

        $this->actingAs($this->admin)->withSession(['locale' => 'bn'])->get($show)
            ->assertOk()
            ->assertSee('শ্রেণিভিত্তিক শিক্ষার্থী সংখ্যা')
            ->assertSee('আসন নিশ্চিতকরণ');

        $this->actingAs($this->admin)->withSession(['locale' => 'en'])
            ->get(route('annual-survey.reports.print', ['academic_session_id' => $this->session->id]))
            ->assertSee('Report 10: Student Strength Report')
            ->assertSee('Seat confirmation');
    }

    public function test_session_without_survey_shows_a_prompt_instead_of_the_report(): void
    {
        $other = $this->makeSession('2027', withSurvey: false);

        $this->actingAs($this->admin)
            ->get(route('annual-survey.reports.show', ['number' => 1, 'academic_session_id' => $other->id]))
            ->assertOk()
            ->assertSee('Set up the annual survey for this session')
            ->assertDontSee('Grand total');
    }

    public function test_print_all_renders_every_report_with_the_school_header(): void
    {
        \App\Models\SchoolSetting::create(['id' => 1, 'name' => 'Model School', 'name_bn' => 'মডেল স্কুল', 'eiin' => '123456', 'address' => 'Dhaka']);

        $response = $this->actingAs($this->admin)
            ->get(route('annual-survey.reports.print', ['academic_session_id' => $this->session->id]))
            ->assertOk()
            ->assertSee('Model School')
            ->assertSee('123456')
            ->assertSee('No previous session');
        foreach (ReportRegistry::all() as $report) {
            $response->assertSee($report->titleEn());
        }
    }

    public function test_bangla_ui_shows_bangla_titles_and_digits(): void
    {
        $this->actingAs($this->admin)->withSession(['locale' => 'bn'])
            ->get(route('annual-survey.reports.show', ['number' => 1, 'academic_session_id' => $this->session->id]))
            ->assertOk()
            ->assertSee('শ্রেণি ও লিঙ্গভিত্তিক শিক্ষার্থী')
            ->assertSee('১৫ সেপ্টেম্বর ২০২৬')
            ->assertSee('০১ জানুয়ারি ২০২৬')
            ->assertDontSee('Sep');
    }

    public function test_staff_without_the_permission_get_403(): void
    {
        $role = Role::create(['name' => 'Clerk']);
        $role->permissions()->attach(Permission::create(['name' => 'view_students', 'display_name' => 'View Students']));
        $clerk = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($clerk)->get(route('annual-survey.reports.index'))->assertForbidden();
        $this->actingAs($clerk)->get(route('annual-survey.reports.show', ['number' => 1]))->assertForbidden();
        $this->actingAs($clerk)->get(route('annual-survey.reports.cell', ['number' => 1, 'row' => 'x', 'group' => 'students', 'gender' => 'boy']))->assertForbidden();
        $this->actingAs($clerk)->get(route('annual-survey.reports.print'))->assertForbidden();
    }
}
