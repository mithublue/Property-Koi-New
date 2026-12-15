<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>নিউজলেটার কনফার্মেশন — PropertyKoi</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-lg p-8 text-center space-y-4">
        <div class="text-4xl">{{ $ok ? '✅' : '⚠️' }}</div>
        <h1 class="text-xl font-extrabold text-slate-900">{{ $ok ? 'সাবস্ক্রিপশন সম্পন্ন!' : 'লিঙ্কটি কাজ করছে না' }}</h1>
        <p class="text-sm text-slate-600">{{ $message }}</p>
        <a href="{{ url('/') }}" class="inline-block px-5 py-2.5 bg-emerald-600 text-white rounded-xl text-xs font-bold">হোমপেজে ফিরুন</a>
    </div>
</body>
</html>
