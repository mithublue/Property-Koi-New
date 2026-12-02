@props(['compact' => false])

{{--
    International listing disclaimer.
    DRAFT TEXT — must be approved by the owner / a lawyer before launch
    (content/INTERNATIONAL_EXPANSION_ROADMAP.md, open questions).
--}}
@php $isEnglish = app()->getLocale() === 'en'; @endphp

<aside {{ $attributes->merge(['class' => 'rounded-2xl border border-amber-200 bg-amber-50/70 text-amber-950 ' . ($compact ? 'p-3 text-xs' : 'p-4 sm:p-5 text-sm')]) }}
       role="note" aria-label="{{ $isEnglish ? 'Important notice' : 'গুরুত্বপূর্ণ তথ্য' }}">
    <p class="font-bold flex items-center gap-2 mb-1">
        <span aria-hidden="true">⚖️</span>{{ $isEnglish ? 'Please read before you pay' : 'পেমেন্টের আগে অবশ্যই পড়ুন' }}
    </p>
    @if($isEnglish)
        <p class="leading-relaxed">
            PropertyKoi publishes information provided by partner developers and agents abroad; we do not inspect these properties in person.
            Prices, laws and citizenship / residency rules can change at any time. This is not legal or financial advice.
            Before buying, have the title deed checked by an independent lawyer, and pay only through legal banking channels.
            Bangladesh residents must follow Bangladesh Bank rules on sending money abroad.
        </p>
    @else
        <p class="leading-relaxed">
            PropertyKoi বিদেশি পার্টনার ডেভেলপার ও এজেন্টের দেওয়া তথ্য প্রকাশ করে; আমরা এসব প্রপার্টি সরেজমিনে যাচাই করি না।
            দাম, আইন এবং নাগরিকত্ব / রেসিডেন্সির নিয়ম যেকোনো সময় বদলাতে পারে। এটি আইনি বা আর্থিক পরামর্শ নয়।
            কেনার আগে স্বাধীন আইনজীবী দিয়ে দলিল যাচাই করুন এবং শুধু বৈধ ব্যাংকিং চ্যানেলে পেমেন্ট করুন।
            বাংলাদেশে বসবাসকারীদের বিদেশে টাকা পাঠাতে বাংলাদেশ ব্যাংকের নিয়ম মানতে হবে।
        </p>
    @endif
</aside>
