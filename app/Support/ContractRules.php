<?php

namespace App\Support;

use App\Enums\InstallmentFrequency;
use App\Enums\MarkupType;
use App\Services\InstallmentScheduleCalculator;
use Illuminate\Validation\Rule;

/** What a new contract must contain, for the market's form and the API. */
class ContractRules
{
    public const MAX_PRICE = 1_000_000_000;

    public static function for(int $tenantId, mixed $markupType): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'contract_date' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PRICE],
            'markup_type' => ['required', Rule::enum(MarkupType::class)],
            'markup_value' => [
                Rule::requiredIf($markupType !== MarkupType::None->value),
                'nullable',
                'numeric',
                'min:0',
                'max:'.($markupType === MarkupType::Percent->value ? 1000 : self::MAX_PRICE),
            ],
            'down_payment' => ['nullable', 'integer', 'min:0'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:'.InstallmentScheduleCalculator::MAX_INSTALLMENTS],
            'frequency' => ['required', Rule::enum(InstallmentFrequency::class)],
            'first_due_date' => ['required', 'date_format:Y-m-d'],
            'guarantor_name' => ['nullable', 'required_with:guarantor_phone,guarantor_address', 'string', 'max:255'],
            'guarantor_phone' => ['nullable', 'string', 'max:50'],
            'guarantor_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public static function attributes(): array
    {
        return [
            'customer_id' => 'العميل',
            'contract_date' => 'تاريخ العقد',
            'items' => 'المواد',
            'description' => 'وصف المادة',
            'quantity' => 'الكمية',
            'unit_price' => 'السعر',
            'items.*.description' => 'وصف المادة',
            'items.*.quantity' => 'الكمية',
            'items.*.unit_price' => 'السعر',
            'markup_type' => 'نوع الزيادة',
            'markup_value' => 'الزيادة',
            'down_payment' => 'المقدمة',
            'down_payment_method' => 'طريقة دفع المقدمة',
            'installments_count' => 'عدد الأقساط',
            'installment_amount' => 'مبلغ القسط',
            'frequency' => 'الدورية',
            'first_due_date' => 'تاريخ أول قسط',
            'guarantor_name' => 'اسم الكفيل',
            'guarantor_phone' => 'هاتف الكفيل',
            'guarantor_address' => 'عنوان الكفيل',
            'notes' => 'الملاحظات',
        ];
    }
}
