<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\InstallmentFrequency;
use App\Enums\MarkupType;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstallmentContract extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'created_by',
        'contract_number',
        'contract_date',
        'cash_price',
        'markup_type',
        'markup_value',
        'markup_amount',
        'total_price',
        'down_payment',
        'financed_amount',
        'installments_count',
        'frequency',
        'first_due_date',
        'status',
        'guarantor_name',
        'guarantor_phone',
        'guarantor_address',
        'notes',
        'completed_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'contract_date' => 'date',
            'cash_price' => 'integer',
            'markup_type' => MarkupType::class,
            'markup_value' => 'decimal:2',
            'markup_amount' => 'integer',
            'total_price' => 'integer',
            'down_payment' => 'integer',
            'financed_amount' => 'integer',
            'installments_count' => 'integer',
            'frequency' => InstallmentFrequency::class,
            'first_due_date' => 'date',
            'status' => ContractStatus::class,
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InstallmentContractItem::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Loads the paid total in the same query, so lists do not read every installment. */
    public function scopeWithPaid(Builder $query): void
    {
        $query->withSum('installments as installments_paid', 'paid_amount');
    }

    public function installmentsPaid(): int
    {
        return (int) ($this->attributes['installments_paid'] ?? $this->installments->sum('paid_amount'));
    }

    /** Nothing is owed on a cancelled contract. */
    public function remaining(): int
    {
        return $this->status === ContractStatus::Cancelled ? 0 : $this->financed_amount - $this->installmentsPaid();
    }

    public function paidPercent(): int
    {
        return intdiv(($this->down_payment + $this->installmentsPaid()) * 100, $this->total_price);
    }

    public function isActive(): bool
    {
        return $this->status === ContractStatus::Active;
    }
}
