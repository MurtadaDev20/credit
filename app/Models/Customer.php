<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'phone',
        'email',
        'address',
        'credit_limit',
        'balance',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'integer',
            'balance' => 'integer',
            'status' => CustomerStatus::class,
        ];
    }

    public function debtTransactions(): HasMany
    {
        return $this->hasMany(DebtTransaction::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(User::class, 'customer_id');
    }

    /**
     * The ledger is the only source of the balance: purchases, invoices, payments and
     * cancellations all post to it. A negative balance is money the customer overpaid.
     */
    public function recalculateBalance(): void
    {
        $balance = (int) round((float) $this->ledgerEntries()->sum('debit') - (float) $this->ledgerEntries()->sum('credit'));

        // Written directly: update() would skip the write if this instance holds an outdated balance.
        $this->newQuery()->whereKey($this->getKey())->update(['balance' => $balance]);
        $this->setAttribute('balance', $balance)->syncOriginalAttribute('balance');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installmentContracts(): HasMany
    {
        return $this->hasMany(InstallmentContract::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function isOverCreditLimit(): bool
    {
        return $this->credit_limit > 0 && $this->balance > $this->credit_limit;
    }
}
