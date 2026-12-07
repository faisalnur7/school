<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\FreeStudentship;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Database\Seeders\MobileAppFeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentAppFeeWaiverTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Fee $paid;
    private Fee $pending;
    private Fee $partial;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('db:seed', ['--class' => MobileAppFeatureSeeder::class, '--quiet' => true]);

        $session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'Nine', 'name_en' => 'Nine', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        $student = Student::create(['student_cid' => '0383', 'full_name_en' => 'Waiver Student', 'status' => 1]);
        $academic = StudentAcademicInformation::create([
            'student_id' => $student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => true,
            'academic_status' => 'active',
        ]);
        $this->user = User::factory()->create(['student_id' => $student->id, 'is_active' => true]);

        $tuition = FeeCategory::create(['name' => 'Tuition Fee', 'name_en' => 'Tuition Fee']);
        $feeSet = FeeSet::create(['name' => 'Tuition Fee - Nine', 'academic_session_id' => $session->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $feeSet->id, 'fee_category_id' => $tuition->id, 'amount' => 2560]);

        FreeStudentship::create([
            'student_id' => $student->id,
            'student_academic_information_id' => $academic->id,
            'name' => 'Tuition Fee Free Studentship 2026',
            'type' => 'fixed',
            'amount' => 1560,
            'academic_session_id' => $session->id,
            'fee_category_id' => $tuition->id,
            'status' => 'active',
        ]);

        $fee = fn (float $paid, string $status) => Fee::create([
            'student_id' => $student->id,
            'fee_set_id' => $feeSet->id,
            'amount' => 2560,
            'paid_amount' => $paid,
            'due_date' => now()->startOfMonth()->toDateString(),
            'status' => $status,
            'is_active' => true,
        ]);
        $this->paid = $fee(1000, 'paid');
        $this->pending = $fee(0, 'pending');
        $this->partial = $fee(500, 'partial');

        Sanctum::actingAs($this->user, ['student']);
    }

    public function test_fees_take_the_free_studentship_off_what_is_due(): void
    {
        $response = $this->getJson('/api/v1/student/fees')->assertOk();

        $fees = collect($response->json('fees'))->keyBy('id');
        $this->assertEqualsWithDelta(0, $fees[$this->paid->id]['due_amount'], 0.001);
        $this->assertEqualsWithDelta(1000, $fees[$this->pending->id]['due_amount'], 0.001);
        $this->assertEqualsWithDelta(500, $fees[$this->partial->id]['due_amount'], 0.001);
        $this->assertEqualsWithDelta(1560, $fees[$this->pending->id]['discount'], 0.001);

        $this->assertEqualsWithDelta(3000, $response->json('summary.total'), 0.001);
        $this->assertEqualsWithDelta(1500, $response->json('summary.paid'), 0.001);
        $this->assertEqualsWithDelta(1500, $response->json('summary.due'), 0.001);

        $payable = collect($response->json('payment_request_fees'))->pluck('id');
        $this->assertFalse($payable->contains($this->paid->id));
        $this->assertTrue($payable->contains($this->pending->id));
    }

    public function test_dashboard_fee_due_takes_the_free_studentship_off(): void
    {
        $this->getJson('/api/v1/student/dashboard')
            ->assertOk()
            ->assertJsonPath('summary.fee_due', 1500);
    }

    public function test_payment_request_asks_for_the_amount_after_the_free_studentship(): void
    {
        $this->postJson('/api/v1/student/payment-requests', [
            'fees' => [['fee_id' => $this->pending->id]],
        ])
            ->assertCreated()
            ->assertJsonPath('total_amount', 1000)
            ->assertJsonPath('items.0.requested_amount', 1000);
    }
}
