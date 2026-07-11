<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; direction: rtl; color: #333; }
        h1 { color: #121358; font-size: 18px; margin-bottom: 4px; }
        .sub { color: #666; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #232F72; color: #fff; padding: 7px; text-align: right; }
        td { border: 1px solid #ddd; padding: 6px; }
        tr:nth-child(even) { background: #EEF4FA; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    @if($tenantName)
    <div class="sub">{{ $tenantName }} — {{ now()->format('Y-m-d H:i') }}</div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach($headings as $heading)
                <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
            <tr>
                @foreach($row as $cell)
                <td>{{ $cell }}</td>
                @endforeach
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($headings) }}" style="text-align:center;">لا توجد بيانات</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
