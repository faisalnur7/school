<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Asset;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Accessors that used to run a query per row now use what the list query
 * already loaded, and still give the same answer when nothing was loaded.
 */
class PageQueryCountTest extends TestCase
{
    use RefreshDatabase;

    private function queriesDuring(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_subject_papers_count_uses_with_count(): void
    {
        $parent = Subject::create(['name' => 'Bangla', 'code' => 'BAN']);
        Subject::create(['name' => 'Bangla 1st', 'code' => 'BAN1', 'parent_id' => $parent->id]);
        Subject::create(['name' => 'Bangla 2nd', 'code' => 'BAN2', 'parent_id' => $parent->id]);

        $loaded = Subject::withCount('papers')->findOrFail($parent->id);
        $this->assertSame(0, $this->queriesDuring(fn () => $this->assertSame(2, $loaded->papers_count)));

        $this->assertSame(2, Subject::findOrFail($parent->id)->papers_count);
    }

    public function test_subject_effective_marks_use_loaded_class_configs(): void
    {
        $subject = Subject::create(['name' => 'Math', 'code' => 'MATH', 'creative_marks' => 70, 'mcq_marks' => 30, 'pass_mark' => 33]);
        $classId = DB::table('school_classes')->insertGetId(['name_en' => 'Six', 'name_bn' => 'ষষ্ঠ', 'created_at' => now(), 'updated_at' => now()]);
        $subject->classConfigs()->create([
            'school_class_id' => $classId,
            'creative_marks' => 50, 'mcq_marks' => 25, 'practical_marks' => 25, 'viva_marks' => 0,
            'total_marks' => 100, 'pass_mark' => 40,
        ]);

        $expected = Subject::findOrFail($subject->id)->getEffectiveMarksForClass($classId);
        $this->assertSame(40.0, $expected['pass_mark']);

        $loaded = Subject::with('classConfigs')->findOrFail($subject->id);
        $this->assertSame(0, $this->queriesDuring(fn () => $this->assertSame($expected, $loaded->getEffectiveMarksForClass($classId))));
    }

    public function test_account_balance_from_loaded_totals_matches_queried_balance(): void
    {
        $cash = Account::create(['name' => 'Cash', 'type' => 'asset', 'opening_balance' => 100]);
        $fees = Account::create(['name' => 'Fees', 'type' => 'income']);
        $entryId = DB::table('journal_entries')->insertGetId(['reference_no' => 'JE-1', 'date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('journal_entry_lines')->insert([
            ['journal_entry_id' => $entryId, 'account_id' => $cash->id, 'debit' => 500, 'credit' => 0],
            ['journal_entry_id' => $entryId, 'account_id' => $fees->id, 'debit' => 0, 'credit' => 500],
            ['journal_entry_id' => $entryId, 'account_id' => $cash->id, 'debit' => 0, 'credit' => 120],
        ]);

        $queried = Account::orderBy('id')->get()->map->balance->all();
        $this->assertSame([480.0, 500.0], $queried);

        $withTotals = Account::withJournalTotals()->orderBy('id')->get();
        $this->assertSame(0, $this->queriesDuring(fn () => $this->assertSame($queried, $withTotals->map->balance->all())));

        $withLines = Account::with('journalLines')->orderBy('id')->get();
        $this->assertSame(0, $this->queriesDuring(fn () => $this->assertSame($queried, $withLines->map->balance->all())));
    }

    public function test_account_reference_label_skips_lookup_for_types_without_their_own_label(): void
    {
        $account = Account::create([
            'name' => 'Stationery',
            'type' => 'expense',
            'reference_type' => \App\Models\ExpenseCategory::class,
            'reference_id' => 999,
        ]);

        $this->assertSame(0, $this->queriesDuring(fn () => $this->assertSame('Stationery', $account->reference_label)));
    }

    public function test_asset_quantities_from_loaded_issues_match_queried(): void
    {
        $asset = Asset::create(['name' => 'Projector', 'quantity' => 10, 'status' => 'active']);
        foreach ([[3, 'issued'], [2, 'issued'], [4, 'returned']] as [$qty, $status]) {
            $asset->issues()->create(['issued_to' => 'Room 1', 'issue_date' => now()->toDateString(), 'quantity' => $qty, 'status' => $status]);
        }

        $fresh = Asset::findOrFail($asset->id);
        $this->assertSame([5, 4, 5], [$fresh->issued_quantity, $fresh->returned_quantity, $fresh->available_stock]);

        $loaded = Asset::with('issues')->findOrFail($asset->id);
        $this->assertSame(0, $this->queriesDuring(fn () => $this->assertSame(
            [5, 4, 5],
            [$loaded->issued_quantity, $loaded->returned_quantity, $loaded->available_stock]
        )));
    }

    public function test_search_entries_are_fetched_not_inlined(): void
    {
        $user = $this->grantPermissions(User::factory()->create(['is_super_admin' => false]), 'view_dashboard', 'view_students');

        $page = $this->actingAs($user)->get('/students')->assertOk()->getContent();
        $this->assertStringNotContainsString('const entries = [', $page);
        $this->assertMatchesRegularExpression('#const entriesUrl = "[^"]+admin-search\\\\/entries\?v=[0-9a-f]{12}"#', $page);

        $entries = $this->actingAs($user)->getJson('/admin-search/entries')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=86400, private')
            ->json();

        $routes = collect($entries)->pluck('route');
        $this->assertTrue($routes->contains('students.index'));
        $this->assertFalse($routes->contains('incomes.index'), 'pages the role cannot open stay out of the list');
    }

    public function test_search_url_changes_when_permissions_change(): void
    {
        $user = $this->grantPermissions(User::factory()->create(['is_super_admin' => false]), 'view_students');
        $before = \App\Http\Controllers\AdminSearchController::urlFor($user);

        $this->assertSame($before, \App\Http\Controllers\AdminSearchController::urlFor($user->fresh()));

        $this->grantPermissions($user, 'view_accounts');
        $this->assertNotSame($before, \App\Http\Controllers\AdminSearchController::urlFor($user));
    }

    public function test_search_entries_need_login(): void
    {
        $this->getJson('/admin-search/entries')->assertUnauthorized();
    }
}
