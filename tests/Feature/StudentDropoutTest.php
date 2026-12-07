<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\DropoutReason;
use App\Models\Fee;
use App\Models\FeeSet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;
use App\Models\User;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDropoutTest extends TestCase
{
    use RefreshDatabase;

    private StudentAcademicInformation $enrolment;
    private FeeSet $feeSet;
    private int $reasonId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
        $this->reasonId = DropoutReason::where('name', 'Poverty')->value('id');

        $session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'Three', 'name_en' => 'Three', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $student = Student::create(['full_name_en' => 'Rahim Uddin', 'student_cid' => 'STD-0412', 'status' => 1]);
        $this->enrolment = StudentAcademicInformation::create([
            'student_id' => $student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'roll' => '12',
            'academic_status' => 'active',
            'promotion_status' => 'new_admission',
            'is_current' => true,
        ]);
        $this->feeSet = FeeSet::create(['name' => 'Monthly', 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'frequency' => 'monthly']);
    }

    public function test_dropout_keeps_dues_up_to_the_date_and_switches_off_later_unpaid_fees(): void
    {
        $august = $this->fee('2026-08-10');
        $september = $this->fee('2026-09-10');
        $october = $this->fee('2026-10-10');
        $novemberPartlyPaid = $this->fee('2026-11-10', ['paid_amount' => 200, 'status' => 'partial']);
        $decemberPaid = $this->fee('2026-12-10', ['paid_amount' => 1200, 'status' => 'paid']);

        $this->actingAs($this->admin())
            ->post(route('students.checkout.store', $this->enrolment->id), [
                'checkout_type' => 'dropout',
                'dropout_reason_id' => $this->reasonId,
                'checkout_date' => '2026-09-15',
                'last_attended_date' => '2026-08-21',
                'notes' => 'Absent since 21 Aug. Guardian not reachable.',
            ])
            ->assertRedirect(route('students.checkout'))
            ->assertSessionHasNoErrors();

        $this->assertTrue($august->fresh()->is_active, 'Dues before the dropout date stay owed.');
        $this->assertTrue($september->fresh()->is_active);
        $this->assertFalse($october->fresh()->is_active, 'Unpaid fees due after the dropout date are switched off.');
        $this->assertTrue($novemberPartlyPaid->fresh()->is_active, 'Partly paid fees are left alone.');
        $this->assertTrue($decemberPaid->fresh()->is_active);

        $enrolment = $this->enrolment->fresh();
        $this->assertSame('dropout', $enrolment->academic_status);
        $this->assertFalse($enrolment->is_current);
        $this->assertSame('2026-09-15', $enrolment->checkout_date->toDateString());
        $this->assertSame(0, (int) $enrolment->student->status);

        $log = StudentStatusLog::sole();
        $this->assertSame('checkout', $log->action);
        $this->assertSame('dropout', $log->status);
        $this->assertSame('2026-08-21', $log->last_attended_date->toDateString());
        $this->assertSame([$october->id], $log->fee_ids);
    }

    public function test_dropout_is_not_blocked_by_unpaid_dues_but_needs_a_reason(): void
    {
        $this->fee('2026-08-10');

        $this->actingAs($this->admin())
            ->post(route('students.checkout.store', $this->enrolment->id), ['checkout_type' => 'dropout', 'checkout_date' => '2026-09-15', 'notes' => 'Stopped coming'])
            ->assertSessionHasErrors(['dropout_reason_id' => 'Choose why the student dropped out.']);
        $this->assertSame('active', $this->enrolment->fresh()->academic_status);

        $this->actingAs($this->admin())
            ->post(route('students.checkout.store', $this->enrolment->id), ['checkout_type' => 'dropout', 'checkout_date' => '2026-09-15', 'dropout_reason_id' => $this->reasonId])
            ->assertSessionHasNoErrors();
        $this->assertSame('dropout', $this->enrolment->fresh()->academic_status);

        $log = StudentStatusLog::where('action', 'checkout')->firstOrFail();
        $this->assertSame($this->reasonId, $log->dropout_reason_id);
        $this->assertNull($log->reason);
    }

    public function test_dropout_reason_must_be_from_the_list(): void
    {
        $this->actingAs($this->admin())
            ->post(route('students.checkout.store', $this->enrolment->id), ['checkout_type' => 'dropout', 'checkout_date' => '2026-09-15', 'dropout_reason_id' => 9999])
            ->assertSessionHasErrors('dropout_reason_id');
    }

    public function test_transfer_does_not_need_a_dropout_reason(): void
    {
        $this->actingAs($this->admin())
            ->post(route('students.checkout.store', $this->enrolment->id), ['checkout_type' => 'transferred', 'checkout_date' => '2026-09-15'])
            ->assertSessionHasNoErrors();

        $this->assertSame('transferred', $this->enrolment->fresh()->academic_status);
        $this->assertNull(StudentStatusLog::where('action', 'checkout')->value('dropout_reason_id'));
    }

    public function test_last_day_attended_cannot_be_after_the_dropout_date(): void
    {
        $this->actingAs($this->admin())
            ->post(route('students.checkout.store', $this->enrolment->id), [
                'checkout_type' => 'dropout', 'dropout_reason_id' => $this->reasonId, 'checkout_date' => '2026-09-15', 'last_attended_date' => '2026-09-20', 'notes' => 'x',
            ])
            ->assertSessionHasErrors('last_attended_date');
    }

    public function test_other_checkout_types_still_require_dues_to_be_cleared_and_are_logged(): void
    {
        $this->fee('2026-08-10');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('students.checkout.store', $this->enrolment->id), ['checkout_type' => 'transferred', 'checkout_date' => '2026-09-15'])
            ->assertSessionHasErrors('checkout_type');

        $this->actingAs($admin)
            ->post(route('students.checkout.store', $this->enrolment->id), ['checkout_type' => 'transferred', 'checkout_date' => '2026-09-15', 'immediate_checkout' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame('transferred', $this->enrolment->fresh()->academic_status);
        $this->assertSame('transferred', StudentStatusLog::sole()->status);
    }

    public function test_restoring_a_dropout_switches_the_same_fees_back_on_and_logs_it(): void
    {
        $october = $this->fee('2026-10-10');
        $otherInactive = $this->fee('2026-11-10', ['is_active' => 0]);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('students.checkout.store', $this->enrolment->id), [
            'checkout_type' => 'dropout', 'dropout_reason_id' => $this->reasonId, 'checkout_date' => '2026-09-15', 'notes' => 'Stopped coming',
        ]);
        $this->assertFalse($october->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('students.checked-out.restore', $this->enrolment->id))
            ->assertRedirect(route('students.checked-out'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, '1 fee(s) switched off at dropout were switched back on'));

        $this->assertTrue($october->fresh()->is_active);
        $this->assertFalse($otherInactive->fresh()->is_active, 'Fees switched off for other reasons stay off.');
        $enrolment = $this->enrolment->fresh();
        $this->assertSame('active', $enrolment->academic_status);
        $this->assertTrue($enrolment->is_current);
        $this->assertSame(1, (int) $enrolment->student->status);
        $this->assertSame(['checkout', 'restore'], StudentStatusLog::orderBy('id')->pluck('action')->all());
    }

    public function test_checked_out_list_filters_dropouts_and_history_shows_the_timeline(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('students.checkout.store', $this->enrolment->id), [
            'checkout_type' => 'dropout', 'dropout_reason_id' => $this->reasonId, 'checkout_date' => '2026-09-15', 'last_attended_date' => '2026-08-21', 'notes' => 'Guardian not reachable',
        ]);

        $this->actingAs($admin)->get(route('students.checked-out', ['status' => 'dropout']))
            ->assertOk()
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts['dropout'] === 1)
            ->assertSee('Rahim Uddin')
            ->assertSee('Last attended 21 Aug 2026');
        $this->actingAs($admin)->get(route('students.checked-out', ['status' => 'transferred']))
            ->assertOk()
            ->assertDontSee('Rahim Uddin');

        $this->actingAs($admin)->get(route('students.history.show', $this->enrolment->student_id))
            ->assertOk()
            ->assertSee('Status history')
            ->assertSee('Guardian not reachable')
            ->assertSee('Poverty');
    }

    public function test_checkout_page_offers_dropout_and_opens_it_from_the_profile_link(): void
    {
        $this->actingAs($this->admin())
            ->get(route('students.checkout', ['student_cid' => 'STD-0412', 'type' => 'dropout']))
            ->assertOk()
            ->assertSee('Dropout (not attending)')
            ->assertSee('<option value="dropout" selected', false)
            ->assertSee('name="dropout_reason_id"', false)
            ->assertSee('Marriage');

        $this->actingAs($this->admin())
            ->get(route('students.show', $this->enrolment->student_id))
            ->assertOk()
            ->assertSee('Mark as dropout');
    }

    private function fee(string $dueDate, array $attributes = []): Fee
    {
        return Fee::create(array_merge([
            'student_id' => $this->enrolment->student_id,
            'fee_set_id' => $this->feeSet->id,
            'amount' => 1200,
            'paid_amount' => 0,
            'due_date' => $dueDate,
            'status' => 'pending',
            'is_active' => 1,
        ], $attributes));
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }
}
