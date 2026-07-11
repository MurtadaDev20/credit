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

    public function recalculateBalance(): void
    {
        $purchases = (int) $this->debtTransactions()->sum('total');
        $paid = (int) $this->payments()->where('status', 'completed')->sum('amount');
        $this->update(['balance' => max($purchases - $paid, 0)]);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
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
