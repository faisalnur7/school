<?php

namespace Tests\Feature;

use App\Models\IdCardTemplate;
use App\Models\User;
use App\Rules\MaxImageSize;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IdCardTemplateUploadTest extends TestCase
{
    use RefreshDatabase;

    private function store(array $files)
    {
        $user = $this->grantPermissions(User::factory()->create(), 'manage_id_card_templates');

        return $this->actingAs($user)->post(route('id-card-templates.store'), ['name' => 'Card', 'orientation' => 'portrait'] + $files);
    }

    public function test_backgrounds_must_be_images(): void
    {
        $this->store(['front_bg_image' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')])
            ->assertSessionHasErrors('front_bg_image');

        $this->assertSame(0, IdCardTemplate::count());
    }

    public function test_backgrounds_have_the_image_limit(): void
    {
        $this->store(['back_bg_image' => UploadedFile::fake()->image('back.png')->size(MaxImageSize::KB + 1)])->assertSessionHasErrors('back_bg_image');
    }

    public function test_a_background_is_named_by_its_content(): void
    {
        $this->store(['front_bg_image' => $this->disguisedImage('front.html', 50, 50)])->assertSessionHasNoErrors();

        $saved = IdCardTemplate::firstOrFail()->front_bg_image;
        try {
            $this->assertStringEndsWith('.jpg', $saved);
        } finally {
            @unlink(public_path($saved));
        }
    }
}
