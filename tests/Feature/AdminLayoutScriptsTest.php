<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every admin page loads only the plugins the layout itself uses; a plugin
 * that one page needs is loaded by that page.
 */
class AdminLayoutScriptsTest extends TestCase
{
    use RefreshDatabase;

    private const UNUSED = [
        'sparklines/sparkline.js', 'jqvmap', 'jquery-knob', 'chart.js/Chart.min.js', 'tempusdominus',
        'icheck-bootstrap', 'ionicons', 'jquery-ui/jquery-ui.min.js', 'toastr.js/latest',
    ];

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    public function test_admin_pages_skip_unused_plugins_and_load_moment_and_toastr_once(): void
    {
        $html = $this->actingAs($this->admin())->get(route('students.index'))->assertOk()->getContent();

        foreach (self::UNUSED as $asset) {
            $this->assertStringNotContainsString($asset, $html, "$asset should not load on every page");
        }
        foreach (['daterangepicker', 'summernote'] as $pagePlugin) {
            $this->assertStringNotContainsString($pagePlugin, $html);
        }

        $this->assertSame(1, substr_count($html, 'moment.min.js'));
        $this->assertSame(1, substr_count($html, 'assets/plugins/toastr/toastr.min.js'));
        $this->assertSame(1, substr_count($html, 'assets/plugins/toastr/toastr.min.css'));
        $this->assertStringContainsString('bootstrap.bundle.min.js', $html);
        $this->assertStringContainsString('dist/js/adminlte.js', $html);
    }

    public function test_attendance_settings_loads_daterangepicker_after_moment(): void
    {
        $html = $this->actingAs($this->admin())->get(route('attendance.settings.index'))->assertOk()->getContent();

        $this->assertStringContainsString('daterangepicker/daterangepicker.css', $html);
        $this->assertGreaterThan(strpos($html, 'moment.min.js'), strpos($html, 'daterangepicker/daterangepicker.js'));
    }

    public function test_admission_exam_form_loads_summernote_after_bootstrap(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admissions.exams.create'))->assertOk()->getContent();

        $this->assertStringContainsString('summernote/summernote-bs4.min.css', $html);
        $this->assertGreaterThan(strpos($html, 'bootstrap.bundle.min.js'), strpos($html, 'summernote/summernote-bs4.min.js'));
    }
}
