<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\InstallmentStatus;
use App\Traits\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Installment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'installment_contract_id',
        'customer_id',
        'number',
        'due_date',
        'amount',
        'paid_amount',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'due_date' => 'date',
            'amount' => 'integer',
            'paid_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(InstallmentContract::class, 'installment_contract_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /** Still owed: not fully paid, and its contract was not cancelled. */
    public function scopeUnpaid(Builder $query): void
    {
        $query->whereColumn('paid_amount', '<', 'amount')
            ->whereHas('contract', fn (Builder $contract) => $contract->where('status', ContractStatus::Active));
    }

    /** An installment due today is not overdue yet. */
    public function scopeOverdue(Builder $query): void
    {
        $query->unpaid()->where('due_date', '<', today());
    }

    public function scopeDueBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereBetween('due_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    public function remaining(): int
    {
        return max($this->amount - (int) $this->paid_amount, 0);
    }

    public function status(): InstallmentStatus
    {
        return match (true) {
            $this->remaining() === 0 => InstallmentStatus::Paid,
            $this->due_date->lt(today()) => InstallmentStatus::Overdue,
            $this->due_date->isToday() => InstallmentStatus::DueToday,
            $this->paid_amount > 0 => InstallmentStatus::Partial,
            default => InstallmentStatus::Upcoming,
        };
    }
}
