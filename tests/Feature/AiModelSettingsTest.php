<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiModelSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-3.5-flash']);
        $this->admin = User::factory()->create(['is_super_admin' => true]);
    }

    public function test_the_settings_hub_links_to_the_page(): void
    {
        $this->actingAs($this->admin)->get(route('institute.hub'))
            ->assertOk()
            ->assertSee(route('ai-settings.edit'), false)
            ->assertSee('AI Model Settings');
    }

    public function test_the_page_lists_the_models_and_the_env_fallback(): void
    {
        $this->actingAs($this->admin)->get(route('ai-settings.edit'))
            ->assertOk()
            ->assertSee('<a href="'.route('institute.hub').'">Settings</a> / AI Model Settings', false)
            ->assertSee('the .env model (Gemini 3.5 Flash) is tried last')
            ->assertSee('Gemma 4 31B')
            ->assertSee('Gemini 3.5 Flash-Lite')
            ->assertDontSee('test-key')
            ->assertDontSee('No Gemini API key is set');
    }

    public function test_it_saves_the_ticked_models_in_their_order(): void
    {
        $this->actingAs($this->admin)->put(route('ai-settings.update'), ['scan_models' => ['gemma-4-31b-it', 'gemini-3.5-flash-lite']])
            ->assertRedirect(route('ai-settings.edit'))
            ->assertSessionHas('success');

        $this->assertSame(['gemma-4-31b-it', 'gemini-3.5-flash-lite'], AiSetting::scanModels());
    }

    public function test_the_page_shows_the_chosen_models_first_in_their_order(): void
    {
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it', 'gemini-3.5-flash-lite']])->save();

        $this->actingAs($this->admin)->get(route('ai-settings.edit'))
            ->assertOk()
            ->assertSeeInOrder(['value="gemma-4-31b-it"', 'checked', 'value="gemini-3.5-flash-lite"', 'checked', 'value="gemini-3.5-flash"'], false);
    }

    public function test_ticking_nothing_leaves_only_the_env_model(): void
    {
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();

        $this->actingAs($this->admin)->put(route('ai-settings.update'), [])->assertRedirect(route('ai-settings.edit'));

        $this->assertSame([], AiSetting::scanModels());
        $this->assertSame(1, AiSetting::count());
    }

    public function test_a_model_that_is_not_offered_is_refused(): void
    {
        $this->actingAs($this->admin)->from(route('ai-settings.edit'))
            ->put(route('ai-settings.update'), ['scan_models' => ['gemma-4-31b-it', 'gemini-4-argon']])
            ->assertRedirect(route('ai-settings.edit'))
            ->assertSessionHasErrors('scan_models.1');

        $this->assertSame([], AiSetting::scanModels());
    }

    public function test_a_model_listed_twice_is_refused(): void
    {
        $this->actingAs($this->admin)->put(route('ai-settings.update'), ['scan_models' => ['gemma-4-31b-it', 'gemma-4-31b-it']])
            ->assertSessionHasErrors('scan_models.0');
    }

    public function test_it_warns_when_there_is_no_api_key(): void
    {
        config(['services.gemini.key' => null]);

        $this->actingAs($this->admin)->get(route('ai-settings.edit'))->assertOk()->assertSee('No Gemini API key is set');
    }

    public function test_staff_who_cannot_manage_school_settings_cannot_open_or_change_it(): void
    {
        $user = $this->grantPermissions(User::factory()->create(), 'view_institute_settings');

        $this->actingAs($user)->get(route('ai-settings.edit'))->assertForbidden();
        $this->put(route('ai-settings.update'), ['scan_models' => ['gemma-4-31b-it']])->assertForbidden();
        $this->get(route('institute.hub'))->assertOk()->assertDontSee(route('ai-settings.edit'), false);
        $this->assertSame([], AiSetting::scanModels());
    }
}
