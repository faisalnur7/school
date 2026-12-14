<?php

namespace Tests\Feature;

use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DocumentScanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
        $this->user = $this->grantPermissions(User::factory()->create(), 'view_students');
    }

    private function fakeAnswer(string $text): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => $text]]]]]])]);
    }

    private function scan(?UploadedFile $file = null, string $type = 'birth_certificate'): TestResponse
    {
        return $this->actingAs($this->user)->postJson(route('students.scan-document'), [
            'type' => $type,
            'file' => $file ?? UploadedFile::fake()->image('birth.jpg'),
        ]);
    }

    public static function readableNumbers(): array
    {
        return [
            'printed' => ['20151234567890123', '20151234567890123'],
            'spaces' => ['2015 1234 5678 90123', '20151234567890123'],
            'Bangla digits' => ['২০১৫১২৩৪৫৬৭৮৯০১২৩', '20151234567890123'],
            'handwritten Bangla ৪ copied as 8' => ['২০১৫১২৩8৫৬৭৮৯০১২৩', '20151234567890123'],
        ];
    }

    #[DataProvider('readableNumbers')]
    public function test_it_returns_the_number(string $answer, string $expected): void
    {
        $this->fakeAnswer(json_encode(['number_legible' => true, 'number' => $answer]));

        $this->scan()->assertOk()->assertExactJson(['number' => $expected]);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/test-model:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && $request['contents'][0]['parts'][0]['inlineData']['mimeType'] === 'image/jpeg');
    }

    public static function unreadableAnswers(): array
    {
        return [
            'unclear number' => ['{"number_legible":true,"number":""}'],
            'wrong length' => ['{"number_legible":true,"number":"2015123456789012"}'],
            'does not start with a year' => ['{"number_legible":true,"number":"12345678901234567"}'],
            'letters' => ['{"number_legible":true,"number":"201512345678901XX"}'],
            'not a string' => ['{"number_legible":true,"number":null}'],
            'guessed from a blurred photo' => ['{"number_legible":false,"number":"20151234567890123"}'],
            'legibility not stated' => ['{"number":"20151234567890123"}'],
            'Bangla mixed with English digits' => ['{"number_legible":true,"number":"২০১৫১২৩৪৫৬৭৮৯০১২3"}'],
            'not JSON' => ['Sorry'],
        ];
    }

    #[DataProvider('unreadableAnswers')]
    public function test_it_never_returns_a_doubtful_number(string $answer): void
    {
        $this->fakeAnswer($answer);

        $this->scan()->assertUnprocessable()->assertJsonMissingPath('number');
    }

    public function test_a_blocked_answer_is_unreadable(): void
    {
        Http::fake(['*' => Http::response(['promptFeedback' => ['blockReason' => 'OTHER']])]);

        $this->scan()->assertUnprocessable();
    }

    public function test_gemini_errors_ask_staff_to_type_the_number(): void
    {
        Http::fake(['*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED', 'message' => 'secret detail']], 429)]);

        $this->scan()->assertStatus(503)->assertDontSee('secret detail');
        Http::assertSentCount(1);
    }

    public function test_a_used_up_daily_limit_says_when_it_resets(): void
    {
        $this->travelTo(now('Asia/Dhaka')->setDate(2026, 12, 5)->setTime(13, 30));
        config(['app.timezone' => 'Asia/Dhaka']);
        Http::fake(['*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED', 'details' => [
            ['@type' => 'type.googleapis.com/google.rpc.QuotaFailure', 'violations' => [['quotaId' => 'GenerateRequestsPerDayPerProjectPerModel-FreeTier', 'quotaValue' => '20']]],
        ]]], 429)]);

        $this->scan()->assertStatus(503)->assertJson(['retry' => false])->assertJsonPath('message', fn ($message) => str_contains($message, '2:00 PM'));
    }

    public function test_it_tries_again_once_when_gemini_is_overloaded(): void
    {
        Sleep::fake();
        $overloaded = Http::response(['error' => ['status' => 'UNAVAILABLE']], 503);
        $answer = Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"number_legible":true,"number":"20151234567890123"}']]]]]]);
        Http::fakeSequence()->pushResponse($overloaded)->pushResponse($answer)->pushResponse($overloaded)->pushResponse($overloaded);

        $this->scan()->assertOk()->assertExactJson(['number' => '20151234567890123']);
        $this->scan()->assertStatus(503);
        Http::assertSentCount(4);
    }

    private function usedUp(): \GuzzleHttp\Promise\PromiseInterface
    {
        return Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED', 'details' => [
            ['@type' => 'type.googleapis.com/google.rpc.QuotaFailure', 'violations' => [['quotaId' => 'GenerateRequestsPerDayPerProjectPerModel-FreeTier']]],
        ]]], 429);
    }

    private function answer(): \GuzzleHttp\Promise\PromiseInterface
    {
        return Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"number_legible":true,"number":"20151234567890123"}']]]]]]);
    }

    public function test_it_reads_with_the_model_chosen_in_settings(): void
    {
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();
        Http::fake(['*' => $this->answer()]);

        $this->scan()->assertOk()->assertExactJson(['number' => '20151234567890123']);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/models/gemma-4-31b-it:generateContent'));
    }

    public function test_the_env_model_reads_it_when_the_chosen_one_is_used_up(): void
    {
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();
        Http::fake([
            '*/models/gemma-4-31b-it:generateContent' => $this->usedUp(),
            '*/models/test-model:generateContent' => $this->answer(),
        ]);

        $this->scan()->assertOk()->assertExactJson(['number' => '20151234567890123']);

        $urls = Http::recorded()->map(fn ($pair) => $pair[0]->url())->all();
        $this->assertCount(2, $urls);
        $this->assertStringContainsString('/models/gemma-4-31b-it:', $urls[0]);
        $this->assertStringContainsString('/models/test-model:', $urls[1]);
    }

    public function test_the_env_model_reads_it_when_the_chosen_one_stays_busy(): void
    {
        Sleep::fake();
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();
        Http::fake([
            '*/models/gemma-4-31b-it:generateContent' => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503),
            '*/models/test-model:generateContent' => $this->answer(),
        ]);

        $this->scan()->assertOk()->assertExactJson(['number' => '20151234567890123']);
        Http::assertSentCount(3);
    }

    public function test_it_tries_the_chosen_models_in_order_then_the_env_model(): void
    {
        Sleep::fake();
        AiSetting::current()->fill(['scan_models' => ['gemma-4-26b-a4b-it', 'gemini-3.5-flash-lite', 'gemma-4-31b-it']])->save();
        Http::fake([
            '*/models/gemma-4-26b-a4b-it:generateContent' => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503),
            '*/models/gemini-3.5-flash-lite:generateContent' => $this->usedUp(),
            '*/models/gemma-4-31b-it:generateContent' => $this->answer(),
            '*/models/test-model:generateContent' => $this->answer(),
        ]);

        $this->scan()->assertOk()->assertExactJson(['number' => '20151234567890123']);

        $models = Http::recorded()->map(fn ($pair) => preg_replace('~.*/models/([^:]+):.*~', '$1', $pair[0]->url()))->all();
        // The busy model is asked twice (one second try), and the .env model is never needed.
        $this->assertSame(['gemma-4-26b-a4b-it', 'gemma-4-26b-a4b-it', 'gemini-3.5-flash-lite', 'gemma-4-31b-it'], $models);
    }

    public function test_the_limit_message_shows_only_when_every_model_is_used_up(): void
    {
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();
        Http::fake(['*' => $this->usedUp()]);

        $this->scan()->assertStatus(503)->assertJson(['retry' => false]);
        Http::assertSentCount(2);
    }

    public function test_a_busy_fallback_is_not_reported_as_a_used_up_limit(): void
    {
        Sleep::fake();
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();
        Http::fake([
            '*/models/gemma-4-31b-it:generateContent' => $this->usedUp(),
            '*/models/test-model:generateContent' => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503),
        ]);

        $this->scan()->assertStatus(503)->assertJsonMissingPath('retry');
    }

    public function test_a_saved_model_that_is_no_longer_offered_is_ignored(): void
    {
        AiSetting::current()->fill(['scan_models' => ['retired-model']])->save();
        Http::fake(['*' => $this->answer()]);

        $this->scan()->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/models/test-model:generateContent'));
    }

    public function test_the_env_model_is_not_asked_twice_when_it_is_also_the_chosen_one(): void
    {
        config(['services.gemini.model' => 'gemma-4-31b-it']);
        AiSetting::current()->fill(['scan_models' => ['gemma-4-31b-it']])->save();
        Http::fake(['*' => $this->usedUp()]);

        $this->scan()->assertStatus(503);
        Http::assertSentCount(1);
    }

    public function test_connection_failure_asks_staff_to_type_the_number(): void
    {
        Http::fake(fn () => throw new ConnectionException('blocked'));

        $this->scan()->assertStatus(503);
    }

    private const BIRTH = [
        'number' => '20151234567890123',
        'date_of_birth' => '12/08/2015',
        'gender' => '2',
        'name_en' => 'Ayesha Rahman',
        'name_bn' => 'আয়েশা রহমান',
        'father_name' => 'Md. Karim Rahman',
        'mother_name' => 'Salma Begum',
        'permanent_address' => 'House 12/A, Lake Road, Savar, Dhaka',
    ];

    private function fakeBirthCertificate(array $changes = []): void
    {
        $answer = [];
        foreach ($changes + self::BIRTH as $key => $value) {
            $answer += [$key . '_legible' => true, $key => $value];
        }
        $this->fakeAnswer(json_encode($answer));
    }

    public function test_it_reads_a_birth_certificate_pdf(): void
    {
        $this->fakeBirthCertificate(['gender' => 'Female', 'number' => '2015 1234567890123', 'date_of_birth' => '১২/০৮/২০১৫']);
        $pdf = UploadedFile::fake()->createWithContent('birth.pdf', "%PDF-1.4\n%%EOF");

        $this->scan($pdf)->assertOk()->assertExactJson(self::BIRTH);

        Http::assertSent(fn (Request $request) => $request['contents'][0]['parts'][0]['inlineData']['mimeType'] === 'application/pdf'
            && str_contains($request['contents'][0]['parts'][1]['text'], 'birth registration')
            && array_slice($request['generationConfig']['responseSchema']['propertyOrdering'], 0, 2) === ['number_legible', 'number']);
    }

    public static function doubtfulBirthDetails(): array
    {
        return [
            'short number' => [['number' => '1234567890'], ['number']],
            'year does not match the number' => [['date_of_birth' => '12/08/2016'], ['number', 'date_of_birth']],
            'other sex' => [['gender' => 'Other'], ['gender']],
            'Bangla birth number misread as English 9' => [['number' => '২০১৫১২৩৪৫৬9৮৯০১২৩'], ['number']],
            'impossible date' => [['date_of_birth' => '31/02/2015'], ['date_of_birth']],
            'future date' => [['date_of_birth' => '01/01/2099'], ['date_of_birth']],
            'Bangla where English is asked' => [['father_name' => 'করিম', 'permanent_address' => 'সাভার, ঢাকা'], ['father_name', 'permanent_address']],
            'English where Bangla is asked' => [['name_bn' => 'Ayesha'], ['name_bn']],
        ];
    }

    #[DataProvider('doubtfulBirthDetails')]
    public function test_it_leaves_out_doubtful_birth_details(array $changes, array $leftOut): void
    {
        $this->fakeBirthCertificate($changes + ['gender' => 'মহিলা']);

        $this->scan()->assertOk()->assertExactJson(array_diff_key(self::BIRTH, array_flip($leftOut)));
    }

    public function test_other_files_and_types_are_not_sent(): void
    {
        Http::fake();

        $this->scan(UploadedFile::fake()->create('birth.docx', 10, 'application/msword'))->assertJsonValidationErrors('file');
        $this->scan(UploadedFile::fake()->create('birth.pdf', 2049, 'application/pdf'))->assertJsonValidationErrors('file');
        $this->scan(type: 'passport')->assertJsonValidationErrors('type');
        $this->scan(type: 'nid')->assertJsonValidationErrors('type');
        Http::assertNothingSent();
    }

    public function test_staff_without_a_student_permission_cannot_scan(): void
    {
        Http::fake();
        $this->user = User::factory()->create();

        $this->scan()->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_uploads_are_read_only_with_an_api_key(): void
    {
        $this->actingAs($this->user)->get(route('students.admission'))
            ->assertOk()
            ->assertSee('data-scan-type="birth_certificate" data-scan-fields="', false)
            ->assertDontSee('data-scan-type="nid"', false)
            ->assertSee('Google Gemini')
            ->assertDontSee('test-key');

        config(['services.gemini.key' => null]);

        $this->get(route('students.admission'))->assertOk()->assertDontSee('data-scan-fields="', false)->assertDontSee('Google Gemini');
        $this->scan()->assertNotFound();
    }
}
