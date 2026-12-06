<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\AdmissionExam;
use App\Models\AdmissionFormSale;
use App\Models\HandCash;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\JournalEntry;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionFormSaleTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;
    private SchoolClass $class;
    private HandCash $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = AcademicSession::create(['name_bn' => '2027', 'name_en' => '2027', 'status' => 1]);
        $this->class = SchoolClass::create(['name_bn' => 'Two', 'name_en' => 'Two', 'status' => 1, 'order' => 5]);
        AdmissionExam::create(['name' => 'Admission Test 2027', 'academic_session_id' => $this->session->id, 'exam_date' => '2026-12-15', 'form_fee' => 500, 'status' => true]);
        $this->cash = HandCash::create(['label' => 'Main Cash Box', 'opening_amount' => 0, 'opening_date' => now()->toDateString(), 'is_active' => true]);
    }

    public function test_selling_a_form_records_the_sale_income_transaction_and_journal(): void
    {
        $this->mapAccounts();

        $this->actingAs($this->admin())
            ->post(route('admissions.form-sales.store'), [
                'school_class_id' => $this->class->id,
                'buyer_name' => 'Rokeya Begum',
                'buyer_phone' => '01711-223344',
                'discount_amount' => 100,
            ])
            ->assertRedirect(route('admissions.form-sales', ['academic_session_id' => $this->session->id]))
            ->assertSessionHas('sold_sale_id');

        $sale = AdmissionFormSale::sole();
        $this->assertSame('FS-27-0001', $sale->form_number);
        $this->assertSame($this->class->id, $sale->school_class_id);
        $this->assertSame(500.0, (float) $sale->gross_amount);
        $this->assertSame(100.0, (float) $sale->discount_amount);
        $this->assertSame(400.0, (float) $sale->amount);

        $income = Income::sole();
        $this->assertSame($income->id, $sale->income_id);
        $this->assertSame('Admission form sale - FS-27-0001', $income->title);
        $this->assertSame(400.0, (float) $income->amount);
        $this->assertSame('admission-form', $income->category->slug);
        $this->assertSame(HandCash::class, $income->account_type);
        $this->assertSame($this->cash->id, (int) $income->account_id);
        $this->assertSame(1, Transaction::where('transactionable_id', $income->id)->count());
        $this->assertSame(1, JournalEntry::where('source_type', Income::class)->where('source_id', $income->id)->count());
    }

    public function test_form_numbers_run_in_sequence_within_a_session(): void
    {
        $admin = $this->admin();
        foreach (range(1, 3) as $ignored) {
            $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id])->assertSessionHasNoErrors();
        }

        $this->assertSame(['FS-27-0001', 'FS-27-0002', 'FS-27-0003'], AdmissionFormSale::orderBy('id')->pluck('form_number')->all());
    }

    public function test_class_is_required_and_discount_cannot_exceed_the_fee(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admissions.form-sales.store'), ['discount_amount' => 600])
            ->assertSessionHasErrors(['school_class_id', 'discount_amount']);

        $this->assertSame(0, AdmissionFormSale::count());
        $this->assertSame(0, Income::count());
    }

    public function test_selling_without_an_active_exam_or_hand_cash_is_refused(): void
    {
        $this->cash->update(['is_active' => false]);
        $this->actingAs($this->admin())
            ->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id])
            ->assertSessionHasErrors(['sale']);

        AdmissionExam::query()->update(['status' => false]);
        $this->cash->update(['is_active' => true]);
        $this->actingAs($this->admin())
            ->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id])
            ->assertSessionHasErrors(['sale']);

        $this->assertSame(0, AdmissionFormSale::count());
        $this->assertSame(0, Income::count());
    }

    public function test_cancelling_a_sale_reverses_its_income_and_keeps_the_number(): void
    {
        $this->mapAccounts();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id]);
        $sale = AdmissionFormSale::sole();

        $this->actingAs($admin)
            ->post(route('admissions.form-sales.cancel', $sale), ['cancel_reason' => 'Wrong class chosen'])
            ->assertSessionHasNoErrors();

        $sale->refresh();
        $this->assertTrue($sale->isCancelled());
        $this->assertSame('Wrong class chosen', $sale->cancel_reason);
        $this->assertSame('FS-27-0001', $sale->form_number);
        $this->assertSame(0, Income::count());
        $this->assertSame(1, Income::withTrashed()->count());
        $this->assertSame(0, Transaction::count());
        $this->assertSame(2, JournalEntry::count(), 'The original entry stays and a mirror entry is added.');

        // The next sale takes the next number; cancelled numbers are not reused.
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id]);
        $this->assertSame('FS-27-0002', AdmissionFormSale::latest('id')->value('form_number'));
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id]);
        $sale = AdmissionFormSale::sole();

        $this->actingAs($admin)->post(route('admissions.form-sales.cancel', $sale), [])->assertSessionHasErrors('cancel_reason');
        $this->assertFalse($sale->fresh()->isCancelled());
    }

    public function test_list_shows_counts_by_class_and_leaves_out_cancelled_sales(): void
    {
        $other = SchoolClass::create(['name_bn' => 'Play', 'name_en' => 'Play', 'status' => 1, 'order' => 1]);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id]);
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id, 'discount_amount' => 50]);
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $other->id]);
        $this->actingAs($admin)->post(route('admissions.form-sales.cancel', AdmissionFormSale::where('school_class_id', $other->id)->sole()), ['cancel_reason' => 'Duplicate']);

        $this->actingAs($admin)->get(route('admissions.form-sales'))
            ->assertOk()
            ->assertViewHas('soldCount', 2)
            ->assertViewHas('collected', 950.0)
            ->assertViewHas('byClass', fn ($byClass) => $byClass->all() === [$this->class->id => 2])
            ->assertSee('FS-27-0003')
            ->assertSee('Cancelled')
            ->assertSee('Sell form');
    }

    public function test_receipt_is_a_pdf(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id]);

        $this->actingAs($admin)->get(route('admissions.form-sales.receipt', AdmissionFormSale::sole()))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_staff_who_can_view_admissions_but_not_sell_cannot_sell_or_cancel(): void
    {
        $role = Role::create(['name' => 'Admissions Viewer']);
        $role->permissions()->attach(Permission::create(['name' => 'view_admission_management', 'display_name' => 'View Admission Management']));
        $viewer = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($viewer)->get(route('admissions.form-sales'))->assertOk()->assertDontSee('Sell form');
        $this->actingAs($viewer)->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id])->assertForbidden();

        $this->actingAs($this->admin())->post(route('admissions.form-sales.store'), ['school_class_id' => $this->class->id]);
        $this->actingAs($viewer)->post(route('admissions.form-sales.cancel', AdmissionFormSale::sole()), ['cancel_reason' => 'x'])->assertForbidden();
        $this->assertFalse(AdmissionFormSale::sole()->isCancelled());
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    /** Ledger accounts for Hand Cash and the Admission Form category, so journal entries post. */
    private function mapAccounts(): void
    {
        $category = IncomeCategory::firstOrCreate(['slug' => 'admission-form'], ['name' => 'Admission Form', 'is_active' => true]);
        Account::create(['name' => 'Main Cash Box', 'type' => 'asset', 'reference_type' => HandCash::class, 'reference_id' => $this->cash->id]);
        Account::create(['name' => 'Admission Form', 'type' => 'income', 'reference_type' => IncomeCategory::class, 'reference_id' => $category->id]);
    }
}
