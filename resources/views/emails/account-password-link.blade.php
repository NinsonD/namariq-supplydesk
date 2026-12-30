<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Set your SupplyDesk password</title></head>
<body style="background:#f8fafc;color:#0f172a;font:16px Arial,sans-serif;padding:24px">
<main style="max-width:560px;margin:auto;background:white;padding:24px">
    <img src="{{ $message->embed(public_path('branding/logo.png')) }}" alt="Al Namariq Group" width="160">
    <h1 style="color:#005092;font-size:22px">Set your SupplyDesk password</h1>
    <p>A Namariq SupplyDesk administrator requested a password setup or reset for your account.</p>
    <p><a href="{{ $url }}">Set your password</a></p>
    <p>This link expires in {{ $minutes }} minutes and can be used only once. If you were not expecting this message, contact your administrator.</p>
</main>
</body>
</html>
