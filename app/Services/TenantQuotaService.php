<?php

namespace App\Services;

use App\Models\Tenant;

class TenantQuotaService
{
    public function canAddCustomer(Tenant $tenant): bool
    {
        $max = $tenant->effectiveMaxCustomers();

        if ($max === null) {
            return true;
        }

        return $tenant->customers()->count() < $max;
    }

    public function isAtOrOverCustomerLimit(Tenant $tenant): bool
    {
        $max = $tenant->effectiveMaxCustomers();

        if ($max === null) {
            return false;
        }

        return $tenant->customers()->count() >= $max;
    }

    public function shouldShowLimitBanner(Tenant $tenant): bool
    {
        return $this->isAtOrOverCustomerLimit($tenant);
    }

    public function bannerMessage(Tenant $tenant): string
    {
        $max = (int) $tenant->effectiveMaxCustomers();
        $current = $tenant->customers()->count();

        if ($current > $max) {
            return "تجاوزت الحد المسموح للعملاء ({$current}/{$max}). لا يمكنك إضافة عملاء جدد — تواصل مع إدارة المنصة.";
        }

        return "وصلت للحد الأقصى للعملاء ({$current}/{$max}). لا يمكنك إضافة عملاء جدد — تواصل مع إدارة المنصة.";
    }

    public function limitMessage(Tenant $tenant): string
    {
        return $this->bannerMessage($tenant);
    }
}
