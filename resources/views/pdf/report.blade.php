@use('App\Support\ArabicText')
@use('Illuminate\Support\Str')
{{-- dompdf lays columns out from the left, so they are printed in reverse to read from the right. --}}
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #333; text-align: right; }
        h1 { color: #121358; font-size: 18px; margin: 0 0 4px; }
        .sub { color: #666; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #232F72; color: #fff; padding: 6px; text-align: right; white-space: nowrap; }
        td { border: 1px solid #ddd; padding: 5px 6px; text-align: right; white-space: nowrap; }
        .summary td { background: #EEF4FA; font-size: 11px; }
    </style>
</head>
<body>
    <h1>{{ ArabicText::forPdf($title) }}</h1>
    <div class="sub">{{ ArabicText::forPdf(Str::limit($tenantName, 60).' — '.$subtitle) }}</div>

    <table class="summary">
        <tr>
            @foreach(array_reverse($summary, true) as $label => $value)
                <td>{{ ArabicText::forPdf($value) }}<br>{{ ArabicText::forPdf($label) }}</td>
            @endforeach
        </tr>
    </table>

    <table>
        <thead><tr>@foreach(array_reverse($headings) as $heading)<th>{{ ArabicText::forPdf($heading) }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr>@foreach(array_reverse($row) as $cell)<td>{{ ArabicText::forPdf(Str::limit((string) $cell, 35)) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}" style="text-align: center;">{{ ArabicText::forPdf('لا توجد بيانات') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
