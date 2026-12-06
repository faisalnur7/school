<?php

namespace Tests\Feature\Banbeis;

use App\Models\StudentAcademicInformation;
use App\Services\Banbeis\CensusPopulation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CensusPopulationTest extends TestCase
{
    use RefreshDatabase, BuildsBanbeisSchool;

    public function test_counts_enrolments_as_they_stood_on_the_reference_date(): void
    {
        $session = $this->makeSession('2026'); // reference date 15 Sep 2026
        $other = $this->makeSession('2027');
        $six = $this->makeClass('Six', 1);

        $active = $this->enrolStudent($session, $six);
        $leftBefore = $this->enrolStudent($session, $six);
        $this->logStatus($leftBefore, 'checkout', 'dropout', '2026-06-01');
        $restored = $this->enrolStudent($session, $six);
        $this->logStatus($restored, 'checkout', 'dropout', '2026-05-01');
        $this->logStatus($restored, 'restore', 'dropout', '2026-07-01');
        $leftAfter = $this->enrolStudent($session, $six);
        $this->logStatus($leftAfter, 'checkout', 'transferred', '2026-10-01');
        $enteredLate = $this->enrolStudent($session, $six);
        StudentAcademicInformation::whereKey($enteredLate->id)->update(['created_at' => '2026-11-20 10:00:00']);
        $admittedAfter = $this->enrolStudent($session, $six, ['admission_date' => '2026-10-01']);
        $admittedOnDay = $this->enrolStudent($session, $six, ['admission_date' => '2026-09-15']);
        $this->enrolStudent($other, $six); // another session

        $ids = app(CensusPopulation::class)->for($session)->pluck('id')->sort()->values()->all();

        $this->assertSame(
            collect([$active, $restored, $leftAfter, $enteredLate, $admittedOnDay])->pluck('id')->sort()->values()->all(),
            $ids
        );
        $this->assertNotContains($leftBefore->id, $ids);
        $this->assertNotContains($admittedAfter->id, $ids);
    }

    public function test_loads_relations_and_is_empty_without_survey_settings(): void
    {
        $session = $this->makeSession('2026');
        $noSurvey = $this->makeSession('2027', withSurvey: false);
        $six = $this->makeClass('Six', 1);
        $this->enrolStudent($session, $six);
        $this->enrolStudent($noSurvey, $six);

        $population = app(CensusPopulation::class)->for($session);
        $this->assertTrue($population->first()->relationLoaded('student'));
        $this->assertTrue($population->first()->student->relationLoaded('disabilityTypes'));
        $this->assertTrue($population->first()->relationLoaded('section'));

        $this->assertCount(0, app(CensusPopulation::class)->for($noSurvey));
    }
}
