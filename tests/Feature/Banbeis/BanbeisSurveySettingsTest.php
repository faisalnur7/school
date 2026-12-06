<?php

namespace Tests\Feature\Banbeis;

use App\Models\AcademicSession;
use App\Models\BanbeisSurvey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisSurveySettingsTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
    }

    public function test_creating_a_survey_without_dates_uses_15_september_and_1_january(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)
            ->post(route('annual-survey.surveys.store'), ['academic_session_id' => $this->session->id])
            ->assertRedirect();

        $survey = BanbeisSurvey::forSession($this->session);
        $this->assertSame('2026-09-15', $survey->reference_date->toDateString());
        $this->assertSame('2026-01-01', $survey->age_reference_date->toDateString());
    }

    public function test_dates_can_be_changed_and_one_survey_per_session(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $survey = BanbeisSurvey::create(['academic_session_id' => $this->session->id] + BanbeisSurvey::defaultsFor($this->session));

        $this->actingAs($admin)->put(route('annual-survey.surveys.update', $survey), [
            'reference_date' => '2026-09-30', 'age_reference_date' => '2026-01-01', 'notes' => 'Moved',
        ])->assertRedirect();
        $this->assertSame('2026-09-30', $survey->fresh()->reference_date->toDateString());

        $this->actingAs($admin)
            ->post(route('annual-survey.surveys.store'), ['academic_session_id' => $this->session->id])
            ->assertSessionHasErrors('academic_session_id');
        $this->assertSame(1, BanbeisSurvey::count());

        $this->actingAs($admin)->get(route('annual-survey.surveys.index'))->assertOk()->assertSee('Annual Survey Settings')->assertSee('30 Sep 2026');
    }

    public function test_setting_up_from_a_report_returns_there_but_never_to_another_site(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $back = route('annual-survey.reports.show', ['number' => 1, 'academic_session_id' => $this->session->id]);

        $this->actingAs($admin)
            ->post(route('annual-survey.surveys.store'), ['academic_session_id' => $this->session->id, 'return_to' => $back])
            ->assertRedirect($back);

        $other = AcademicSession::create(['name_bn' => '2027', 'name_en' => '2027', 'status' => 1]);
        $this->actingAs($admin)
            ->post(route('annual-survey.surveys.store'), ['academic_session_id' => $other->id, 'return_to' => rtrim(url('/'), '/') . '.evil.example/phish'])
            ->assertRedirect(route('annual-survey.surveys.index'));
    }

    public function test_staff_without_the_permission_get_403(): void
    {
        $role = Role::create(['name' => 'Viewer']);
        $role->permissions()->attach(Permission::firstOrCreate(['name' => 'view_annual_survey_reports'], ['display_name' => 'View Annual Survey Reports']));
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get(route('annual-survey.surveys.index'))->assertForbidden();
    }
}
