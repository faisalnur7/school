<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckPermission;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
