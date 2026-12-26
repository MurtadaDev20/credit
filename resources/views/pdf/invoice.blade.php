<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; direction: rtl; }
        .header { border-bottom: 2px solid #2F578A; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { color: #121358; font-size: 20px; font-weight: bold; }
        .meta { margin-top: 8px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th { background: #232F72; color: #fff; padding: 8px; text-align: right; }
        td { border: 1px solid #ddd; padding: 8px; }
        .totals { margin-top: 20px; width: 50%; margin-right: auto; }
        .totals td { border: none; padding: 4px 8px; }
        .totals .label { text-align: left; color: #666; }
        .total-row { font-weight: bold; font-size: 14px; color: #2F578A; }
        .footer { margin-top: 30px; font-size: 10px; color: #999; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ $tenant->name ?? 'السوق' }}</div>
        <div class="meta">فاتورة رقم: {{ $invoice->invoice_number }} | التاريخ: {{ $invoice->created_at->format('Y-m-d') }}</div>
    </div>

    <table>
        <tr>
            <td><strong>العميل:</strong> {{ $invoice->customer->name }}</td>
            <td><strong>النوع:</strong> {{ $invoice->type->label() }}</td>
        </tr>
        <tr>
            <td><strong>الهاتف:</strong> {{ $invoice->customer->phone ?? '-' }}</td>
            <td><strong>الحالة:</strong> {{ $invoice->status->label() }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>الوصف</th>
                <th>الكمية</th>
                <th>السعر</th>
                <th>الخصم</th>
                <th>الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->description }}</td>
                <td>{{ number_format((float) $item->quantity, 2) }}</td>
                <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                <td>{{ number_format((float) $item->discount, 2) }}</td>
                <td>{{ number_format((float) $item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="label">المجموع الفرعي</td><td>{{ number_format((float) $invoice->subtotal, 2) }} ر.س</td></tr>
        <tr><td class="label">الخصم</td><td>{{ number_format((float) $invoice->discount_amount, 2) }} ر.س</td></tr>
        <tr><td class="label">الضريبة</td><td>{{ number_format((float) $invoice->tax_amount, 2) }} ر.س</td></tr>
        <tr class="total-row"><td class="label">الإجمالي</td><td>{{ number_format((float) $invoice->total, 2) }} ر.س</td></tr>
        <tr><td class="label">المدفوع</td><td>{{ number_format((float) $invoice->paid_amount, 2) }} ر.س</td></tr>
        <tr><td class="label">المتبقي</td><td>{{ number_format((float) $invoice->remaining_amount, 2) }} ر.س</td></tr>
    </table>

    @if($invoice->notes)
    <p><strong>ملاحظات:</strong> {{ $invoice->notes }}</p>
    @endif

    <div class="footer">تم إنشاء هذه الفاتورة بواسطة {{ app(\App\Services\SettingService::class)->platformName() }}</div>
</body>
</html>
