<?php

namespace App\Services;

use App\Models\MarketFact;

/**
 * Per-market page copy (hub hero, buying steps, FAQs). Legal numbers only from market_facts.
 * Tone: friendly, conversational (owner request 2026-12-02). FAQ questions stay phrased the way people search.
 * DRAFT wording — owner should review before a market goes live (roadmap 5c / 5g).
 */
class MarketCopy
{
    /**
     * @return array{hero: string, chips: array<int, string>, steps: array<int, array{0: string, 1: string}>}
     */
    public static function hub(string $code, bool $isEn): array
    {
        return match (strtoupper($code)) {
            'MY' => [
                'hero' => $isEn
                    ? "Short answer: yes, you can buy in Malaysia. The catch? The price has to be above your state's minimum for foreigners, and Bumiputera or reserved units are off the table. Here you'll see prices in RM with a rough taka figure, freehold or leasehold at a glance — and you can hop on a free live video tour with us, in Bangla."
                    : 'এক কথায় — হ্যাঁ, মালয়েশিয়ায় আপনি প্রপার্টি কিনতে পারবেন। শুধু দুটো জিনিস মাথায় রাখুন: দাম হতে হবে ওই স্টেটে বিদেশিদের জন্য ঠিক করা সর্বনিম্ন দামের বেশি, আর বুমিপুত্র বা সংরক্ষিত ইউনিট কেনা যাবে না। এখানে রিঙ্গিতে দাম আর পাশে টাকায় মোটামুটি হিসাব পাবেন, ফ্রিহোল্ড না লিজহোল্ড সেটাও এক নজরে। পছন্দ হলে বাংলায় গল্প করতে করতে ফ্রি লাইভ ভিডিও ট্যুর দেখে নিন।',
                'chips' => $isEn
                    ? ['💵 RM price + ≈ BDT', '🎥 Live video tours', '🗣 We speak Bangla', '🏷 Freehold / Leasehold']
                    : ['💵 রিঙ্গিতে দাম + ≈ টাকা', '🎥 লাইভ ভিডিও ট্যুর', '🗣 বাংলায় কথা বলুন', '🏷 ফ্রিহোল্ড / লিজহোল্ড'],
                'steps' => $isEn ? [
                    ['Can I buy this one?', "Price above the state minimum and not a Bumiputera unit? Then you're good."],
                    ['Take a video tour', 'We walk you through it on WhatsApp / Zoom, at a time that works where you live.'],
                    ['Book it & sign the SPA', 'Pay the booking fee, then sign the Sale & Purchase Agreement with a lawyer.'],
                    ['State consent', "Your lawyer asks the state for its OK, since you're buying as a foreigner."],
                    ['Get your keys', 'Pay the stamp duty, finish the transfer, and the keys are yours.'],
                ] : [
                    ['আমি কি কিনতে পারব?', 'দাম স্টেটের সর্বনিম্ন সীমার বেশি আর ইউনিটটা বুমিপুত্র না হলেই হলো।'],
                    ['ভিডিওতে ঘুরে দেখুন', 'আপনি যে দেশেই থাকুন, আপনার সুবিধার সময়ে WhatsApp / Zoom-এ ঘুরিয়ে দেখাব।'],
                    ['বুকিং দিন, SPA সই করুন', 'বুকিং ফি দিন, তারপর আইনজীবীর সামনে বিক্রয় চুক্তি (SPA) সই।'],
                    ['স্টেটের অনুমতি', 'বিদেশি হিসেবে কিনছেন, তাই আপনার আইনজীবী স্টেটের অনুমতি নিয়ে আসবেন।'],
                    ['চাবি আপনার হাতে', 'স্ট্যাম্প ডিউটি দিলেই হস্তান্তর শেষ — চাবি এখন আপনার।'],
                ],
            ],
            default => [
                'hero' => $isEn
                    ? "Yes, you can buy a flat or villa in Turkey in your own name — it goes on a title deed called the Tapu. Prices here are in dollars with a rough taka figure next to them, and you can quickly spot which ones qualify for citizenship or come with installments. Like one? Grab a free live video tour with us, in Bangla, whenever suits your time zone."
                    : 'হ্যাঁ, তুরস্কের বেশিরভাগ জায়গায় আপনি নিজের নামেই ফ্ল্যাট বা ভিলা কিনতে পারবেন — মালিকানা লেখা হয় টাপু (Tapu) নামের দলিলে। এখানে দাম ডলারে, পাশে টাকায় মোটামুটি কত পড়ে সেটাও দেওয়া। কোনটায় নাগরিকত্বের সুযোগ আছে, কোনটা কিস্তিতে পাওয়া যায় — এক নজরেই বুঝবেন। পছন্দ হলে আপনার সুবিধার সময়ে বাংলায় গল্প করতে করতে ফ্রি লাইভ ভিডিও ট্যুর দেখে নিন।',
                'chips' => $isEn
                    ? ['💵 USD price + ≈ BDT', '🎥 Live video tours', '🗣 We speak Bangla', '🤝 Partner developers']
                    : ['💵 ডলারে দাম + ≈ টাকা', '🎥 লাইভ ভিডিও ট্যুর', '🗣 বাংলায় কথা বলুন', '🤝 পার্টনার ডেভেলপার'],
                'steps' => $isEn ? [
                    ['Pick a few you like', 'Compare them side by side — dollar price and a rough taka figure.'],
                    ['Take a video tour', 'We walk you through it on WhatsApp / Zoom, at a time that works where you live.'],
                    ['Get the papers checked', "Have your own lawyer check the title deed and the developer. Don't skip this one."],
                    ['Pay the legal way', "Send money only through banks. You'll also need a Turkish tax number and bank account."],
                    ['The Tapu is yours', 'The flat is registered in your name. If you qualify, apply for residence or citizenship.'],
                ] : [
                    ['পছন্দের কয়েকটা বাছুন', 'ডলারে দাম আর টাকায় মোটামুটি হিসাব দেখে পাশাপাশি মিলিয়ে নিন।'],
                    ['ভিডিওতে ঘুরে দেখুন', 'আপনি যে দেশেই থাকুন, আপনার সুবিধার সময়ে WhatsApp / Zoom-এ ঘুরিয়ে দেখাব।'],
                    ['কাগজ দেখিয়ে নিন', 'নিজের একজন আইনজীবী দিয়ে দলিল আর ডেভেলপার যাচাই করান — এই ধাপটা বাদ দেবেন না।'],
                    ['টাকা পাঠান বৈধ পথে', 'শুধু ব্যাংকের মাধ্যমে। তুরস্কের ট্যাক্স নম্বর আর ব্যাংক অ্যাকাউন্টও লাগবে।'],
                    ['টাপু আপনার নামে', 'ফ্ল্যাট এখন আপনার। শর্ত মিললে রেসিডেন্স বা নাগরিকত্বের আবেদন করুন।'],
                ],
            ],
        };
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public static function hubFaqs(string $code, bool $isEn): array
    {
        $code = strtoupper($code);
        $remittance = $isEn
            ? ['question' => 'How do I send money from Bangladesh?', 'answer' => "If you live in Bangladesh, Bangladesh Bank has limits on sending money abroad to buy property. That's why most of our buyers are NRBs paying from what they earn abroad. Before you pay anything, check the legal route with your bank and a lawyer — and please, no hundi."]
            : ['question' => 'বাংলাদেশ থেকে টাকা কীভাবে পাঠাবো?', 'answer' => 'দেশে থাকলে বিদেশে প্রপার্টি কিনতে টাকা পাঠানোয় বাংলাদেশ ব্যাংকের কিছু বাধা আছে। তাই আমাদের বেশিরভাগ ক্রেতাই প্রবাসী — বিদেশের আয় থেকে টাকা দেন। টাকা পাঠানোর আগে ব্যাংক আর আইনজীবীর সাথে কথা বলে বৈধ পথটা নিশ্চিত করে নিন। হুন্ডির ধারেকাছেও যাবেন না।'];
        $videoTour = $isEn
            ? ['question' => 'Can I see the property without travelling?', 'answer' => 'Sure! Book a live video tour on WhatsApp, IMO, Zoom or Google Meet, at a time that works where you are. Our partner walks you around the place and answers your questions right there.']
            : ['question' => 'না গিয়েই কি প্রপার্টি দেখা যায়?', 'answer' => 'অবশ্যই! WhatsApp, IMO, Zoom বা Google Meet — যেটায় আপনি স্বচ্ছন্দ, সেটাতেই লাইভ ভিডিও ট্যুর বুক করুন, আপনার সুবিধার সময়ে। আমাদের পার্টনার পুরো জায়গাটা ঘুরিয়ে দেখাবেন, আর যা জানতে চান সাথে সাথে উত্তর দেবেন।'];

        if ($code === 'MY') {
            return $isEn ? [
                ['question' => 'Can a Bangladeshi buy property in Malaysia?', 'answer' => "Yes, you can. Two things to check: the price has to be above that state's minimum for foreigners, and the unit can't be Bumiputera, low-cost or on reserved land. You'll also need the state's consent — don't worry, your lawyer handles that."],
                ['question' => 'What is the difference between freehold and leasehold?', 'answer' => "Freehold = it's yours, no time limit. Leasehold = it's yours for a set time, often 99 years, then the lease needs renewing. Leasehold is usually cheaper — just check how many years are left before you buy."],
                ['question' => 'Does buying property give residency in Malaysia?', 'answer' => 'Not by itself, no. Long-stay programmes like MM2H have their own money and other conditions, and they change now and then. Check the latest official rules before you plan around it.'],
                $videoTour,
                $remittance,
            ] : [
                ['question' => 'বাংলাদেশি হিসেবে কি মালয়েশিয়ায় প্রপার্টি কেনা যায়?', 'answer' => 'হ্যাঁ, পারবেন। শুধু দুটো জিনিস দেখে নিন: দাম যেন ওই স্টেটে বিদেশিদের জন্য ঠিক করা সর্বনিম্ন দামের বেশি হয়, আর ইউনিটটা যেন বুমিপুত্র, লো-কস্ট বা সংরক্ষিত জমির না হয়। স্টেটের একটা অনুমতিও লাগে — চিন্তা নেই, ওটা আপনার আইনজীবীই করে দেবেন।'],
                ['question' => 'ফ্রিহোল্ড আর লিজহোল্ডের পার্থক্য কী?', 'answer' => 'ফ্রিহোল্ড মানে জিনিসটা চিরকালের জন্য আপনার। লিজহোল্ড মানে নির্দিষ্ট সময়ের জন্য আপনার — সাধারণত ৯৯ বছর, তারপর লিজ বাড়াতে হয়। লিজহোল্ড একটু সস্তা পড়ে, তবে কেনার আগে দেখে নিন আর কত বছর বাকি।'],
                ['question' => 'মালয়েশিয়ায় প্রপার্টি কিনলে কি রেসিডেন্সি পাওয়া যায়?', 'answer' => 'শুধু বাড়ি কিনলেই রেসিডেন্সি মেলে না। MM2H-এর মতো লম্বা সময় থাকার প্রোগ্রামগুলোর আলাদা টাকা-পয়সার আর অন্য শর্ত আছে, আর সেগুলো মাঝে মাঝে বদলায়ও। প্ল্যান করার আগে সর্বশেষ সরকারি নিয়মটা একবার দেখে নিন।'],
                $videoTour,
                $remittance,
            ];
        }

        $citizenshipMin = MarketFact::valueFor('TR', 'citizenship_min_investment_usd');
        $citizenshipLine = $citizenshipMin
            ? ($isEn
                ? 'Right now you need to invest at least USD ' . number_format((float) $citizenshipMin) . ' in property, plus a few more conditions — like keeping it for a set time and getting an official valuation.'
                : 'এখন নাগরিকত্বের জন্য প্রপার্টিতে কমপক্ষে USD ' . number_format((float) $citizenshipMin) . ' বিনিয়োগ করতে হয়। সাথে আরও কিছু শর্ত আছে — যেমন কিছুদিন বিক্রি না করে রাখা, আর সরকারি ভ্যালুয়েশন।')
            : ($isEn
                ? "There's a minimum investment set by the Turkish government, plus a few conditions like holding the property for a while. The amount changes, so just ask us for the latest one."
                : 'তুরস্ক সরকার একটা সর্বনিম্ন বিনিয়োগ ঠিক করে দেয়, সাথে কিছুদিন ধরে রাখার মতো শর্তও আছে। অঙ্কটা মাঝে মাঝে বদলায়, তাই সর্বশেষটা আমাদের জিজ্ঞেস করে নিন।');

        return $isEn ? [
            ['question' => 'Can a Bangladeshi buy property in Turkey?', 'answer' => 'Yes! Bangladeshis can buy flats and villas in most of Turkey in their own name — only military and security zones are off-limits. Your ownership goes on a title deed called the Tapu. Just make sure the money goes through proper banking channels.'],
            ['question' => 'Can I get Turkish citizenship by buying a flat?', 'answer' => $citizenshipLine . ' Not every listing works for this. The ones marked "Citizenship eligible" meet the price rule — but the final yes comes from the Turkish government, not us.'],
            $videoTour,
            $remittance,
        ] : [
            ['question' => 'বাংলাদেশি হিসেবে কি তুরস্কে প্রপার্টি কেনা যায়?', 'answer' => 'হ্যাঁ, পারবেন! তুরস্কের বেশিরভাগ জায়গায় নিজের নামেই ফ্ল্যাট বা ভিলা কেনা যায় — শুধু সামরিক আর নিরাপত্তা এলাকায় না। মালিকানা লেখা হয় টাপু (Tapu) দলিলে। টাকাটা শুধু ব্যাংকের বৈধ পথে পাঠাবেন, এটুকুই।'],
            ['question' => 'ফ্ল্যাট কিনলে কি তুরস্কের নাগরিকত্ব পাওয়া যায়?', 'answer' => $citizenshipLine . ' তবে সব লিস্টিং এর জন্য চলবে না। "নাগরিকত্ব যোগ্য" লেখা লিস্টিংগুলো দামের শর্ত পূরণ করে — কিন্তু শেষ সিদ্ধান্ত তুরস্ক সরকারের, আমাদের না।'],
            $videoTour,
            $remittance,
        ];
    }
}
