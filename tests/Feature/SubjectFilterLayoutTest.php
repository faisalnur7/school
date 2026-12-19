<?php

namespace Tests\Feature;

use Tests\TestCase;

class SubjectFilterLayoutTest extends TestCase
{
    public function test_subject_filter_uses_a_single_toolbar_row_and_classwise_groups_are_not_cards(): void
    {
        $filter = file_get_contents(resource_path('views/pages/subjects/filter.blade.php'));
        $classwise = file_get_contents(resource_path('views/pages/subjects/index_classwise.blade.php'));

        $this->assertStringContainsString('subject-filter-form', $filter);
        $this->assertStringContainsString('ds-toolbar', $filter);
        $this->assertStringContainsString('ds-toolbar__grow', $filter);
        $this->assertStringContainsString('subject-group', $classwise);
        $this->assertStringContainsString('class="ds-card classwise-subjects-card"', $classwise);
        $this->assertStringContainsString('class="ds-tabs" id="classwiseSubjectsTabs"', $classwise);
        $this->assertStringContainsString('ds-table ds-table--compact', $classwise);
        $this->assertStringContainsString("row.closest('.subject-group')", $classwise);
        $this->assertStringContainsString("route('subjects.print'", $classwise);
        $this->assertStringContainsString("route('subjects.pdf'", $classwise);
    }

    public function test_classwise_subject_tabs_persist_the_selected_tab(): void
    {
        $classwise = file_get_contents(resource_path('views/pages/subjects/index_classwise.blade.php'));

        $this->assertStringContainsString("localStorage.getItem('subjects.classwise.activeTab')", $classwise);
        $this->assertStringContainsString("localStorage.setItem('subjects.classwise.activeTab'", $classwise);
        $this->assertStringContainsString("shown.bs.tab", $classwise);
        $this->assertStringContainsString("#classwiseSubjectsTabs", $classwise);
    }

    public function test_classwise_subject_table_shows_full_marks_and_pass_mark_percentage(): void
    {
        $classwise = file_get_contents(resource_path('views/pages/subjects/index_classwise.blade.php'));

        $this->assertStringContainsString('<th class="col-num">Full Marks</th>', $classwise);
        $this->assertStringContainsString('<th class="col-num">Pass Mark</th>', $classwise);
        $this->assertStringContainsString('<th class="col-num">Pass Mark %</th>', $classwise);
        $this->assertStringContainsString('$subject->getEffectiveMarksForClass((int) $classId)', $classwise);
        $this->assertStringContainsString("\$effectiveMarks['pass_mark']", $classwise);
        $this->assertStringContainsString('$passMarkPercentage', $classwise);
    }

    public function test_subject_exports_include_class_name(): void
    {
        $print = file_get_contents(resource_path('views/pages/subjects/print.blade.php'));

        $this->assertStringContainsString('Subject List', $print);
        $this->assertStringContainsString('>Class</th>', $print);
        $this->assertStringContainsString("\$classData['class']->name_en", $print);
        $this->assertStringContainsString('window.print()', $print);
    }
}
