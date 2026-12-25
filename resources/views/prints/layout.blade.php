<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0 auto; padding: 24px; max-width: 800px; font-family: 'Cairo', Tahoma, sans-serif; font-size: 14px; color: #121358; background: #fff; }
        .no-print { display: flex; gap: 10px; margin-bottom: 20px; }
        .btn { border: 1px solid #232F72; background: #232F72; color: #fff; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 14px; }
        .btn-outline { background: #fff; color: #232F72; }
        .header { border-bottom: 2px solid #232F72; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { margin: 0 0 6px; font-size: 22px; }
        h2 { margin: 18px 0 8px; font-size: 16px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; }
        .total { margin: 16px 0; padding: 12px 16px; border: 1px solid #ccc; border-radius: 10px; font-size: 16px; }
        .total strong { font-size: 22px; }
        .cancelled { margin-bottom: 16px; padding: 8px; border: 2px solid #b91c1c; color: #b91c1c; font-size: 18px; font-weight: 700; text-align: center; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        th { background: #232F72; color: #fff; padding: 6px 8px; text-align: right; }
        td { border: 1px solid #ccc; padding: 5px 8px; }
        .signatures { display: flex; justify-content: space-between; gap: 24px; margin-top: 48px; break-inside: avoid; }
        .signatures div { flex: 1; border-top: 1px solid #555; padding-top: 6px; text-align: center; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
            th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn" onclick="window.print()">طباعة</button>
        <button type="button" class="btn btn-outline" onclick="window.close()">إغلاق</button>
    </div>
    @yield('content')
    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 300));
    </script>
</body>
</html>
