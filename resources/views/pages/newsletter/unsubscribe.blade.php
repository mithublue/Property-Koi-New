<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>নিউজলেটার আনসাবস্ক্রাইব — PropertyKoi</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-lg p-8 text-center space-y-4">
        @if ($done)
            <div class="text-4xl">👋</div>
            <h1 class="text-xl font-extrabold text-slate-900">আনসাবস্ক্রাইব সম্পন্ন হয়েছে</h1>
            <p class="text-sm text-slate-600">আপনাকে আর নিউজলেটার ইমেইল পাঠানো হবে না।</p>
            <a href="{{ url('/') }}" class="inline-block px-5 py-2.5 bg-slate-800 text-white rounded-xl text-xs font-bold">হোমপেজে ফিরুন</a>
        @elseif (!$valid)
            <div class="text-4xl">⚠️</div>
            <h1 class="text-xl font-extrabold text-slate-900">লিঙ্কটি সঠিক নয়</h1>
            <p class="text-sm text-slate-600">এই আনসাবস্ক্রাইব লিঙ্কটি পাওয়া যায়নি।</p>
        @else
            <div class="text-4xl">📭</div>
            <h1 class="text-xl font-extrabold text-slate-900">নিউজলেটার বন্ধ করতে চান?</h1>
            <p class="text-sm text-slate-600">নিশ্চিত করলে <strong>{{ $email }}</strong> ঠিকানায় আর কোনো নিউজলেটার পাঠানো হবে না।</p>
            <form method="post" action="{{ url('/newsletter/unsubscribe/' . $token) }}">
                @csrf
                <button type="submit" class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                    হ্যাঁ, আনসাবস্ক্রাইব করুন
                </button>
            </form>
        @endif
    </div>
</body>
</html>
