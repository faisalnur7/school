<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeSet;
use App\Models\FeeSetItem;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\Transport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportFeeSaveTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AcademicSession $session;
    private Student $student;
    private FeeSet $tuitionSet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);
        $this->session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $class = SchoolClass::create(['name_bn' => 'Nine', 'name_en' => 'Nine', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_bn' => 'A', 'name_en' => 'A']);
        $this->student = Student::create(['student_cid' => '0383', 'full_name_en' => 'Transport Student', 'status' => 1]);
        StudentAcademicInformation::create([
            'student_id' => $this->student->id,
            'academic_session_id' => $this->session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'is_current' => true,
            'academic_status' => 'active',
        ]);
        FeeCategory::create(['name' => 'Transport Fee', 'name_en' => 'Transport Fee', 'status' => 1, 'is_transport' => 1]);

        // A monthly tuition set for the same class, which the transport edit must not touch.
        $tuition = FeeCategory::create(['name' => 'Tuition Fee', 'name_en' => 'Tuition Fee', 'status' => 1]);
        $this->tuitionSet = FeeSet::create(['name' => 'Tuition Fee - Nine', 'academic_session_id' => $this->session->id, 'school_class_id' => $class->id, 'frequency' => 'monthly']);
        FeeSetItem::create(['fee_set_id' => $this->tuitionSet->id, 'fee_category_id' => $tuition->id, 'amount' => 2560]);
        Fee::create(['student_id' => $this->student->id, 'fee_set_id' => $this->tuitionSet->id, 'amount' => 2560, 'paid_amount' => 0, 'due_date' => '2026-01-31', 'status' => 'pending', 'is_active' => true]);
    }

    public function test_saving_transport_again_keeps_paid_months_and_updates_unpaid_ones(): void
    {
        $this->saveBulk(800);
        $months = $this->transportFees();
        $this->assertCount(12, $months);

        $months[0]->update(['paid_amount' => 800, 'status' => 'paid']);
        $months[1]->update(['paid_amount' => 400, 'status' => 'partial']);

        $this->saveBulk(900);
        $months = $this->transportFees();

        $this->assertSame(['paid', '800.00'], [$months[0]->status, $months[0]->amount]);
        $this->assertSame(['partial', '800.00'], [$months[1]->status, $months[1]->amount]);
        $this->assertSame(['pending', '900.00'], [$months[2]->status, $months[2]->amount]);
        $this->assertCount(12, $months);
    }

    public function test_editing_one_transport_changes_only_its_unpaid_transport_months(): void
    {
        $this->saveBulk(800);
        $months = $this->transportFees();
        $months[0]->update(['paid_amount' => 800, 'status' => 'paid']);
        $months[1]->update(['paid_amount' => 400, 'status' => 'partial']);
        $transport = Transport::where('student_id', $this->student->id)->firstOrFail();

        $this->actingAs($this->user)
            ->put(route('transports.update', $transport), ['amount' => 1000, 'status' => 'active'])
            ->assertRedirect();

        $months = $this->transportFees();
        $this->assertSame(['paid', '800.00'], [$months[0]->status, $months[0]->amount]);
        $this->assertSame(['partial', '800.00'], [$months[1]->status, $months[1]->amount]);
        $this->assertSame('1000.00', $months[2]->amount);

        $tuitionFee = Fee::where('fee_set_id', $this->tuitionSet->id)->first();
        $this->assertSame('2560.00', $tuitionFee->amount);
    }

    public function test_data_fix_restores_statuses_of_paid_transport_months(): void
    {
        $this->saveBulk(800);
        $months = $this->transportFees();
        // What the old save left behind: paid months marked pending.
        $months[0]->update(['paid_amount' => 800, 'status' => 'pending']);
        $months[1]->update(['paid_amount' => 400, 'status' => 'pending']);

        $migration = require database_path('migrations/2026_12_06_000006_fix_transport_fee_statuses.php');
        $migration->up();

        $months = $this->transportFees();
        $this->assertSame('paid', $months[0]->status);
        $this->assertSame('partial', $months[1]->status);
        $this->assertSame('pending', $months[2]->status);
    }

    private function saveBulk(float $amount): void
    {
        $this->actingAs($this->user)
            ->postJson(route('transports.store-bulk'), [
                'academic_session_id' => $this->session->id,
                'transports' => [['student_id' => $this->student->id, 'amount' => $amount, 'status' => 'active']],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    private function transportFees()
    {
        return Fee::where('student_id', $this->student->id)
            ->where('fee_set_id', '!=', $this->tuitionSet->id)
            ->orderBy('due_date')
            ->get()
            ->values();
    }
}
