<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $details['title'] }}</title></head>
<body style="background:#f8fafc;color:#0f172a;font:16px Arial,sans-serif;padding:24px">
<main style="max-width:560px;margin:auto;background:white;padding:24px">
    <img src="{{ $message->embed(public_path('branding/logo.png')) }}" alt="Al Namariq Group" width="160">
    <p>Namariq SupplyDesk</p>
    <h1 style="color:#005092;font-size:22px">{{ $details['title'] }}</h1>
    <p>{{ $details['message'] }}</p>
    <dl>
        <dt>Reference</dt><dd>{{ $details['reference'] }}</dd>
        <dt>Branch</dt><dd>{{ $details['branch'] }}</dd>
        <dt>Status</dt><dd>{{ str($details['status'])->replace('_', ' ')->lower()->headline() }}</dd>
    </dl>
    <p><a href="{{ $link }}">Open request in SupplyDesk</a></p>
</main>
</body>
</html>
