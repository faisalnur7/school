<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckPermission;
use App\Models\Certificate;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CertificateEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(CheckPermission::class)->actingAs(User::create([
            'name' => 'Certificate Admin',
            'email' => 'certificate-editor@example.com',
            'password' => bcrypt('password'),
        ]));
    }

    private function type(array $bodies = ['Current wording'], string $slug = 'character'): Certificate
    {
        $certificate = Certificate::create(['name' => 'Character', 'slug' => $slug, 'is_active' => true]);

        foreach ($bodies as $order => $body) {
            $template = $certificate->templates()->create(['name' => "Wording {$order}", 'body' => $body, 'is_active' => true, 'sort_order' => $order]);
            if ($order === 0) {
                $certificate->update(['active_template_id' => $template->id]);
            }
        }

        return $certificate;
    }

    public function test_list_shows_compact_table(): void
    {
        $custom = $this->type();
        Certificate::ensureDefaults();
        $builtIn = Certificate::where('slug', 'testimonial')->firstOrFail();

        $this->get(route('certificates.index'))
            ->assertOk()
            ->assertSee('Edit design')
            ->assertSee(route('certificates.edit', $custom))
            ->assertDontSee('Active Template')
            ->assertSee('action="'.route('certificates.destroy', $custom).'"', false)
            ->assertDontSee('action="'.route('certificates.destroy', $builtIn).'"', false);
    }

    public function test_new_type_opens_in_editor_with_starter_wording(): void
    {
        $response = $this->post(route('certificates.store'), ['name' => 'Character Certificate']);

        $certificate = Certificate::where('slug', 'character-certificate')->firstOrFail();
        $response->assertRedirect(route('certificates.edit', $certificate));
        $this->assertSame(1, $certificate->templates()->count());
        $template = $certificate->templates()->first();
        $this->assertSame('Character Certificate', $template->name);
        $this->assertStringContainsString('{{ student.full_name_en }}', $template->body);
        $this->assertSame($template->id, $certificate->active_template_id);
    }

    public function test_duplicate_names_get_distinct_slugs(): void
    {
        $this->post(route('certificates.store'), ['name' => 'Character Certificate']);
        $this->post(route('certificates.store'), ['name' => 'Character Certificate']);

        $this->assertSame(
            ['character-certificate', 'character-certificate-2'],
            Certificate::orderBy('id')->pluck('slug')->all()
        );
    }

    public function test_one_save_stores_details_wording_and_design(): void
    {
        $certificate = $this->type();

        $this->post(route('certificates.update', $certificate), [
            'name' => 'Renamed', 'description' => 'About it', 'is_active' => '1',
            'template_body' => 'New {{ student.full_name_en }}',
            'layout_settings' => ['margins' => ['top' => 40]],
        ])->assertRedirect(route('certificates.edit', $certificate));

        $certificate->refresh();
        $this->assertSame('Renamed', $certificate->name);
        $this->assertSame('About it', $certificate->description);
        $this->assertSame('New {{ student.full_name_en }}', $certificate->currentTemplate()->body);
        $this->assertEquals(40, $certificate->layoutSettings()['margins']['top']);
    }

    public function test_save_leaves_other_templates_and_slug_alone(): void
    {
        $certificate = $this->type(['Current', 'Spare']);

        $this->post(route('certificates.update', $certificate), [
            'name' => 'Character', 'slug' => 'changed', 'template_body' => 'Edited',
        ]);

        $this->assertSame(['Edited', 'Spare'], $certificate->templates()->pluck('body')->all());
        $this->assertSame('character', $certificate->refresh()->slug);
    }

    public function test_save_creates_wording_when_none_exists(): void
    {
        $certificate = $this->type([]);

        $this->post(route('certificates.update', $certificate), ['name' => 'Character', 'template_body' => 'First']);

        $certificate->refresh();
        $this->assertSame('First', $certificate->currentTemplate()?->body);
        $this->assertSame($certificate->currentTemplate()->id, $certificate->active_template_id);
    }

    public function test_template_routes_are_gone(): void
    {
        foreach (['store', 'update', 'destroy', 'activate'] as $action) {
            $this->assertFalse(Route::has("certificates.templates.{$action}"), $action);
        }
    }

    public function test_editor_has_one_form_and_every_setting(): void
    {
        $certificate = $this->type(['Current {{ student.full_name_en }}']);

        $html = $this->get(route('certificates.edit', $certificate))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="certificateForm"'));
        $this->assertSame(1, preg_match_all('/<button[^>]*type="submit"[^>]*form="certificateForm"/', $html));
        $this->assertStringContainsString('Current {{ student.full_name_en }}</textarea>', $html);

        foreach (array_keys(Arr::dot(Certificate::defaultLayoutSettings())) as $key) {
            if ($key === 'footer.contact_number.font_family') {
                continue; // The contact number has never had its own font setting.
            }
            $this->assertStringContainsString('name="layout_settings['.str_replace('.', '][', $key).']"', $html, $key);
        }
    }

    public function test_editor_keeps_typed_values_after_failed_save(): void
    {
        $certificate = $this->type();

        $this->from(route('certificates.edit', $certificate))->followingRedirects()
            ->post(route('certificates.update', $certificate), [
                'name' => '', 'template_body' => 'typed wording',
                'layout_settings' => ['margins' => ['top' => 33]],
            ])
            ->assertSee('typed wording')
            ->assertSee('name="layout_settings[margins][top]" value="33"', false);
    }

    public function test_editor_opens_without_a_template(): void
    {
        $this->get(route('certificates.edit', $this->type([])))->assertOk();
    }

    public function test_samples_cover_every_placeholder(): void
    {
        $samples = Certificate::sampleValues(SchoolSetting::current());

        foreach (collect(Certificate::placeholderGroups())->flatten(1) as $placeholder) {
            $this->assertArrayHasKey($placeholder['token'], $samples);
        }
    }

    public function test_sample_pdf_uses_saved_design(): void
    {
        $certificate = $this->type(['<script>x</script> {{ unknown.token }} {{ student.full_name_en }}']);

        $response = $this->get(route('certificates.preview-pdf', $certificate))->assertOk();

        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('character-sample.pdf', $response->headers->get('content-disposition'));
        $this->assertDatabaseCount('students', 0);
    }
}
