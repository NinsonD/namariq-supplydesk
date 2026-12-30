<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $dispatch ? 'Delivery note' : 'Material requisition' }}</title>
    <style>
        body { font: 11px DejaVu Sans, sans-serif; color: #0f172a; }
        header { border-bottom: 2px solid #005092; padding-bottom: 10px; }
        h1 { color: #005092; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 18px 0; }
        th, td { padding: 7px; border-bottom: 1px solid #d9e2eb; text-align: left; }
        th { background: #e9f0f7; }
        tr { page-break-inside: avoid; }
        .signature { padding-top: 30px; }
    </style>
</head>
<body>
<header>
    <img src="{{ public_path('branding/logo.png') }}" alt="Al Namariq Group" width="145">
    <p>Namariq SupplyDesk • Sharjah Head Office HR</p>
</header>
<h1>{{ $dispatch ? 'Delivery note' : 'Material requisition' }}</h1>
@if ($dispatch)
    <p><strong>Dispatch reference:</strong> {{ $dispatch->reference }} • {{ \Illuminate\Support\Carbon::parse($dispatch->dispatch_date)->format('d-m-Y') }}</p>
@endif
<p><strong>Request reference:</strong> {{ $request->reference }}</p>
<p><strong>Branch:</strong> {{ $branch['code'] }} — {{ $branch['name'] }} @if (!empty($branch['legal_entity'])) ({{ $branch['legal_entity'] }}) @endif</p>
@if (!empty($branch['delivery_address']))
    <p><strong>Delivery address:</strong> {{ $branch['delivery_address'] }}</p>
@endif
@if ($dispatch)
    <p><strong>Prepared by:</strong> {{ $dispatch->prepared_by }} • <strong>Delivery method:</strong> {{ $dispatch->delivery_method }}</p>
    @if ($dispatch->tracking_reference)
        <p><strong>Tracking reference:</strong> {{ $dispatch->tracking_reference }}</p>
    @endif
@else
    <p><strong>Requested by:</strong> {{ $request->requested_by }} • {{ $request->submitted_at->timezone('Asia/Dubai')->format('d-m-Y h:i A') }}</p>
    <p><strong>Priority:</strong> {{ $request->priority }} • <strong>Status:</strong> {{ str_replace('_', ' ', $request->status) }}</p>
@endif
<table>
    <thead>
    <tr><th>Material</th><th>Unit</th><th>{{ $dispatch ? 'Dispatched' : 'Requested' }}</th>@unless ($dispatch)<th>Approved</th>@endunless</tr>
    </thead>
    <tbody>
    @if ($dispatch)
        @foreach ($dispatch->items as $item)
            <tr><td>{{ $item->requestItem->material_name }}</td><td>{{ $item->requestItem->unit }}</td><td>{{ $item->quantity }}</td></tr>
        @endforeach
    @else
        @foreach ($request->items as $item)
            <tr><td>{{ $item->material_name }}</td><td>{{ $item->unit }}</td><td>{{ $item->requested_quantity }}</td><td>{{ $item->approved_quantity ?? '—' }}</td></tr>
        @endforeach
    @endif
    </tbody>
</table>
@if ($remarks = $dispatch ? $dispatch->remarks : $request->remarks)
    <p><strong>Remarks:</strong> {{ $remarks }}</p>
@endif
@if ($dispatch)
    <p class="signature">Received by: ___________________________ &nbsp;&nbsp; Signature: _____________________ &nbsp;&nbsp; Date: ____________</p>
@elseif ($request->approval_remarks)
    <p><strong>HR remarks:</strong> {{ $request->approval_remarks }}</p>
@endif
</body>
</html>
