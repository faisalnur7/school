<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\HandCash;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\Transaction;

/**
 * Records admission form money in the books: an "Admission Form" income in the
 * active Hand Cash account, its transaction row and its journal entry. Online
 * application payments and counter form sales both go through here, so they are
 * recorded the same way. Callers wrap it in their own DB transaction.
 */
class AdmissionFormIncomeService
{
    public const NO_HAND_CASH_MESSAGE = 'No active Hand Cash account. Create one under Accounts → Hand Cash first.';

    public function activeHandCash(): ?HandCash
    {
        return HandCash::where('is_active', true)->first();
    }

    public function record(HandCash $cash, string $title, float $amount, ?string $reference = null, ?string $description = null, ?string $transactionDescription = null): Income
    {
        $category = IncomeCategory::firstOrCreate(
            ['slug' => 'admission-form'],
            ['name' => 'Admission Form', 'is_active' => true]
        );
        $today = now()->format('Y-m-d');

        $income = Income::create([
            'income_category_id' => $category->id,
            'title' => $title,
            'amount' => $amount,
            'income_date' => $today,
            'payment_method' => 'Cash',
            'reference_no' => $reference,
            'description' => $description,
            'recorded_by' => auth()->id(),
            'account_type' => HandCash::class,
            'account_id' => $cash->id,
        ]);

        Transaction::create([
            'reference_no' => Transaction::generateReference(),
            'type' => 'income',
            'income_category_id' => $category->id,
            'amount' => $amount,
            'description' => $transactionDescription ?? $description,
            'transaction_date' => $today,
            'payment_method' => 'Cash',
            'reference_note' => $reference,
            'transactionable_type' => Income::class,
            'transactionable_id' => $income->id,
            'recorded_by' => auth()->id(),
        ]);

        JournalService::postSafe(
            $today,
            $income->title,
            [
                ['account_id' => Account::resolveForSource(HandCash::class, $cash->id), 'debit' => $amount, 'credit' => 0],
                ['account_id' => Account::resolveForSource(IncomeCategory::class, $category->id), 'debit' => 0, 'credit' => $amount],
            ],
            Income::class,
            $income->id,
            auth()->id()
        );

        return $income;
    }

    /**
     * Takes the income back out of the books. The income and its transaction are
     * soft-deleted, and the journal entry gets a mirror entry, so the ledger keeps
     * both the original and its reversal.
     */
    public function reverse(Income $income): void
    {
        try {
            JournalService::reverseSource(Income::class, $income->id, auth()->id());
        } catch (\Exception) {
            // A missing or unbalanced journal entry must not block the cancellation.
        }

        AccountTransaction::removeSource(Income::class, $income->id);

        Transaction::where('transactionable_type', Income::class)
            ->where('transactionable_id', $income->id)
            ->auditedDelete();

        $income->delete();
    }
}
