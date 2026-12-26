<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'role',
        'name',
        'email',
        'phone',
        'password',
        'is_super_admin',
        'is_active',
        'must_change_password',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'role' => UserRole::class,
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin || $this->role === UserRole::SuperAdmin;
    }

    public function isMarketOwner(): bool
    {
        return $this->role === UserRole::MarketOwner;
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    /** The owner and the employees: everyone who works on the market screens. */
    public function isMarketStaff(): bool
    {
        return $this->isMarketOwner() || $this->isEmployee();
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function mustChangePassword(): bool
    {
        return $this->must_change_password === true;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->isSuperAdmin() && $panel->getId() === 'admin';
    }
}
