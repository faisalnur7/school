<?php

namespace Tests\Feature\Banbeis;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The feature is called "Annual Survey" / "বার্ষিক জরিপ" everywhere a user can see it, URLs included. */
class AnnualSurveyNamingTest extends TestCase
{
    use RefreshDatabase, BuildsBanbeisSchool;

    public function test_no_page_names_banbeis_in_text_or_links(): void
    {
        $session = $this->makeSession('2026');
        $noSurvey = $this->makeSession('2027', withSurvey: false);
        $class = $this->makeClass('Ten', 1);
        $this->enrolStudent($session, $class);
        $admin = User::factory()->create(['is_super_admin' => true]);

        $urls = [
            route('students.hub'),
            route('annual-survey.surveys.index'),
            route('annual-survey.reports.index', ['academic_session_id' => $session->id]),
            route('annual-survey.reports.index', ['academic_session_id' => $noSurvey->id]),
            route('annual-survey.reports.print', ['academic_session_id' => $session->id]),
            route('annual-survey.reports.cell', ['number' => 1, 'academic_session_id' => $session->id, 'row' => 'class:' . $class->id, 'group' => 'students', 'gender' => 'boy']),
            route('annual-survey.public-exams.index', ['academic_session_id' => $session->id, 'exam' => 'SSC', 'school_class_id' => $class->id]),
        ];
        foreach (range(1, 11) as $number) {
            $urls[] = route('annual-survey.reports.show', ['number' => $number, 'academic_session_id' => $session->id]);
        }

        foreach (['en', 'bn'] as $locale) {
            foreach ($urls as $url) {
                $html = $this->actingAs($admin)->withSession(['locale' => $locale])->get($url)->assertOk()->getContent();
                $this->assertDoesNotMatchRegularExpression('/banbeis|ব্যানবেইস/iu', $html, "{$locale} {$url}");
            }
        }

        $this->assertStringStartsWith(url('/annual-survey/'), route('annual-survey.reports.index'));
        $this->actingAs($admin)->withSession(['locale' => 'en'])->get(route('annual-survey.reports.index'))->assertSee('Annual Survey Reports');
    }

    public function test_permission_names_on_the_roles_page_say_annual_survey(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $names = \App\Models\Permission::whereIn('name', ['view_annual_survey_reports', 'manage_annual_survey_settings', 'manage_public_exam_results'])->pluck('display_name');

        $this->assertCount(3, $names);
        $html = $this->actingAs(\App\Models\User::factory()->create(['is_super_admin' => true]))->get(route('roles.create'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/banbeis/i', $html, 'Roles page');
        $this->assertEmpty($names->filter(fn ($name) => stripos($name, 'banbeis') !== false)->all());
        $this->assertContains('View Annual Survey Reports', $names->all());
    }
}
