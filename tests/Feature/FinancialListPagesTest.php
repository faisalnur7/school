<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\Shareholder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialListPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
    }

    private function txn(Shareholder $shareholder, string $type, float $amount): Transaction
    {
        static $n = 0;
        $n++;

        return Transaction::create([
            'reference_no' => 'TXN-TEST-' . $n,
            'type' => $type,
            'shareholder_id' => $shareholder->id,
            'transactionable_type' => Shareholder::class,
            'transactionable_id' => $shareholder->id,
            'amount' => $amount,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'description' => ucfirst($type) . ' entry ' . $n,
        ]);
    }

    public function test_list_pages_render_in_the_compact_layout(): void
    {
        foreach ([
            route('incomes.index'),
            route('expenses.index'),
            route('expense-categories.index'),
            route('income-categories.index'),
            route('shareholders.index'),
            route('shareholders.create'),
            route('shareholders.contribution'),
            route('shareholder-transactions.index', ['type' => 'capital']),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)
                ->assertOk()
                ->assertSee('ds-crumb', false)
                ->assertDontSee('bg-gradient-to-br', false);
        }
    }

    public function test_capital_tab_lists_only_capital_and_counts_every_type(): void
    {
        $alice = Shareholder::create(['name' => 'Alice Investor']);
        $bob = Shareholder::create(['name' => 'Bob Partner']);
        $this->txn($alice, 'capital', 5000);
        $this->txn($bob, 'capital', 3000);
        $this->txn($alice, 'withdrawal', 1000);

        $response = $this->actingAs($this->admin)->get(route('shareholder-transactions.index', ['type' => 'capital']));

        $response->assertOk()
            ->assertViewHas('type', 'capital')
            ->assertViewHas('tabCounts', fn ($counts) => $counts['all'] === 3 && $counts['capital'] === 2 && $counts['withdrawal'] === 1)
            ->assertViewHas('totalCapital', 8000.0)
            ->assertViewHas('totalWithdrawal', 1000.0)
            ->assertSee('Capital entry 1')
            ->assertDontSee('Withdrawal entry 3');

        // An unknown type falls back to all, and the shareholder filter narrows the counts.
        $this->actingAs($this->admin)
            ->get(route('shareholder-transactions.index', ['type' => 'bogus', 'shareholder_id' => $alice->id]))
            ->assertOk()
            ->assertViewHas('type', 'all')
            ->assertViewHas('tabCounts', fn ($counts) => $counts['all'] === 2 && $counts['capital'] === 1);
    }

    public function test_shareholders_list_shows_totals_and_net_balance(): void
    {
        $alice = Shareholder::create(['name' => 'Alice Investor', 'phone' => '01700000001']);
        $this->txn($alice, 'capital', 5000);
        $this->txn($alice, 'withdrawal', 1250);

        $this->actingAs($this->admin)->get(route('shareholders.index'))
            ->assertOk()
            ->assertViewHas('totalCapital', 5000.0)
            ->assertViewHas('totalWithdrawal', 1250.0)
            ->assertSee('Alice Investor')
            ->assertSee('3,750.00');
    }

    public function test_editing_a_shareholder_saves(): void
    {
        $shareholder = Shareholder::create(['name' => 'Old Name']);

        $this->actingAs($this->admin)->get(route('shareholders.edit', $shareholder))
            ->assertOk()
            ->assertSee('name="_method" value="PUT"', false);

        $this->actingAs($this->admin)
            ->put(route('shareholders.update', $shareholder), ['name' => 'New Name', 'phone' => '01800000000'])
            ->assertRedirect(route('shareholders.index'));

        $this->assertSame('New Name', $shareholder->fresh()->name);
    }

    public function test_expense_categories_show_active_count(): void
    {
        ExpenseCategory::create(['name' => 'Electricity', 'slug' => 'electricity', 'is_active' => true]);
        ExpenseCategory::create(['name' => 'Old Rent', 'slug' => 'old-rent', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route('expense-categories.index'))
            ->assertOk()
            ->assertViewHas('activeCount', 1)
            ->assertSee('Electricity')
            ->assertSee('Inactive');
    }
}
