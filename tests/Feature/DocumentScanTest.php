<?php

namespace Tests\Feature;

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

    private function scan(?UploadedFile $file = null, string $type = 'nid'): TestResponse
    {
        return $this->actingAs($this->user)->postJson(route('students.scan-document'), [
            'type' => $type,
            'file' => $file ?? UploadedFile::fake()->image('nid.jpg'),
        ]);
    }

    public static function readableNumbers(): array
    {
        return [
            'smart card' => ['1234567890', '1234567890'],
            'spaces' => ['123 456 7890', '1234567890'],
            'old card' => ['1234567890123', '1234567890123'],
            'old card with year' => ['19801234567890123', '19801234567890123'],
            'Bangla digits' => ['১২৩৪৫৬৭৮৯০', '1234567890'],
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
            'unclear card' => ['{"number_legible":true,"number":""}'],
            'wrong length' => ['{"number_legible":true,"number":"12345678901"}'],
            'letters' => ['{"number_legible":true,"number":"12345678XX"}'],
            'not a string' => ['{"number_legible":true,"number":null}'],
            'guessed from a blurred photo' => ['{"number_legible":false,"number":"1234567890"}'],
            'legibility not stated' => ['{"number":"1234567890"}'],
            'not JSON' => ['Sorry'],
        ];
    }

    #[DataProvider('unreadableAnswers')]
    public function test_it_never_returns_a_doubtful_number(string $answer): void
    {
        $this->fakeAnswer($answer);

        $this->scan()->assertUnprocessable()->assertJsonMissingPath('number');
    }

    public static function nameAnswers(): array
    {
        $number = ['number' => '1234567890'];

        return [
            'name and number' => [['number_legible' => true, 'number' => '1234567890', 'name_legible' => true, 'name' => " MD. ABDUL  KARIM "], ['name' => 'MD. ABDUL KARIM'] + $number],
            'number unclear' => [['number_legible' => false, 'number' => '1234567890', 'name_legible' => true, 'name' => 'Salma Begum'], ['name' => 'Salma Begum']],
            'name unclear' => [['number_legible' => true, 'number' => '1234567890', 'name_legible' => false, 'name' => 'Salma Begum'], $number],
            'name in Bangla' => [['number_legible' => true, 'number' => '1234567890', 'name_legible' => true, 'name' => 'সালমা'], $number],
            'not a name' => [['number_legible' => true, 'number' => '1234567890', 'name_legible' => true, 'name' => '<b>12 Mar 1984</b>'], $number],
        ];
    }

    #[DataProvider('nameAnswers')]
    public function test_it_reads_the_name_and_number_independently(array $answer, array $expected): void
    {
        $this->fakeAnswer(json_encode($answer));

        $this->scan()->assertOk()->assertExactJson($expected);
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

    public function test_it_tries_again_once_when_gemini_is_overloaded(): void
    {
        Sleep::fake();
        $overloaded = Http::response(['error' => ['status' => 'UNAVAILABLE']], 503);
        $answer = Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"number_legible":true,"number":"1234567890"}']]]]]]);
        Http::fakeSequence()->pushResponse($overloaded)->pushResponse($answer)->pushResponse($overloaded)->pushResponse($overloaded);

        $this->scan()->assertOk()->assertExactJson(['number' => '1234567890']);
        $this->scan()->assertStatus(503);
        Http::assertSentCount(4);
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

        $this->scan($pdf, 'birth_certificate')->assertOk()->assertExactJson(self::BIRTH);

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

        $this->scan(type: 'birth_certificate')->assertOk()->assertExactJson(array_diff_key(self::BIRTH, array_flip($leftOut)));
    }

    public function test_other_files_and_types_are_not_sent(): void
    {
        Http::fake();

        $this->scan(UploadedFile::fake()->create('nid.docx', 10, 'application/msword'))->assertJsonValidationErrors('file');
        $this->scan(UploadedFile::fake()->create('nid.pdf', 2049, 'application/pdf'))->assertJsonValidationErrors('file');
        $this->scan(type: 'passport')->assertJsonValidationErrors('type');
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
            ->assertSee(e('"number":["father_nid_number"'), false)
            ->assertSee(e('"number":["mother_nid_number"'), false)
            ->assertSee('Google Gemini')
            ->assertDontSee('test-key');

        config(['services.gemini.key' => null]);

        $this->get(route('students.admission'))->assertOk()->assertDontSee('data-scan-fields="', false)->assertDontSee('Google Gemini');
        $this->scan()->assertNotFound();
    }
}
