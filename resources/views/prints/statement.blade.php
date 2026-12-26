<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>كشف حساب — {{ $customer->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: 'Cairo', sans-serif;
            color: #121358;
            background: #fff;
        }
        .no-print {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .btn {
            border: 1px solid #232F72;
            background: #232F72;
            color: #fff;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
            text-decoration: none;
        }
        .btn-outline {
            background: #fff;
            color: #232F72;
        }
        .header {
            border-bottom: 2px solid #232F72;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0 0 6px;
            font-size: 22px;
        }
        .meta {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 14px;
            color: #444;
        }
        .balance-box {
            margin: 16px 0;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 16px;
        }
        .balance-box strong {
            color: #b91c1c;
            font-size: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th {
            background: #232F72;
            color: #fff;
            padding: 8px;
            text-align: right;
        }
        td {
            border: 1px solid #ddd;
            padding: 7px 8px;
        }
        tbody tr:nth-child(even) {
            background: #f9fafb;
        }
        .debit { color: #b91c1c; font-weight: 600; }
        .credit { color: #15803d; font-weight: 600; }
        .footer {
            margin-top: 20px;
            font-size: 12px;
            color: #666;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn" onclick="window.print()">طباعة</button>
        <button type="button" class="btn btn-outline" onclick="window.close()">إغلاق</button>
    </div>

    <div class="header" style="overflow:hidden">
        @if($tenant->logoUrl())<img src="{{ $tenant->logoUrl() }}" alt="" style="float:left;max-width:140px;max-height:64px;object-fit:contain">@endif
        <h1>{{ $tenant->name }} — كشف حساب</h1>
        <div class="meta">
            <span><strong>العميل:</strong> {{ $customer->name }}</span>
            <span dir="ltr"><strong>الهاتف:</strong> {{ $customer->phone ?? '—' }}</span>
            <span><strong>التاريخ:</strong> {{ $printedAt->format('Y-m-d H:i') }}</span>
        </div>
    </div>

    <div class="balance-box">
        الرصيد المتبقي:
        <strong>{{ $balance }}</strong>
    </div>

    <table>
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>الوصف</th>
                <th>عليه</th>
                <th>له</th>
                <th>الرصيد</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $entry->created_at->format('Y-m-d') }}</td>
                    <td>{{ $entry->description }}</td>
                    <td class="debit">{{ $entry->debit > 0 ? number_format($entry->debit, 0).' د.ع' : '—' }}</td>
                    <td class="credit">{{ $entry->credit > 0 ? number_format($entry->credit, 0).' د.ع' : '—' }}</td>
                    <td><strong>{{ number_format($entry->balance_after, 0) }} د.ع</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center;padding:24px;color:#666;">لا توجد حركات</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $tenant->name }} — {{ app(\App\Services\SettingService::class)->platformName() }}
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 300);
        });
    </script>
</body>
</html>
