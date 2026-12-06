<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = ['name', 'account_group_id', 'reference_type', 'reference_id', 'notes', 'type', 'opening_balance', 'description'];

    public function group()
    {
        return $this->belongsTo(AccountGroup::class, 'account_group_id');
    }

    public function reference()
    {
        return $this->morphTo('reference', 'reference_type', 'reference_id');
    }

    public function journalLines()
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    /**
     * Derive balance from journal entry lines using the account's normal balance side.
     * Assets and expenses increase with debit, while liabilities, equity and income increase with credit.
     */
    /** Load the journal debit/credit totals in the same query, for the balance accessor. */
    public function scopeWithJournalTotals($query)
    {
        return $query
            ->withSum('journalLines as journal_debit_total', 'debit')
            ->withSum('journalLines as journal_credit_total', 'credit');
    }

    public function getBalanceAttribute(): float
    {
        // Prefer sums the query already loaded (withJournalTotals) or loaded lines,
        // so a list of accounts doesn't run two queries per account.
        if (array_key_exists('journal_debit_total', $this->attributes)) {
            $debit  = (float) $this->attributes['journal_debit_total'];
            $credit = (float) $this->attributes['journal_credit_total'];
        } elseif ($this->relationLoaded('journalLines')) {
            $debit  = (float) $this->journalLines->sum('debit');
            $credit = (float) $this->journalLines->sum('credit');
        } else {
            $debit  = (float) $this->journalLines()->sum('debit');
            $credit = (float) $this->journalLines()->sum('credit');
        }
        $opening = (float) ($this->opening_balance ?? 0);

        return match ($this->type) {
            'liability', 'equity', 'income' => $opening + $credit - $debit,
            default => $opening + $debit - $credit,
        };
    }

    public function getReferenceLabelAttribute(): string
    {
        // Only bank, mobile banking and hand-cash references have their own label;
        // anything else (income/expense categories, …) shows the account name, so skip the lookup.
        if (!$this->reference_type || !$this->reference_id
            || !in_array($this->reference_type, [BankAccount::class, MobileBankingAccount::class, HandCash::class], true)) {
            return $this->name;
        }

        $ref = $this->relationLoaded('reference')
            ? $this->reference
            : $this->reference_type::find($this->reference_id);

        if (!$ref) return $this->name;

        return match ($this->reference_type) {
            BankAccount::class          => $ref->bank_name . ' — ' . $ref->account_number,
            MobileBankingAccount::class => $ref->provider  . ' — ' . $ref->account_number,
            HandCash::class             => $ref->label,
            default                     => $this->name,
        };
    }

    /**
     * Find the Account ID mapped to a given source model type + id.
     * Returns null if no account is mapped yet (journal posting is skipped gracefully).
     */
    public static function resolveForSource(string $type, int $id): ?int
    {
        return static::where('reference_type', $type)
            ->where('reference_id', $id)
            ->value('id');
    }
}
