<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\EducationalQualification;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class HrPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Designation $head;
    private Designation $clerk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->head = Designation::create(['name' => 'Head Clerk', 'employee_type' => 'staff', 'hierarchy_level' => 1, 'status' => 'active']);
        $this->clerk = Designation::create(['name' => 'Clerk', 'employee_type' => 'staff', 'hierarchy_level' => 3, 'status' => 'active']);
    }

    private function employee(string $name, Designation $designation, array $extra = []): Employee
    {
        static $n = 0;
        $n++;
        $user = User::factory()->create();

        return Employee::create(array_merge([
            'user_id' => $user->id,
            'employee_id' => 'EMP-T' . str_pad((string) $n, 3, '0', STR_PAD_LEFT),
            'name' => $name,
            'employee_type' => $designation->employee_type,
            'designation_id' => $designation->id,
            'gender' => 'female',
            'joining_date' => '2026-01-05',
            'status' => 'active',
        ], $extra));
    }

    private function pendingLeave(Employee $employee, int $days = 2): LeaveRequest
    {
        return LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type' => 'casual',
            'date_from' => '2026-12-20',
            'date_to' => now()->setDate(2026, 12, 19 + $days)->toDateString(),
            'total_days' => $days,
            'reason' => 'Family event',
            'status' => 'pending',
        ]);
    }

    public function test_hr_list_pages_render_in_compact_style(): void
    {
        $head = $this->employee('Rahima Head', $this->head);
        $clerk = $this->employee('Karim Clerk', $this->clerk, ['status' => 'inactive']);
        Department::create(['name' => 'Office', 'employee_type' => 'staff', 'status' => 'active']);
        LeaveBalance::create(['employee_id' => $head->id, 'leave_type' => 'casual', 'total_leave' => 10, 'used_leave' => 2, 'remaining_leave' => 8]);
        $this->pendingLeave($head);

        foreach ([
            route('hr.employees.index'),
            route('hr.departments.index'),
            route('hr.designations.index'),
            route('hr.leave.index'),
            route('hr.leave.balances'),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)
                ->assertOk()
                ->assertSee('ds-page-header', false)
                ->assertSee('ds-table--compact', false)
                ->assertDontSee('thead-dark', false);
        }

        $this->actingAs($this->admin)->get(route('hr.employees.index', ['status' => 'inactive']))
            ->assertSee('Karim Clerk')
            ->assertDontSee('Rahima Head');

        $this->actingAs($this->admin)->get(route('hr.leave.balances'))
            ->assertSee('2 used');
    }

    public function test_employee_list_filters_by_department_and_keeps_missing_salary_link(): void
    {
        $office = Department::create(['name' => 'Office', 'employee_type' => 'staff', 'status' => 'active']);
        $this->employee('In Office', $this->clerk, ['department_id' => $office->id]);
        $this->employee('Elsewhere', $this->clerk);

        $this->actingAs($this->admin)->get(route('hr.employees.index', ['department_id' => $office->id]))
            ->assertSee('In Office')
            ->assertDontSee('Elsewhere');

        $this->actingAs($this->admin)->get(route('hr.employees.index', ['missing_salary' => 1]))
            ->assertOk()
            ->assertSee('name="missing_salary" value="1"', false);
    }

    public function test_new_employee_id_does_not_reuse_a_number_after_a_delete(): void
    {
        $payload = fn (string $email) => [
            'name' => 'New Clerk',
            'email' => $email,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'employee_type' => 'staff',
            'designation_id' => $this->clerk->id,
            'gender' => 'male',
            'joining_date' => '2026-12-01',
            'payment_method' => 'cash',
        ];

        $this->actingAs($this->admin)->post(route('hr.employees.store'), $payload('a@example.test'))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('hr.employees.store'), $payload('b@example.test'))->assertSessionHasNoErrors();

        $year = now()->year;
        $first = Employee::where('employee_id', "STF-{$year}-001")->firstOrFail();
        $this->actingAs($this->admin)->delete(route('hr.employees.destroy', $first));
        $this->assertDatabaseMissing('employees', ['id' => $first->id]);

        $this->actingAs($this->admin)->post(route('hr.employees.store'), $payload('c@example.test'))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('hr.employees.index'));

        $this->assertDatabaseHas('employees', ['employee_id' => "STF-{$year}-003"]);
    }

    public function test_qualification_document_stays_with_its_row_when_an_earlier_row_is_blank(): void
    {
        $qualification = EducationalQualification::create(['name' => 'Bachelor of Arts', 'abbreviation' => 'BA', 'status' => 'active']);

        $this->actingAs($this->admin)->post(route('hr.employees.store'), [
            'name' => 'Doc Holder',
            'email' => 'doc@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'employee_type' => 'staff',
            'designation_id' => $this->clerk->id,
            'gender' => 'female',
            'joining_date' => '2026-12-01',
            'payment_method' => 'cash',
            'qualifications' => [
                ['qualification_id' => '', 'institution_name' => '', 'passing_year' => '', 'result' => ''],
                [
                    'qualification_id' => $qualification->id,
                    'institution_name' => 'Dhaka College',
                    'document' => UploadedFile::fake()->create('certificate.pdf', 100, 'application/pdf'),
                ],
            ],
        ])->assertSessionHasNoErrors();

        $row = Employee::where('name', 'Doc Holder')->firstOrFail()->qualifications()->firstOrFail();
        $this->assertSame('Dhaka College', $row->institution_name);
        $this->assertSame('certificate.pdf', $row->document_original_name);

        if ($row->document_path && file_exists(public_path($row->document_path))) {
            unlink(public_path($row->document_path));
        }
    }

    public function test_edit_form_keeps_an_inactive_designation_the_employee_holds(): void
    {
        $employee = $this->employee('Old Title', $this->clerk);
        $this->clerk->update(['status' => 'inactive']);

        $this->actingAs($this->admin)->get(route('hr.employees.edit', $employee))
            ->assertOk()
            ->assertSee('value="' . $this->clerk->id . '" data-type="staff" selected', false)
            ->assertSee('Save changes')
            ->assertSee('name="status"', false);
    }

    public function test_leave_can_only_be_approved_once(): void
    {
        $head = $this->employee('Boss', $this->head);
        $clerk = $this->employee('Worker', $this->clerk);
        LeaveBalance::create(['employee_id' => $clerk->id, 'leave_type' => 'casual', 'total_leave' => 10, 'used_leave' => 0, 'remaining_leave' => 10]);
        $leave = $this->pendingLeave($clerk, 2);

        $this->actingAs($this->admin)->patch(route('hr.leave.approve', $leave->id), ['approver_id' => $head->id])
            ->assertSessionHas('success');
        $this->actingAs($this->admin)->patch(route('hr.leave.approve', $leave->id), ['approver_id' => $head->id])
            ->assertSessionHas('error');

        $balance = LeaveBalance::where('employee_id', $clerk->id)->first();
        $this->assertSame(2, (int) $balance->used_leave);
        $this->assertSame(8, (int) $balance->remaining_leave);
    }

    public function test_leave_approval_checks_the_balance_again(): void
    {
        $head = $this->employee('Boss', $this->head);
        $clerk = $this->employee('Worker', $this->clerk);
        LeaveBalance::create(['employee_id' => $clerk->id, 'leave_type' => 'casual', 'total_leave' => 3, 'used_leave' => 0, 'remaining_leave' => 3]);
        $first = $this->pendingLeave($clerk, 2);
        $second = $this->pendingLeave($clerk, 2);

        $this->actingAs($this->admin)->patch(route('hr.leave.approve', $first->id), ['approver_id' => $head->id])->assertSessionHas('success');
        $this->actingAs($this->admin)->patch(route('hr.leave.approve', $second->id), ['approver_id' => $head->id])->assertSessionHas('error');

        $this->assertSame('pending', $second->fresh()->status);
        $this->assertSame(1, (int) LeaveBalance::where('employee_id', $clerk->id)->value('remaining_leave'));
    }

    public function test_rejected_leave_cannot_then_be_approved(): void
    {
        $head = $this->employee('Boss', $this->head);
        $clerk = $this->employee('Worker', $this->clerk);
        LeaveBalance::create(['employee_id' => $clerk->id, 'leave_type' => 'casual', 'total_leave' => 10, 'used_leave' => 0, 'remaining_leave' => 10]);
        $leave = $this->pendingLeave($clerk);

        $this->actingAs($this->admin)->patch(route('hr.leave.reject', $leave->id), ['approver_id' => $head->id, 'rejection_reason' => 'Exams week'])
            ->assertSessionHas('success');
        $this->actingAs($this->admin)->patch(route('hr.leave.approve', $leave->id), ['approver_id' => $head->id])
            ->assertSessionHas('error');

        $this->assertSame('rejected', $leave->fresh()->status);
    }

    public function test_setting_a_balance_keeps_days_already_used(): void
    {
        $clerk = $this->employee('Worker', $this->clerk);
        LeaveBalance::create(['employee_id' => $clerk->id, 'leave_type' => 'casual', 'total_leave' => 10, 'used_leave' => 4, 'remaining_leave' => 6]);

        $this->actingAs($this->admin)->post(route('hr.leave.balances.set'), ['employee_id' => $clerk->id, 'leave_type' => 'casual', 'total_leave' => 12])
            ->assertSessionHas('success');
        $balance = LeaveBalance::where('employee_id', $clerk->id)->first();
        $this->assertSame(4, (int) $balance->used_leave);
        $this->assertSame(8, (int) $balance->remaining_leave);

        $this->actingAs($this->admin)->post(route('hr.leave.balances.set'), ['employee_id' => $clerk->id, 'leave_type' => 'casual', 'total_leave' => 3])
            ->assertSessionHas('error');
        $this->assertSame(12, (int) $balance->fresh()->total_leave);

        $this->actingAs($this->admin)->post(route('hr.leave.balances.set'), ['employee_id' => $clerk->id, 'leave_type' => 'sick', 'total_leave' => 5])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('leave_balances', ['employee_id' => $clerk->id, 'leave_type' => 'sick', 'total_leave' => 5, 'used_leave' => 0, 'remaining_leave' => 5]);
    }

    public function test_departments_and_designations_offer_delete_only_when_empty(): void
    {
        $used = Department::create(['name' => 'Used Dept', 'employee_type' => 'staff', 'status' => 'active']);
        $empty = Department::create(['name' => 'Empty Dept', 'employee_type' => 'staff', 'status' => 'active']);
        $this->employee('Member', $this->clerk, ['department_id' => $used->id]);

        $html = $this->actingAs($this->admin)->get(route('hr.departments.index'))->getContent();
        $this->assertStringContainsString('action="' . route('hr.departments.destroy', $empty) . '"', $html);
        $this->assertStringNotContainsString('action="' . route('hr.departments.destroy', $used) . '"', $html);

        $html = $this->actingAs($this->admin)->get(route('hr.designations.index', ['employee_type' => 'staff']))->getContent();
        $this->assertStringContainsString('action="' . route('hr.designations.destroy', $this->head) . '"', $html);
        $this->assertStringNotContainsString('action="' . route('hr.designations.destroy', $this->clerk) . '"', $html);
        $this->assertStringContainsString('action="' . route('hr.designations.toggle-status', $this->clerk) . '"', $html);
    }
}
