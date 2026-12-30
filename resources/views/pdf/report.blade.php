<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
    body { font: 11px "DejaVu Sans", sans-serif; color: #183048; }
    h1 { color: #005092; font-size: 19px; margin-bottom: 4px; }
    p { color: #4c5c6e; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 7px; border-bottom: 1px solid #cfd9e2; }
    th { background: #eef4f9; }
</style></head>
<body>
<img src="{{ public_path('branding/logo.png') }}" width="125" alt="Al Namariq Group">
<h1>{{ $title }}</h1>
<p>Namariq SupplyDesk · Generated {{ now()->format('d-m-Y h:i A') }} (Dubai)</p>
<table>
    <thead><tr>@foreach ($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>@foreach ($row as $value)<td>{{ $value ?? '—' }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($columns) }}">No results for the selected filters.</td></tr>
        @endforelse
    </tbody>
</table>
</body></html>
