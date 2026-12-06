<?php

namespace Tests\Feature\Banbeis;

use App\Models\AcademicSession;
use App\Models\DisabilityType;
use App\Models\DropoutReason;
use App\Models\EthnicGroup;
use App\Models\Group;
use App\Models\PublicExamCandidate;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\StipendProgramme;
use App\Models\Student;
use App\Services\Banbeis\Reports\ReportRegistry;
use App\Support\Banbeis\Age;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisReportsTest extends TestCase
{
    use RefreshDatabase, BuildsBanbeisSchool;

    private AcademicSession $s2026;
    private SchoolClass $six;
    private SchoolClass $nine;
    private Group $science;
    private Group $humanities;

    protected function setUp(): void
    {
        parent::setUp();

        $this->s2026 = $this->makeSession('2026'); // reference 15 Sep 2026, ages on 1 Jan 2026
        $this->six = $this->makeClass('Six', 1);
        $this->nine = $this->makeClass('Nine', 2);
        $this->makeClass('Ten', 3); // no students

        $this->science = Group::create(['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান', 'status' => 1]);
        $this->humanities = Group::create(['name_en' => 'Humanities', 'name_bn' => 'মানবিক', 'status' => 1]);
        Group::create(['name_en' => 'Business Studies', 'name_bn' => 'ব্যবসায় শিক্ষা', 'status' => 1]);

        $morning = Shift::create(['name' => 'Morning', 'bn_name' => 'প্রভাতি', 'sort_order' => 1, 'status' => 'active']);
        $day = Shift::create(['name' => 'Day', 'bn_name' => 'দিবা', 'sort_order' => 2, 'status' => 'active']);
        $sixA = Section::create(['school_class_id' => $this->six->id, 'name_en' => 'A', 'name_bn' => 'ক', 'shift_id' => $morning->id]);
        $sixB = Section::create(['school_class_id' => $this->six->id, 'name_en' => 'B', 'name_bn' => 'খ']); // no shift
        $nineA = Section::create(['school_class_id' => $this->nine->id, 'name_en' => 'A', 'name_bn' => 'ক', 'shift_id' => $day->id]);

        $chakma = EthnicGroup::create(['name' => 'Chakma', 'bn_name' => 'চাকমা', 'sort_order' => 1, 'status' => 'active']);
        $marma = EthnicGroup::create(['name' => 'Marma', 'bn_name' => 'মারমা', 'sort_order' => 2, 'status' => 'inactive']);
        $visual = DisabilityType::create(['name' => 'Visual', 'bn_name' => 'দৃষ্টি', 'sort_order' => 1, 'status' => 'active']);
        $hearing = DisabilityType::create(['name' => 'Hearing', 'bn_name' => 'শ্রবণ', 'sort_order' => 2, 'status' => 'active']);
        DisabilityType::create(['name' => 'Multiple', 'bn_name' => 'বহুমাত্রিক', 'sort_order' => 8, 'status' => 'active']);
        $pesp = StipendProgramme::create(['name' => 'PESP', 'bn_name' => 'পিইএসপি', 'sort_order' => 1, 'status' => 'active']);

        $girl = ['gender' => Student::FEMALE];
        // Six: three boys, three girls.
        $this->enrolStudent($this->s2026, $this->six, ['date_of_birth' => '2014-03-10'], ['section_id' => $sixA->id]);
        $this->enrolStudent($this->s2026, $this->six, $girl + ['religion' => Student::HINDU, 'date_of_birth' => '2013-01-01'], ['section_id' => $sixA->id, 'is_repeater' => true]);
        $this->enrolStudent($this->s2026, $this->six, $girl + ['religion' => null, 'date_of_birth' => null, 'is_ethnic_minority' => true, 'ethnic_group_id' => $chakma->id], ['section_id' => $sixB->id]);
        $multi = $this->enrolStudent($this->s2026, $this->six, ['religion' => Student::BUDDHIST, 'is_ethnic_minority' => true, 'disable' => true]);
        $multi->student->disabilityTypes()->attach([$visual->id, $hearing->id]);
        $oneType = $this->enrolStudent($this->s2026, $this->six, $girl + ['religion' => Student::CHRISTIAN, 'disable' => true], ['section_id' => $sixA->id, 'is_stipend_holder' => true, 'stipend_programme_id' => $pesp->id]);
        $oneType->student->disabilityTypes()->attach($visual->id);
        $this->enrolStudent($this->s2026, $this->six, ['religion' => Student::OTHERS, 'disable' => true], ['section_id' => $sixA->id, 'is_stipend_holder' => true]);
        // Nine: one boy, two girls (one without a group, one in an inactive ethnic group).
        $this->enrolStudent($this->s2026, $this->nine, ['date_of_birth' => '2011-05-05'], ['section_id' => $nineA->id, 'group_id' => $this->science->id]);
        $this->enrolStudent($this->s2026, $this->nine, $girl + ['date_of_birth' => '2011-05-05', 'is_ethnic_minority' => true, 'ethnic_group_id' => $marma->id], ['section_id' => $nineA->id]);
        $this->enrolStudent($this->s2026, $this->nine, $girl + ['date_of_birth' => '2010-12-31'], ['section_id' => $nineA->id, 'group_id' => $this->humanities->id]);
        // Left before the reference date: never counted.
        $gone = $this->enrolStudent($this->s2026, $this->six, $girl);
        $this->logStatus($gone, 'checkout', 'dropout', '2026-03-01');
    }

    private function report(int $number, ?AcademicSession $session = null, bool $showEmpty = false): array
    {
        return ReportRegistry::get($number)->build($session ?? $this->s2026, $showEmpty);
    }

    private function cell(array $report, string $row, string $group, string $gender = 'total'): int
    {
        return $report['cells'][$row][$group][$gender] ?? 0;
    }

    public function test_registry_lists_eleven_reports_with_both_titles(): void
    {
        $reports = ReportRegistry::all();
        $this->assertSame(range(1, 11), array_keys($reports));
        foreach ($reports as $report) {
            $this->assertNotEmpty($report->titleEn());
            $this->assertNotEmpty($report->titleBn());
        }
    }

    public function test_report_1_counts_by_class_and_gender_and_hides_empty_classes(): void
    {
        $r = $this->report(1);
        $six = 'class:' . $this->six->id;
        $nine = 'class:' . $this->nine->id;

        $this->assertSame([$six, $nine], array_column($r['rows'], 'key'));
        $this->assertSame(['boy' => 3, 'girl' => 3, 'total' => 6], $r['cells'][$six]['students']);
        $this->assertSame(['boy' => 1, 'girl' => 2, 'total' => 3], $r['cells'][$nine]['students']);
        $this->assertSame(['boy' => 4, 'girl' => 5, 'total' => 9], $r['grand_total']);
        $this->assertCount(3, $this->report(1, showEmpty: true)['rows']);
    }

    public function test_reports_2_to_6_add_up_to_report_1_for_every_class_and_gender(): void
    {
        $master = $this->report(1);
        foreach ([2, 4, 5, 6] as $number) {
            $r = $this->report($number);
            $this->assertTrue($r['reconciles_with_master'], "Report {$number} flag");
            $this->assertEquals($master['class_totals'], $r['class_totals'], "Report {$number} class × gender totals");
            $this->assertSame($master['grand_total'], $r['grand_total'], "Report {$number} grand total");
        }

        $r3 = $this->report(3);
        $this->assertSame(['class:' . $this->nine->id], array_column($r3['rows'], 'key'), 'Only classes with groups.');
        $this->assertEquals([$this->nine->id => $master['class_totals'][$this->nine->id]], $r3['class_totals']);
    }

    public function test_missing_values_land_in_not_recorded(): void
    {
        $six = 'class:' . $this->six->id;
        $nine = 'class:' . $this->nine->id;

        $r4 = $this->report(4);
        $this->assertSame(['religion:1', 'religion:2', 'religion:4', 'religion:3', 'religion:5', 'missing'], array_column($r4['column_groups'], 'key'));
        $this->assertSame(1, $this->cell($r4, $six, 'missing', 'girl'));

        $r3 = $this->report(3);
        $this->assertSame(1, $this->cell($r3, $nine, 'missing', 'girl'));
        $this->assertSame(1, $this->cell($r3, $nine, 'group:' . $this->science->id, 'boy'));

        $r2 = $this->report(2);
        $labels = array_column($r2['rows'], 'label_en', 'key');
        $this->assertContains('Six · Shift not set · B', $labels);
        $this->assertContains('Six · Shift not set · No section', $labels);
        $this->assertSame(['boy' => 3, 'girl' => 3, 'total' => 6], $r2['cells'][$six]['students'], 'Class subtotal row');

        $r6 = $this->report(6);
        $this->assertSame(1, $this->cell($r6, 'missing', 'class:' . $this->six->id, 'girl'));
        $this->assertTrue(end($r6['rows'])['missing']);
        $this->assertFalse(collect($this->report(1)['rows'])->contains('missing', true), 'Report 1 has no gaps to show.');
    }

    public function test_report_5_lists_groups_in_use_including_inactive_ones(): void
    {
        $r5 = $this->report(5);
        $keys = array_column($r5['column_groups'], 'key');
        $labels = array_column($r5['column_groups'], 'label_en');
        $this->assertSame('ethnic:none', $keys[0]);
        $this->assertContains('Chakma', $labels);
        $this->assertContains('Marma', $labels, 'Inactive but used by a counted student.');
        $this->assertSame(1, $this->cell($r5, 'class:' . $this->six->id, 'ethnic:missing', 'boy'));
        $this->assertSame(4, $this->cell($r5, 'class:' . $this->six->id, 'ethnic:none'));
    }

    public function test_age_is_completed_years_on_the_age_reference_date(): void
    {
        $on = Carbon::parse('2026-01-01');
        $this->assertSame(11, Age::completedYears(Carbon::parse('2014-01-02'), $on), 'Birthday the day after');
        $this->assertSame(12, Age::completedYears(Carbon::parse('2014-01-01'), $on), 'Birthday on the day');
        $this->assertSame(12, Age::completedYears(Carbon::parse('2013-12-31'), $on), 'Birthday the day before → 12, turning 13 later');

        $r6 = $this->report(6);
        $ages = array_column($r6['rows'], 'key');
        $ageRows = array_values(array_filter($ages, fn ($key) => $key !== 'missing'));
        $this->assertSame(array_map(fn ($age) => "age:{$age}", range(3, 23)), $ageRows, 'Always 3 to 23 years');
        $this->assertSame(1, $this->cell($r6, 'age:13', 'class:' . $this->six->id, 'girl'), 'Born 1 Jan 2013 is 13 on 1 Jan 2026');
        $this->assertSame(1, $this->cell($r6, 'age:15', 'class:' . $this->nine->id, 'girl'), 'Born 31 Dec 2010 is 15');
    }

    public function test_a_birth_date_after_the_age_reference_date_goes_to_dob_not_recorded(): void
    {
        $this->enrolStudent($this->s2026, $this->six, ['date_of_birth' => '2026-06-01']); // after 1 Jan 2026: a typing mistake

        $r6 = $this->report(6);
        $this->assertSame('age:3', $r6['rows'][0]['key'], 'No negative age rows');
        $this->assertSame(1, $this->cell($r6, 'missing', 'class:' . $this->six->id, 'boy'));
        $this->assertSame('DOB not recorded or invalid', end($r6['rows'])['label_en']);
        $this->assertSame($this->report(1)['grand_total'], $r6['grand_total']);
    }

    public function test_ages_over_23_get_their_own_row_only_when_someone_has_that_age(): void
    {
        $this->enrolStudent($this->s2026, $this->nine, ['date_of_birth' => '2000-06-01']); // 25 on 1 Jan 2026

        $keys = array_column($this->report(6)['rows'], 'key');
        $this->assertSame('age:3', $keys[0]);
        $this->assertContains('age:25', $keys);
        $this->assertNotContains('age:24', $keys, 'Empty ages above 23 are not shown');
        $this->assertSame($this->report(1)['grand_total'], $this->report(6)['grand_total']);
    }

    public function test_an_age_under_3_goes_to_dob_not_recorded_or_invalid(): void
    {
        $this->enrolStudent($this->s2026, $this->six, ['date_of_birth' => '2024-02-01']); // 1 on 1 Jan 2026
        $this->enrolStudent($this->s2026, $this->six, ['date_of_birth' => '2023-01-01']); // exactly 3: valid

        $r6 = $this->report(6);
        $keys = array_column($r6['rows'], 'key');
        $this->assertSame('age:3', $keys[0], 'No rows below 3');
        $this->assertSame(1, $this->cell($r6, 'age:3', 'class:' . $this->six->id));
        $this->assertSame(2, $this->cell($r6, 'missing', 'class:' . $this->six->id), 'The 1-year-old joins the girl with no DOB');
        $this->assertSame($this->report(1)['grand_total'], $r6['grand_total']);
    }

    public function test_an_impossible_age_goes_to_dob_not_recorded_or_invalid(): void
    {
        $this->enrolStudent($this->s2026, $this->six, ['date_of_birth' => '0008-05-01']); // birth year typed wrong

        $r6 = $this->report(6);
        $this->assertSame('age:23', collect($r6['rows'])->reject(fn ($row) => $row['missing'])->last()['key']);
        $this->assertSame(2, $this->cell($r6, 'missing', 'class:' . $this->six->id));
        $this->assertSame($this->report(1)['grand_total'], $r6['grand_total']);
    }

    public function test_report_7_counts_two_types_once_under_multiple(): void
    {
        $r7 = $this->report(7);
        $six = 'class:' . $this->six->id;
        $multiple = DisabilityType::where('name', 'Multiple')->value('id');
        $visual = DisabilityType::where('name', 'Visual')->value('id');

        $this->assertFalse($r7['reconciles_with_master']);
        $this->assertSame(1, $this->cell($r7, $six, "type:{$multiple}", 'boy'));
        $this->assertSame(1, $this->cell($r7, $six, "type:{$visual}", 'girl'));
        $this->assertSame(1, $this->cell($r7, $six, 'missing', 'boy'));
        $this->assertSame(['boy' => 2, 'girl' => 1, 'total' => 3], $r7['grand_total']);
        $this->assertSame(6, $r7['reference'][$six]['total'], 'Class total shown for reference');
        $this->assertSame([$six], array_column($r7['rows'], 'key'));
    }

    public function test_every_report_builds_for_a_session_with_no_one_in_its_subset(): void
    {
        $empty = $this->makeSession('2030');
        $this->enrolStudent($empty, $this->six); // one plain student: no disability, repeat, stipend or exam

        foreach (ReportRegistry::all() as $number => $report) {
            $expected = in_array($number, [1, 2, 4, 5, 6], true) ? 1 : 0;
            $this->assertSame($expected, $report->build($empty)['grand_total']['total'], "Report {$number}");
        }
    }

    public function test_reports_8_and_10_count_their_subsets(): void
    {
        $six = 'class:' . $this->six->id;
        $r8 = $this->report(8);
        $this->assertSame(['boy' => 0, 'girl' => 1, 'total' => 1], $r8['grand_total']);

        $r10 = $this->report(10);
        $pesp = StipendProgramme::where('name', 'PESP')->value('id');
        $this->assertSame(1, $this->cell($r10, $six, "programme:{$pesp}", 'girl'));
        $this->assertSame(1, $this->cell($r10, $six, 'missing', 'boy'));
        $this->assertSame(2, $r10['grand_total']['total']);
    }

    public function test_report_9_shows_no_previous_session_when_there_is_none(): void
    {
        $r9 = $this->report(9);
        $this->assertSame('No previous session', $r9['notice']);
        $this->assertSame([], $r9['rows']);
        $this->assertSame(0, $r9['grand_total']['total']);
    }

    public function test_report_9_uses_the_previous_session_only(): void
    {
        $s2027 = $this->makeSession('2027');
        $poverty = DropoutReason::create(['name' => 'Poverty', 'bn_name' => 'দারিদ্র্য', 'sort_order' => 1, 'status' => 'active']);

        $d1 = $this->enrolStudent($this->s2026, $this->six, ['gender' => Student::FEMALE]);
        $this->logStatus($d1, 'checkout', 'dropout', '2026-11-01', $poverty->id); // after the reference date: still counts
        $t1 = $this->enrolStudent($this->s2026, $this->nine);
        $this->logStatus($t1, 'checkout', 'transferred', '2026-10-01');
        $back = $this->enrolStudent($this->s2026, $this->six);
        $this->logStatus($back, 'checkout', 'dropout', '2026-05-01');
        $this->logStatus($back, 'restore', 'dropout', '2026-06-01');
        $grad = $this->enrolStudent($this->s2026, $this->nine);
        $this->logStatus($grad, 'checkout', 'graduated', '2026-12-01');
        $this2027 = $this->enrolStudent($s2027, $this->six);
        $this->logStatus($this2027, 'checkout', 'dropout', '2027-02-01');

        $r9 = $this->report(9, $s2027);
        $six = 'class:' . $this->six->id;
        $nine = 'class:' . $this->nine->id;

        $this->assertNull($r9['notice']);
        $this->assertSame(['dropout', 'transferred', 'other_left'], array_column($r9['column_groups'], 'key'));
        // Setup already had one 2026 dropout in Six (girl, 1 Mar, no reason).
        $this->assertSame(['boy' => 0, 'girl' => 2, 'total' => 2], $r9['cells'][$six]['dropout']);
        $this->assertSame(1, $this->cell($r9, $nine, 'transferred', 'boy'));
        $this->assertSame(3, $r9['grand_total']['total'], 'Restored and graduated students are not leavers; 2027 is not counted.');

        $reasons = $r9['extra_tables'][0];
        $this->assertSame(1, $this->cell($reasons, "reason:{$poverty->id}", 'dropouts', 'girl'));
        $this->assertSame(1, $this->cell($reasons, 'missing', 'dropouts', 'girl'));
    }

    public function test_report_11_counts_registered_appeared_passed_and_pass_rate(): void
    {
        $enrolments = \App\Models\StudentAcademicInformation::where('school_class_id', $this->nine->id)->with('student')->get();
        $candidate = fn ($e, array $attrs) => PublicExamCandidate::create(array_merge([
            'student_id' => $e->student_id, 'academic_session_id' => $this->s2026->id, 'exam' => 'SSC',
            'group_id' => $e->group_id, 'registration_no' => 'R' . $e->id, 'is_registered' => true,
        ], $attrs));
        [$boy, $noGroupGirl, $humanitiesGirl] = $enrolments->all();
        $candidate($boy, ['has_appeared' => true, 'result_status' => 'passed', 'gpa' => 4.5]);
        $candidate($noGroupGirl, ['group_id' => $this->science->id, 'has_appeared' => true, 'result_status' => 'failed']);
        $candidate($humanitiesGirl, ['has_appeared' => false, 'result_status' => 'absent']);
        $candidate($boy, ['exam' => 'JSC', 'group_id' => null, 'has_appeared' => true, 'result_status' => 'passed']);

        $r11 = $this->report(11);
        $sci = 'exam:SSC/group:' . $this->science->id;
        $this->assertSame(['registered', 'appeared', 'passed'], array_column($r11['column_groups'], 'key'));
        $this->assertSame(['boy' => 1, 'girl' => 1, 'total' => 2], $r11['cells'][$sci]['registered']);
        $this->assertSame(['boy' => 1, 'girl' => 0, 'total' => 1], $r11['cells'][$sci]['passed']);
        $this->assertEquals(50.0, $r11['pass_rates'][$sci]);
        $this->assertSame(1, $this->cell($r11, 'exam:SSC/group:' . $this->humanities->id, 'registered', 'girl'));
        $this->assertNull($r11['pass_rates']['exam:SSC/group:' . $this->humanities->id], 'Nobody appeared');
        $this->assertSame(1, $this->cell($r11, 'exam:JSC/group:none', 'passed', 'boy'));
        $this->assertSame('JSC · No group', collect($r11['rows'])->firstWhere('key', 'exam:JSC/group:none')['label_en']);
        $this->assertEquals(100.0, $r11['pass_rates']['exam:JSC']);
    }
}
