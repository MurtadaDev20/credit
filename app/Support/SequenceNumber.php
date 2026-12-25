<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;

class SequenceNumber
{
    /**
     * Next number of a market's own sequence, e.g. PAY-000012. Call it inside a transaction:
     * the market row stays locked until commit, so two requests cannot get the same number.
     *
     * @param  class-string<Model>  $model
     */
    public static function next(string $model, string $column, string $prefix, int $tenantId): string
    {
        Tenant::query()->whereKey($tenantId)->lockForUpdate()->firstOrFail();

        $last = $model::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where($column, 'like', $prefix.'%')
            ->orderByRaw("length({$column}) desc")
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $next = (int) substr((string) $last, strlen($prefix)) + 1;

        return $prefix.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
