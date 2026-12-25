<?php

namespace App\Models;

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'email',
        'phone',
        'address',
        'logo',
        'status',
        'settings',
        'notification_days_before_expiry',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'settings' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function marketOwner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserRole::MarketOwner);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function installmentContracts(): HasMany
    {
        return $this->hasMany(InstallmentContract::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    public function planMaxCustomers(): ?int
    {
        $max = $this->subscription?->plan?->max_customers;

        return $max !== null ? (int) $max : null;
    }

    public function effectiveMaxCustomers(): ?int
    {
        $override = $this->settings['max_customers_override'] ?? null;

        if ($override !== null && $override !== '') {
            return (int) $override;
        }

        return $this->planMaxCustomers();
    }

    public function hasReachedCustomerLimit(): bool
    {
        $max = $this->effectiveMaxCustomers();

        if ($max === null) {
            return false;
        }

        return $this->customers()->count() >= $max;
    }

    public function customerUsageLabel(): string
    {
        $count = (int) ($this->customers_count ?? $this->customers()->count());
        $max = $this->effectiveMaxCustomers();

        return $max !== null ? "{$count} من {$max}" : (string) $count;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
