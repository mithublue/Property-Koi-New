<?php

namespace App\Services;

use App\Models\MarketFact;

/**
 * Per-market page copy (hub hero, buying steps, FAQs). Legal numbers only from market_facts.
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
                    ? 'Yes — Bangladeshis can buy property in Malaysia, but only above each state\'s minimum price for foreigners and not on Bumiputera or reserved lots. Browse listings in RM with approximate BDT, see freehold or leasehold at a glance, and book a free live video tour with Bangla support.'
                    : 'হ্যাঁ — বাংলাদেশিরা মালয়েশিয়ায় প্রপার্টি কিনতে পারেন, তবে প্রতিটি স্টেটের বিদেশি ক্রেতার ন্যূনতম দামের উপরে এবং বুমিপুত্র বা সংরক্ষিত লট ছাড়া। এখানে রিঙ্গিতে দাম ও আনুমানিক টাকায় হিসাব, ফ্রিহোল্ড না লিজহোল্ড এক নজরে দেখুন, আর বাংলায় সহায়তাসহ ফ্রি লাইভ ভিডিও ট্যুর বুক করুন।',
                'chips' => $isEn
                    ? ['💵 RM price + ≈ BDT', '🎥 Live video tours', '🗣 Bangla support', '🏷 Freehold / Leasehold']
                    : ['💵 রিঙ্গিতে দাম + ≈ টাকা', '🎥 লাইভ ভিডিও ট্যুর', '🗣 বাংলায় সহায়তা', '🏷 ফ্রিহোল্ড / লিজহোল্ড'],
                'steps' => $isEn ? [
                    ['Check eligibility', 'Foreigners need a price above the state minimum and a non-Bumiputera unit.'],
                    ['Live video tour', 'See the unit on WhatsApp / Zoom at a time that suits your time zone.'],
                    ['Booking & SPA', 'Pay the booking fee, then sign the Sale & Purchase Agreement with a lawyer.'],
                    ['State consent', 'Your lawyer applies for state authority consent for the foreign purchase.'],
                    ['Transfer & keys', 'Pay stamp duty, complete the transfer and collect the keys.'],
                ] : [
                    ['যোগ্যতা যাচাই', 'বিদেশির জন্য দাম স্টেটের ন্যূনতম সীমার উপরে ও বুমিপুত্র নয় এমন ইউনিট হতে হবে।'],
                    ['লাইভ ভিডিও ট্যুর', 'আপনার দেশের সময় অনুযায়ী WhatsApp / Zoom-এ ইউনিট দেখুন।'],
                    ['বুকিং ও SPA', 'বুকিং ফি দিয়ে আইনজীবীর মাধ্যমে বিক্রয় চুক্তি (SPA) সই।'],
                    ['স্টেট অনুমতি', 'বিদেশি ক্রয়ের জন্য আইনজীবী স্টেট কর্তৃপক্ষের অনুমতির আবেদন করবেন।'],
                    ['হস্তান্তর ও চাবি', 'স্ট্যাম্প ডিউটি দিয়ে হস্তান্তর সম্পন্ন ও চাবি গ্রহণ।'],
                ],
            ],
            default => [
                'hero' => $isEn
                    ? 'Yes — Bangladeshis can buy apartments and villas in most of Turkey in their own name, registered on a title deed (Tapu). Browse listings with prices in USD and approximate BDT, see which ones are citizenship-eligible or offer installments, and book a free live video tour with Bangla support at a time that suits your time zone.'
                    : 'হ্যাঁ — বাংলাদেশিরা তুরস্কের বেশিরভাগ এলাকায় নিজের নামে ফ্ল্যাট ও ভিলা কিনতে পারেন, মালিকানা রেজিস্ট্রি হয় টাপু (Tapu) দলিলে। এখানে ডলারে দাম ও আনুমানিক টাকায় হিসাব, কোনগুলো নাগরিকত্ব যোগ্য বা কিস্তিতে পাওয়া যায় তা দেখুন, এবং আপনার সুবিধামতো সময়ে বাংলায় সহায়তাসহ ফ্রি লাইভ ভিডিও ট্যুর বুক করুন।',
                'chips' => $isEn
                    ? ['💵 USD price + ≈ BDT', '🎥 Live video tours', '🗣 Bangla support', '🤝 Partner developers']
                    : ['💵 ডলারে দাম + ≈ টাকা', '🎥 লাইভ ভিডিও ট্যুর', '🗣 বাংলায় সহায়তা', '🤝 পার্টনার ডেভেলপার'],
                'steps' => $isEn ? [
                    ['Shortlist online', 'Compare listings with prices in USD and approximate BDT.'],
                    ['Live video tour', 'See the flat on WhatsApp / Zoom at a time that suits your time zone.'],
                    ['Check documents', 'An independent lawyer checks the title deed and the developer.'],
                    ['Pay legally', 'Pay through banking channels; get your tax number and bank account in Turkey.'],
                    ['Title deed (Tapu)', 'Ownership is registered in your name; apply for residence or citizenship if eligible.'],
                ] : [
                    ['অনলাইনে বাছাই', 'ডলারে দাম ও আনুমানিক টাকায় হিসাব দেখে লিস্টিং তুলনা করুন।'],
                    ['লাইভ ভিডিও ট্যুর', 'আপনার দেশের সময় অনুযায়ী WhatsApp / Zoom-এ ফ্ল্যাট দেখুন।'],
                    ['কাগজ যাচাই', 'স্বাধীন আইনজীবী দিয়ে দলিল ও ডেভেলপার যাচাই করুন।'],
                    ['বৈধ পেমেন্ট', 'ব্যাংকিং চ্যানেলে পেমেন্ট; তুরস্কে ট্যাক্স নম্বর ও ব্যাংক অ্যাকাউন্ট খোলা।'],
                    ['টাপু (দলিল)', 'আপনার নামে মালিকানা রেজিস্ট্রি; যোগ্য হলে রেসিডেন্স বা নাগরিকত্বের আবেদন।'],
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
            ? ['question' => 'How do I send money from Bangladesh?', 'answer' => 'Bangladesh residents face Bangladesh Bank limits on sending money abroad for property. Most buyers are NRBs paying from their foreign income. Always confirm the legal route with your bank and a lawyer before paying.']
            : ['question' => 'বাংলাদেশ থেকে টাকা কীভাবে পাঠাবো?', 'answer' => 'বাংলাদেশে বসবাসকারীদের জন্য বিদেশে প্রপার্টি কিনতে টাকা পাঠানোয় বাংলাদেশ ব্যাংকের সীমাবদ্ধতা আছে। বেশিরভাগ ক্রেতা প্রবাসী, যারা বিদেশের আয় থেকে পেমেন্ট করেন। পেমেন্টের আগে অবশ্যই ব্যাংক ও আইনজীবীর কাছে বৈধ পদ্ধতি নিশ্চিত করুন।'];
        $videoTour = $isEn
            ? ['question' => 'Can I see the property without travelling?', 'answer' => 'Yes. Book a live video tour on WhatsApp, IMO, Zoom or Google Meet at a time that suits your time zone. Our partner walks through the property and answers questions live.']
            : ['question' => 'না গিয়েই কি প্রপার্টি দেখা যায়?', 'answer' => 'হ্যাঁ। আপনার সুবিধামতো সময়ে WhatsApp, IMO, Zoom বা Google Meet-এ লাইভ ভিডিও ট্যুর বুক করুন। আমাদের পার্টনার সরাসরি প্রপার্টি ঘুরিয়ে দেখাবেন ও প্রশ্নের উত্তর দেবেন।'];

        if ($code === 'MY') {
            return $isEn ? [
                ['question' => 'Can a Bangladeshi buy property in Malaysia?', 'answer' => 'Yes. Foreigners can buy residential property in Malaysia if the price is above the minimum set by that state and the unit is not a Bumiputera, low-cost or reserved-land unit. The purchase also needs state authority consent, which your lawyer applies for.'],
                ['question' => 'What is the difference between freehold and leasehold?', 'answer' => 'Freehold means you own the property without a time limit. Leasehold means ownership for a fixed term, often 99 years, after which the lease must be extended. Leasehold units are usually cheaper; check the remaining years before buying.'],
                ['question' => 'Does buying property give residency in Malaysia?', 'answer' => 'Buying property alone does not give residency. Long-stay programmes such as MM2H have their own financial and other conditions, which change from time to time. Check the latest official rules before planning around them.'],
                $videoTour,
                $remittance,
            ] : [
                ['question' => 'বাংলাদেশি হিসেবে কি মালয়েশিয়ায় প্রপার্টি কেনা যায়?', 'answer' => 'হ্যাঁ। দাম সংশ্লিষ্ট স্টেটের নির্ধারিত বিদেশি ক্রেতার ন্যূনতম সীমার উপরে হলে এবং ইউনিট বুমিপুত্র, লো-কস্ট বা সংরক্ষিত জমির না হলে বিদেশিরা আবাসিক প্রপার্টি কিনতে পারেন। কেনার জন্য স্টেট কর্তৃপক্ষের অনুমতিও লাগে, যা আপনার আইনজীবী আবেদন করবেন।'],
                ['question' => 'ফ্রিহোল্ড আর লিজহোল্ডের পার্থক্য কী?', 'answer' => 'ফ্রিহোল্ড মানে সময়সীমা ছাড়া মালিকানা। লিজহোল্ড মানে নির্দিষ্ট মেয়াদের মালিকানা, প্রায়ই ৯৯ বছর, এরপর লিজ বাড়াতে হয়। লিজহোল্ড সাধারণত সস্তা; কেনার আগে কত বছর বাকি আছে দেখে নিন।'],
                ['question' => 'মালয়েশিয়ায় প্রপার্টি কিনলে কি রেসিডেন্সি পাওয়া যায়?', 'answer' => 'শুধু প্রপার্টি কিনলে রেসিডেন্সি পাওয়া যায় না। MM2H-এর মতো দীর্ঘমেয়াদি প্রোগ্রামের নিজস্ব আর্থিক ও অন্যান্য শর্ত আছে, যা মাঝে মাঝে বদলায়। পরিকল্পনার আগে সর্বশেষ সরকারি নিয়ম দেখে নিন।'],
                $videoTour,
                $remittance,
            ];
        }

        $citizenshipMin = MarketFact::valueFor('TR', 'citizenship_min_investment_usd');
        $citizenshipLine = $citizenshipMin
            ? ($isEn
                ? 'The current minimum for citizenship by property investment is USD ' . number_format((float) $citizenshipMin) . ', plus other conditions such as a holding period and an official valuation.'
                : 'বর্তমানে প্রপার্টি বিনিয়োগে নাগরিকত্বের ন্যূনতম সীমা USD ' . number_format((float) $citizenshipMin) . ', সাথে নির্দিষ্ট সময় ধরে রাখা ও সরকারি ভ্যালুয়েশনের মতো শর্ত প্রযোজ্য।')
            : ($isEn
                ? 'Citizenship requires a minimum investment amount set by the Turkish government plus conditions such as a holding period; ask us for the latest figure.'
                : 'নাগরিকত্বের জন্য তুরস্ক সরকার নির্ধারিত ন্যূনতম বিনিয়োগ ও নির্দিষ্ট সময় ধরে রাখার মতো শর্ত আছে; সর্বশেষ অঙ্ক জানতে আমাদের জিজ্ঞেস করুন।');

        return $isEn ? [
            ['question' => 'Can a Bangladeshi buy property in Turkey?', 'answer' => 'Yes. Foreign nationals, including Bangladeshis, can buy apartments and villas in most parts of Turkey in their own name; military and security zones are excluded. Ownership is registered on a title deed (Tapu). Payment must come through legal banking channels.'],
            ['question' => 'Can I get Turkish citizenship by buying a flat?', 'answer' => $citizenshipLine . ' Not every listing qualifies; listings marked "Citizenship eligible" meet the price requirement, but final approval is decided by Turkish authorities.'],
            $videoTour,
            $remittance,
        ] : [
            ['question' => 'বাংলাদেশি হিসেবে কি তুরস্কে প্রপার্টি কেনা যায়?', 'answer' => 'হ্যাঁ। বাংলাদেশিসহ বিদেশি নাগরিকরা তুরস্কের বেশিরভাগ এলাকায় নিজের নামে ফ্ল্যাট ও ভিলা কিনতে পারেন; সামরিক ও নিরাপত্তা এলাকা বাদে। মালিকানা টাপু (Tapu) দলিলে রেজিস্ট্রি হয়। টাকা অবশ্যই বৈধ ব্যাংকিং চ্যানেলে পাঠাতে হবে।'],
            ['question' => 'ফ্ল্যাট কিনলে কি তুরস্কের নাগরিকত্ব পাওয়া যায়?', 'answer' => $citizenshipLine . ' সব লিস্টিং যোগ্য নয়; "নাগরিকত্ব যোগ্য" চিহ্নিত লিস্টিং দামের শর্ত পূরণ করে, তবে চূড়ান্ত অনুমোদন তুরস্ক সরকারের।'],
            $videoTour,
            $remittance,
        ];
    }
}
