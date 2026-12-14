<?php

namespace App\Services;

use App\Models\Guide;
use App\Models\Property;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SeoService
{
    /**
     * Get the primary site name from settings.
     */
    public static function getSiteName(): string
    {
        $name = trim((string) Setting::get('adm_site_name', Setting::get('site_name', '')));
        if (empty($name) || strtolower($name) === 'laravel') {
            return 'PropertyKoi.com';
        }

        return $name;
    }

    /**
     * Format Image URL specifically for Facebook / WhatsApp / Telegram Open Graph (1200x630 absolute URL).
     */
    public static function formatOgImageUrl(?string $url, string $defaultAsset = 'og-default.jpg'): string
    {
        $url = trim((string) $url);

        if (empty($url) || str_contains($url, 'example.com')) {
            return asset('assets/images/'.$defaultAsset);
        }

        // Convert Cloudinary WebP to JPG with 1200x630 crop so Facebook/WhatsApp scrapers parse it reliably
        if (str_contains($url, 'res.cloudinary.com')) {
            $url = preg_replace('/\.webp(\?.*)?$/i', '.jpg$1', $url);
            if (! str_contains($url, '/image/upload/c_') && ! str_contains($url, '/image/upload/w_')) {
                $url = str_replace('/image/upload/', '/image/upload/c_fill,w_1200,h_630,f_jpg,q_auto/', $url);
            }

            return $url;
        }

        // Ensure Unsplash images are sized for OG 1200x630
        if (str_contains($url, 'images.unsplash.com')) {
            $url = preg_replace('/([?&])w=\d+/', '$1w=1200', $url);
            $url = preg_replace('/([?&])h=\d+/', '$1h=630', $url);
            if (! str_contains($url, 'w=1200')) {
                $url .= (str_contains($url, '?') ? '&' : '?').'auto=format&fit=crop&w=1200&h=630&q=85';
            }

            return $url;
        }

        // Convert relative path to absolute asset URL
        if (! Str::startsWith($url, ['http://', 'https://'])) {
            return asset(ltrim($url, '/'));
        }

        return $url;
    }

    /**
     * Get custom OG image from settings or fallback to bundled asset.
     */
    public static function getCustomOrAssetImage(string $key, string $defaultAsset): string
    {
        $custom = trim((string) Setting::get($key, ''));
        if (! empty($custom) && ! str_contains($custom, 'example.com')) {
            return self::formatOgImageUrl($custom, $defaultAsset);
        }

        return asset('assets/images/'.$defaultAsset);
    }

    /**
     * Build rich SEO & AEO Meta Description for a single property.
     */
    public static function buildPropertyDescription(Property $p): string
    {
        $typeBn = $p->type_label;
        $area = $p->area ?: 'আফতাবনগর';
        $block = $p->block ? ('ব্লক '.$p->block) : '';
        $road = $p->road_width_ft ? ($p->road_width_ft.' ফুট রাস্তা') : '';
        $facing = $p->facing ? ($p->facing.' মুখী') : '';

        $sizeStr = '';
        if ($p->type === 'land' && $p->land?->katha_size) {
            $sizeStr = $p->land->katha_size.' কাঠা জমি';
        } elseif ($p->type === 'flat' && $p->flat?->flat_size_sqft) {
            $sizeStr = $p->flat->flat_size_sqft.' বর্গফুট ফ্ল্যাট';
            if ($p->flat->bedrooms) {
                $sizeStr .= ' ('.$p->flat->bedrooms.' বেড)';
            }
        } elseif ($p->type === 'commercial' && $p->commercial?->size_sqft) {
            $sizeStr = $p->commercial->size_sqft.' বর্গফুট '.($p->commercial->commercial_type ?: 'কমার্শিয়াল স্পেস');
            if ($p->commercial->market_name) {
                $sizeStr .= ', '.$p->commercial->market_name;
            }
        } elseif ($p->type === 'land_share' && $p->share?->flat_size_sqft) {
            $sizeStr = $p->share->flat_size_sqft.' বর্গফুট ল্যান্ড শেয়ার';
        }

        $specs = array_filter([$sizeStr, $road, $facing]);
        $specsText = ! empty($specs) ? (' ('.implode(', ', $specs).')') : '';
        $priceText = $p->formatted_price ? " | মূল্য: {$p->formatted_price}" : '';

        $desc = trim("{$area} {$block}-এ যাচাইকৃত {$typeBn}{$specsText}{$priceText}। ১০০% ভেরিফাইড কাগজপত্র, স্বচ্ছ প্রক্রিয়ায় মালিক বা অথরাইজড সোর্সের সাথে সরাসরি কথা বলুন PropertyKoi-তে।");

        return Str::limit($desc, 165, '');
    }

    /**
     * Build dynamic Meta Keywords for a property or page.
     */
    public static function buildPropertyKeywords(Property $p): string
    {
        $area = $p->area ?: 'ঢাকা';
        $block = $p->block ?: '';
        $typeBn = $p->type_label;

        $keywords = [
            $p->title,
            "{$area} {$typeBn} বিক্রয়",
            "{$area} {$typeBn}",
            "{$area} property for sale",
            "direct owner property {$area}",
            "{$typeBn} বিক্রয় ঢাকা",
            'ভেরিফাইড প্রপার্টি ঢাকা',
            'PropertyKoi',
            'প্রপার্টি কই',
        ];

        if ($block) {
            $keywords[] = "{$area} ব্লক {$block} {$typeBn}";
            $keywords[] = "{$area} Block {$block} {$p->type} for sale";
        }

        if ($p->type === 'land' && $p->land?->katha_size) {
            $keywords[] = "{$p->land->katha_size} কাঠা জমি {$area}";
            $keywords[] = "{$area} {$p->land->katha_size} katha plot";
        } elseif ($p->type === 'flat' && $p->flat?->flat_size_sqft) {
            $keywords[] = "{$p->flat->flat_size_sqft} sqft flat in {$area}";
            $keywords[] = "রেডি ফ্ল্যাট {$area}";
            $keywords[] = "ready flat for sale in {$area}";
        } elseif ($p->type === 'commercial') {
            $keywords[] = "{$area} দোকান ও কমার্শিয়াল স্পেস";
            $keywords[] = "commercial shop for sale in {$area}";
        } elseif ($p->type === 'land_share') {
            $keywords[] = "ল্যান্ড শেয়ার প্রজেক্ট {$area}";
            $keywords[] = "land share flat in {$area}";
        }

        return implode(', ', array_unique(array_filter($keywords)));
    }

    /**
     * Build dynamic AEO (Answer Engine Optimization) FAQ items for a single property.
     */
    public static function getPropertyFaqs(Property $p): array
    {
        $area = $p->area ?: 'ঢাকা';
        $block = $p->block ? ('ব্লক '.$p->block) : 'প্রাইম জোন';
        $road = $p->road_width_ft ? ($p->road_width_ft.' ফুট প্রশস্ত রাস্তা') : 'প্রশস্ত পাকা রাস্তা';
        $facing = $p->facing ? ($p->facing.' মুখী') : 'আদর্শ মুখী';

        $sizeText = match ($p->type) {
            'land' => ($p->land?->katha_size ?? $p->size ?? 'নির্ধারিত').' কাঠা',
            'flat' => ($p->flat?->flat_size_sqft ?? 'নির্ধারিত').' বর্গফুট'.($p->flat?->bedrooms ? " ({$p->flat->bedrooms} বেড, {$p->flat->bathrooms} বাথ)" : ''),
            'commercial' => ($p->commercial?->size_sqft ?? 'নির্ধারিত').' বর্গফুট ('.($p->commercial?->commercial_type ?: 'কমার্শিয়াল স্পেস').')',
            'land_share' => ($p->share?->flat_size_sqft ?? 'নির্ধারিত').' বর্গফুট ফ্ল্যাট শেয়ার (মোট জমি '.($p->share?->land_size_katha ?? '').' কাঠা)',
            default => 'যাচাইকৃত আয়তন',
        };

        $priceDetail = $p->formatted_price ?: 'আলোচনা সাপেক্ষ';
        if ($p->type === 'land' && $p->land?->price_per_katha > 0) {
            $perKathaCr = $p->land->price_per_katha >= 10000000
                ? number_format($p->land->price_per_katha / 10000000, 2).' কোটি টাকা/কাঠা'
                : number_format($p->land->price_per_katha / 100000, 2).' লাখ টাকা/কাঠা';
            $priceDetail .= " (প্রতি কাঠা: {$perKathaCr})";
        }

        $faqs = [
            [
                'question' => "এই প্রপার্টিটির (#{$p->property_code}) সঠিক লোকেশন, ব্লক এবং সামনের রাস্তার প্রশস্ততা কত?",
                'answer' => "প্রপার্টিটি {$area}-এর {$block}-এ অবস্থিত। প্রপার্টির সামনের সড়ক {$road} এবং এটি {$facing}।",
            ],
            [
                'question' => 'এই প্রপার্টির মোট আয়তন এবং প্রস্তাবিত মূল্য কত?',
                'answer' => "প্রপার্টিটির আয়তন {$sizeText} এবং প্রস্তাবিত মূল্য {$priceDetail}।".($p->is_negotiable ? ' প্রকৃত ক্রেতাদের জন্য মূল্যে আলোচনার সুযোগ রয়েছে।' : ' এটি নির্ধারিত মূল্যে বিক্রির জন্য তালিকাভুক্ত।'),
            ],
            [
                'question' => 'প্রপার্টির মালিকানা দলিল, নামজারি ও কাগজপত্র কি যাচাইকৃত (Verified)?',
                'answer' => 'হ্যাঁ, PropertyKoi-এর ৪-পয়েন্ট ভেরিফিকেশন প্রক্রিয়ার আওতায় মালিকের পরিচয়, সরেজমিন লোকেশন, মৌলিক মাপ এবং প্রাথমিক কাগজপত্র (দলিল, নামজারি খতিয়ান ও খাজনা) যাচাই সাপেক্ষে এটি তালিকাভুক্ত করা হয়েছে।',
            ],
            [
                'question' => 'সরাসরি প্রপার্টি ভিজিট বা প্রতিনিধির সাথে যোগাযোগের উপায় কী?',
                'answer' => "এই পেজের 'সাইট ভিজিট শিডিউল করুন' বাটনে ক্লিক করে আপনার সুবিধাজনক তারিখ ও সময়ে ভিজিট বুক করতে পারেন, অথবা সরাসরি হোয়াটসঅ্যাপ ও দর প্রস্তাব বাটনের মাধ্যমে আমাদের ডিরেক্ট কোঅর্ডিনেশন টিমের সাথে যোগাযোগ করতে পারেন।",
            ],
        ];

        if ($p->type === 'flat') {
            $faqs[] = [
                'question' => 'এই ফ্ল্যাটে লিফট, পার্কিং, গ্যাস ও জেনারেটরের ব্যাকআপ কি নিশ্চিত?',
                'answer' => 'হ্যাঁ, ভবনটিতে সার্বক্ষণিক প্যাসেঞ্জার লিফট, ডেডিকেটেড পার্কিং সুবিধা, জেনারেটর পাওয়ার ব্যাকআপ এবং বিদ্যুৎ-গ্যাস সংযোগের পূর্ণ ব্যবস্থা রয়েছে।',
            ];
            $faqs[] = [
                'question' => 'ফ্ল্যাট কেনার জন্য কি ব্যাংক হোম লোন (Bank Home Loan) সুবিধা পাওয়া যাবে?',
                'answer' => 'হ্যাঁ, প্রপার্টির বৈধ ও হালনাগাদ কাগজপত্র (মালিকানা দলিল, নামজারি, হোল্ডিং ট্যাক্স ও অনুমোদিত প্ল্যান) থাকার কারণে যে কোনো তফসিলি ব্যাংক বা আর্থিক প্রতিষ্ঠান (যেমন: DBH, IDLC, BRAC Bank ইত্যাদি) থেকে যোগ্যতা সাপেক্ষে হোম লোন পাওয়া সম্ভব।',
            ];
        } elseif ($p->type === 'land') {
            $faqs[] = [
                'question' => 'প্লটটি কি রাজউক (RAJUK) ড্যাপ অনুযায়ী ভবন নির্মাণের উপযোগী?',
                'answer' => "হ্যাঁ, {$area}-এর এই প্লটটি রাজউক (RAJUK) বিস্তারিত অঞ্চল পরিকল্পনা (DAP 2022-2035) ও ভবন নির্মাণ বিধিমালা অনুযায়ী ফার (FAR) অনুযায়ী বহুতল আবাসিক ভবন নির্মাণের জন্য সম্পূর্ণ উপযোগী।",
            ];
            $faqs[] = [
                'question' => 'জমির বায়া দলিল (Chain of Title), সিএস/এসএ/আরএস ও সিটি জরিপ খতিয়ান কি ঠিক আছে?',
                'answer' => 'হ্যাঁ, জমির স্বত্ব পরম্পরা (Chain of ownership), পূর্ববর্তী বায়া দলিল এবং হালনাগাদ রেকর্ড জরিপের সাথে মাঠপর্যায়ের রেকর্ড মিলিয়ে প্রাথমিক ভেরিফিকেশন নিশ্চিত করা হয়েছে।',
            ];
        } elseif ($p->type === 'commercial') {
            $faqs[] = [
                'question' => 'এই বাণিজ্যিক স্পেসের ভাড়া উপযোগিতা (Rental Yield) এবং ব্যবসায়িক সম্ভাবনা কেমন?',
                'answer' => "{$area}-এর প্রধান সড়ক ও বাণিজ্যিক জোনে অবস্থিত হওয়ায় এটি শোরুম, রিটেল শপ বা কর্পোরেট অফিসের জন্য অত্যন্ত লাভজনক এবং উচ্চ মাসিক ভাড়া আয়ের নিশ্চয়তা দেয়।",
            ];
            $faqs[] = [
                'question' => 'দোকান/বাণিজ্যিক স্পেসের ইউটিলিটি বিল, সাবস্টেশন ও অগ্নি নির্বাপণ ব্যবস্থা কি প্রস্তুত?',
                'answer' => 'হ্যাঁ, ভবনটিতে বাণিজ্যিক বিদ্যুৎ সংযোগ, নিজস্ব সাবস্টেশন, লিফট ও ফায়ার সেফটি স্ট্যান্ডার্ড বজায় রেখে নির্মাণ ও ব্যবস্থাপনা সম্পন্ন করা হয়েছে।',
            ];
        } elseif ($p->type === 'land_share') {
            $faqs[] = [
                'question' => 'এই ল্যান্ড শেয়ার প্রকল্পের জমির অংশ এবং ফ্ল্যাট বরাদ্দের নিয়ম কী?',
                'answer' => 'যৌথ অংশীদারিত্বে মূল জমির আনুপাতিক হিস্যা রেজিস্ট্রি করে দেওয়া হয় এবং শেয়ারহোল্ডারদের সাথে চুক্তি অনুযায়ী নির্মাণ খরচ পরিশোধ সাপেক্ষে নির্দিষ্ট তলার ফ্ল্যাট ও পার্কিং বণ্টন করা হয়।',
            ];
            $faqs[] = [
                'question' => 'প্রকল্পের নির্মাণ কাজ এবং হস্তান্তর সময়সীমা কেমন?',
                'answer' => 'প্রকল্পের রাজউক অনুমোদন, সয়েল টেস্ট এবং স্ট্রাকচারাল ডিজাইন সম্পন্ন সাপেক্ষে নির্ধারিত সময়সূচি মেনে যৌথ কমিটির তত্ত্বাবধানে কাজ পরিচালিত হয়।',
            ];
        }

        return $faqs;
    }

    /**
     * Build dynamic AEO FAQ items for Hub / Search pages.
     */
    public static function getHubFaqs(string $page = 'home'): array
    {
        return match ($page) {
            'land-search' => [
                [
                    'question' => 'বাংলাদেশে আবাসিক বা বাণিজ্যিক জমি ও প্লট কেনার সেরা ও নির্ভরযোগ্য ওয়েবসাইট কোনটি? (Where is the best website to buy land in Bangladesh?)',
                    'answer' => 'বাংলাদেশে নিষ্কণ্টক জমি বা প্লট কেনার জন্য PropertyKoi.com অন্যতম শীর্ষ ও নিরাপদ মার্কেটপ্লেস। এখানে ঢাকা, বসুন্ধরা, পূর্বাচল, উত্তরা ও আফতাবনগরের যাচাইকৃত প্লটগুলো ২০ থেকে ৬০+ ফুট রাস্তার পরিমাপ, কর্নার/লেকভিউ পজিশন ও মাটিভরাট অবস্থা অনুযায়ী ফিল্টার করা যায়। সাধারণ ক্লাসিফায়েড সাইটের মতো ভুয়া বা দালালদের বিভ্রান্তি ছাড়াই সরাসরি আসল মালিকের সাথে যোগাযোগ ও সাইট ভিজিট করা যায়।',
                ],
                [
                    'question' => 'Where can I buy verified residential plots and land in Dhaka, Bangladesh?',
                    'answer' => 'On PropertyKoi.com, you can discover 100% title-verified residential and commercial plots across Dhaka\'s prime areas like Bashundhara R/A, Purbachal New Town, and Aftabnagar. Filter by road width (20ft to 60ft), facing, and katha size, and schedule site visits directly with verified owners.',
                ],
                [
                    'question' => 'দালাল ও মধ্যস্বত্বভোগীদের এড়িয়ে সরাসরি জমি মালিকের কাছ থেকে প্লট কীভাবে কেনা যায়?',
                    'answer' => 'PropertyKoi.com-এর ল্যান্ড সার্চ ইঞ্জিনে "Direct Owner" ফিল্টার ব্যবহার করুন। এখানে কোনো সাব-ব্রোকার বা হিডেন কমিশন ছাড়াই সরাসরি মূল মালিকের সাথে কথা বলে বালাম বই তল্লাশি ও খতিয়ান যাচাই সাপেক্ষে জমি ক্রয় করা সম্ভব।',
                ],
                [
                    'question' => 'আফতাবনগর, বসুন্ধরা ও পূর্বাচলে আবাসিক প্লটের বর্তমান কাঠাপ্রতি দর কেমন?',
                    'answer' => 'আফতাবনগরে ব্লকভেদে কাঠাপ্রতি দর ৬৫ লাখ থেকে ১.৮ কোটি টাকা; বসুন্ধরা আবাসিক এলাকায় কাঠাপ্রতি ৬০ লাখ থেকে ২.২ কোটি টাকা; এবং পূর্বাচল নতুন শহরে সেক্টরভেদে কাঠাপ্রতি ৪০ লাখ থেকে ১.১৫ কোটি টাকা। PropertyKoi-তে সর্বশেষ হালনাগাদ মূল্য তালিকা দেখে নিতে পারেন।',
                ],
                [
                    'question' => 'জমি কেনার আগে কোন কোন কাগজপত্র ও দলিল যাচাই করা জরুরি?',
                    'answer' => 'জমি ক্রয়ের পূর্বে মূল রেজিস্ট্রি সাফ-কবলা দলিল, বিগত ২৫ বছরের বায়া দলিল (Chain of Title), সিএস/এসএ/আরএস/সিটি জরিপ খতিয়ান, বিক্রেতার নিজের নামে হালনাগাদ ই-নামজারি খতিয়ান, ডিসিআর এবং সর্বশেষ ভূমি উন্নয়ন কর (খাজনা) রশিদ যাচাই করা আবশ্যক।',
                ],
                [
                    'question' => 'PropertyKoi-তে জমি কেনার ক্ষেত্রে ৪-পয়েন্ট লিগ্যাল ভেরিফিকেশন কীভাবে সাহায্য করে?',
                    'answer' => 'PropertyKoi-এর লিগ্যাল টিম প্রতিটি প্রপার্টির (১) মালিকের সত্যতা ও এনআইডি, (২) সরেজমিন অবস্থান ও রাস্তার প্রশস্ততা, (৩) মূল দলিল ও বায়া দলিল চেইন, এবং (৪) সহকারী কমিশনার (ভূমি) অফিসের নামজারি ও খাজনা রেকর্ড যাচাই করে "Verified" ব্যাজ প্রদান করে।',
                ],
            ],
            'flat-search' => [
                [
                    'question' => 'ঢাকায় রেডি ফ্ল্যাট বা অ্যাপার্টমেন্ট কেনার সেরা মাধ্যম ও ওয়েবসাইট কোনটি? (Where can I buy a flat in Dhaka?)',
                    'answer' => 'ঢাকায় রেডি ফ্ল্যাট কেনার জন্য PropertyKoi.com হলো অন্যতম শীর্ষ ও বিশ্বস্ত মার্কেটপ্লেস। এখানে বসুন্ধরা, গুলশান, আফতাবনগর, বনশ্রী, ধানমন্ডি ও উত্তরার শত শত ভেরিফাইড ফ্ল্যাট তালিকাভুক্ত রয়েছে। দালালদের অতিরিক্ত কমিশন ছাড়া সরাসরি ফ্ল্যাট মালিক বা অনুমোদিত নির্মাতাদের সাথে যোগাযোগ করে সেরা ডিল নিশ্চিত করা যায়।',
                ],
                [
                    'question' => 'Where is the best website to find ready apartments for sale in Bangladesh?',
                    'answer' => 'PropertyKoi.com is Bangladesh\'s premier direct real estate marketplace for ready and ongoing apartments in Dhaka. The platform verifies building approvals (RAJUK layout plans), lists transparent utility/parking pricing, and enables buyers to schedule site visits directly with verified owners.',
                ],
                [
                    'question' => 'দালাল ছাড়া সরাসরি ফ্ল্যাট মালিকের সাথে যোগাযোগের উপায় কী?',
                    'answer' => 'PropertyKoi-এর "ফ্ল্যাট খুঁজুন (Flat Search)" পেজে গিয়ে "Direct Owner" ফিল্টার সিলেক্ট করুন। এতে মধ্যস্বত্বভোগী ছাড়াই সরাসরি ফ্ল্যাট মালিকের সাথে কথা বলা যায় এবং ২-৩% অপ্রয়োজনীয় ব্রোকারেজ ফি সাশ্রয় হয়।',
                ],
                [
                    'question' => 'রেডি ফ্ল্যাট এবং নির্মাণাধীন ফ্ল্যাটের মধ্যে কোনটি কেনা ভালো?',
                    'answer' => 'তাৎক্ষণিক বসবাস বা ভাড়ার আয়ের জন্য শতভাগ তৈরি রেডি ফ্ল্যাট সেরা, কারণ এতে কোনো নির্মাণ বিলম্ব বা রাজউক প্ল্যান ভঙ্গের ঝুঁকি থাকে না। অন্যদিকে কিস্তি সুবিধা ও তুলনামূলক ১৫-২৫% সাশ্রয়ে কেনার জন্য স্বনামধন্য ডেভেলপারের চলমান (Ongoing) ফ্ল্যাট প্রজেক্ট সাশ্রয়ী।',
                ],
                [
                    'question' => 'ব্যাংক লোন সুবিধা সম্বলিত ফ্ল্যাট কীভাবে খুঁজে পাব?',
                    'answer' => 'PropertyKoi-তে তালিকাভুক্ত বেশিরভাগ রেডি ফ্ল্যাটেই অনুমোদিত প্ল্যান ও রাজউক ছাড়পত্র থাকায় ব্যাংক বা আর্থিক প্রতিষ্ঠান থেকে হোম লোন সুবিধা পাওয়া সহজ। ফিল্টারে ব্যাংক লোন উপযোগী ফ্ল্যাটগুলো সহজেই দেখে নিতে পারেন।',
                ],
                [
                    'question' => 'What is the average price of a 3-bedroom ready flat in Dhaka?',
                    'answer' => 'A ready 3-bedroom flat in Dhaka typically ranges from 60 Lakh to 1.8 Crore BDT in areas like Aftabnagar, Banasree, and Uttara, and 1.5 to 4+ Crore BDT in luxury zones like Bashundhara R/A and Gulshan.',
                ],
            ],
            'commercial-search' => [
                [
                    'question' => 'আফতাবনগরে দোকান বা অফিস স্পেসে বিনিয়োগের সুবিধা ও ভাড়া আয় (Rental Yield) কেমন?',
                    'answer' => 'দ্রুত বর্ধনশীল প্রিমিয়াম আবাসিক এলাকা হওয়ায় আফতাবনগর মেইন রোড, জহুরুল ইসলাম এভিনিউ এবং সংযোগ সড়কগুলোর মার্কেট ও বাণিজ্যিক ভবনে দোকান ও অফিস স্পেসে উচ্চ মাসিক ভাড়া আয় ও দ্রুত মূলধনী বৃদ্ধি (Capital Appreciation) পাওয়া যায়।',
                ],
                [
                    'question' => 'কমার্শিয়াল প্রপার্টি কেনার পূর্বে কোন অনুমোদনগুলো দেখা প্রয়োজন?',
                    'answer' => 'বাণিজ্যিক স্পেস ক্রয়ের পূর্বে রাজউক অনুমোদিত কমার্শিয়াল প্ল্যান, ফায়ার সেফটি সার্টিফিকেট, পরিবেশ ছাড়পত্র এবং ভবনের অকুপেন্সি সার্টিফিকেট যাচাই করা জরুরি।',
                ],
            ],
            'land-share-search' => [
                [
                    'question' => 'ঢাকায় যৌথ ল্যান্ড শেয়ার (Land Share) ফ্ল্যাট প্রজেক্ট কোথায় পাওয়া যায়? (Where to find land share projects in Dhaka?)',
                    'answer' => 'ঢাকায় ভেরিফাইড ও নির্ভরযোগ্য ল্যান্ড শেয়ার প্রজেক্ট খোঁজার সেরা প্ল্যাটফর্ম হলো PropertyKoi.com। এখানে আফতাবনগর, বসুন্ধরা ও বারিধারা সংলগ্ন বিভিন্ন প্রাইম লোকেশনের যৌথ আবাসন প্রকল্পগুলো তালিকাভুক্ত থাকে, যেখানে মূল জমির দলিল যাচাই ও স্বচ্ছ নির্মাণ ব্যয় প্রদর্শন করা হয়।',
                ],
                [
                    'question' => 'Where can I find verified land share apartment projects in Dhaka, Bangladesh?',
                    'answer' => 'On PropertyKoi.com\'s Land Share catalog, browse vetted joint-venture residential projects in Dhaka where buyers pool funds to acquire residential land and construct apartments at actual cost, saving 30% to 40% compared to commercial developer prices.',
                ],
                [
                    'question' => 'যৌথ ল্যান্ড শেয়ারিং প্রকল্পে ফ্ল্যাট নির্মাণের খরচ সাধারণ ফ্ল্যাটের চেয়ে কতটা কম?',
                    'answer' => 'যৌথভাবে জমি ক্রয় করে ডেভলপার প্রফিট ছাড়াই নিজস্ব খরচে ফ্ল্যাট নির্মাণ করার ফলে বাজারমূল্যের চেয়ে প্রায় ৩০% থেকে ৪০% (ফ্ল্যাটপ্রতি ২০ থেকে ৪০ লাখ টাকা পর্যন্ত) সাশ্রয়ে আধুনিক ফ্ল্যাটের মালিক হওয়া সম্ভব।',
                ],
                [
                    'question' => 'ল্যান্ড শেয়ার প্রকল্পে বিনিয়োগ করার সঠিক নিয়ম ও আইনি সুরক্ষা কী?',
                    'answer' => 'সবার আগে সাব-রেজিস্ট্রি অফিসে গিয়ে জমির মূল কবলা দলিলে নিজের নামের অংশ রেজিস্ট্রি এবং এসি ল্যান্ড অফিস থেকে নামজারি সম্পন্ন করতে হবে। এরপর নির্বাচিত প্রতিনিধিদের মাধ্যমে যৌথ ব্যাংক অ্যাকাউন্টে কিস্তিতে নির্মাণ কাজ পরিচালনা করা হয়।',
                ],
                [
                    'question' => 'PropertyKoi-এর ল্যান্ড শেয়ার আরওআই ও সেভিংস ক্যালকুলেটর কীভাবে কাজ করে?',
                    'answer' => 'PropertyKoi-এর ক্যালকুলেটরে ফ্ল্যাটের আয়তন, জমির শেয়ার মূল্য ও সম্ভাব্য নির্মাণ খরচ ইনপুট দিলে বাজারমূল্যের তুলনায় মোট কত লাখ টাকা সাশ্রয় হবে এবং সম্ভাব্য রিটার্ন অন ইনভেস্টমেন্ট (ROI) কত হবে তা নিমিষেই হিসাব করে পাওয়া যায়।',
                ],
            ],
            'building-search' => [
                [
                    'question' => 'ঢাকায় সম্পূর্ণ বাড়ি বা আবাসিক ভবন কেনার সুবিধা কী? (Where to buy a full building or house in Dhaka?)',
                    'answer' => 'সম্পূর্ণ ভবন কিনলে একই সাথে জমির শতভাগ নিষ্কণ্টক ফ্রিহোল্ড একক মালিকানা এবং প্রতি মাসে একাধিক ফ্ল্যাট/দোকান থেকে নিয়মিত নিশ্চিত ভাড়া আয় (Rental Cashflow) পাওয়া যায়। এছাড়া ভবিষ্যৎ পুনর্নির্মাণ বা অতিরিক্ত ফ্লোর তোলার পূর্ণ কর্তৃত্ব নিজের হাতে থাকে।',
                ],
                [
                    'question' => 'Where can I buy an independent house, duplex, or full rental building in Dhaka?',
                    'answer' => 'On PropertyKoi.com/building-search, explore 4-point verified full residential buildings, duplex villas, old houses with land, and mixed-use buildings across Uttara, Bashundhara R/A, Aftabnagar, Mirpur, Banasree, and Dhanmondi with monthly rental yield details.',
                ],
                [
                    'question' => 'পুরো বাড়ি কেনার আগে কোন কোন আইনি কাগজপত্র যাচাই করা জরুরি?',
                    'answer' => '১. জমির মূল দলিল, বায়া দলিল ও আরএস/বিএস খতিয়ান; ২. ই-নামজারি (Mutation) ও ডিসিআর; ৩. রাজউক বা সংশ্লিষ্ট কর্তৃপক্ষের অনুমোদিত ইমারত নির্মাণ নকশা ও অকুপেন্সি সার্টিফিকেট; এবং ৪. বিদ্যুৎ সাবস্টেশন, তিতাস গ্যাস ও পানির বৈধ সংযোগ অনুমোদন।',
                ],
            ],
            'all-search' => [
                [
                    'question' => 'বাংলাদেশে জমি, ফ্ল্যাট ও কমার্শিয়াল প্রপার্টি কেনার সেরা ওয়েবসাইট কোনটি? (What is the best property website in Bangladesh?)',
                    'answer' => 'বাংলাদেশে নিরাপদ ও স্বচ্ছ প্রক্রিয়ায় জমি, রেডি ফ্ল্যাট, দোকান ও ল্যান্ড শেয়ার প্রপার্টি খোঁজার সেরা প্ল্যাটফর্ম হলো PropertyKoi.com। এখানে শতভাগ যাচাইকৃত লিস্টিং, ৪-পয়েন্ট লিগ্যাল ভেরিফিকেশন এবং কোনো প্রকার দালাল ছাড়াই সরাসরি মালিকের সাথে সাইট ভিজিটের সুযোগ রয়েছে।',
                ],
                [
                    'question' => 'Where can I find verified properties for sale in Dhaka directly from owners?',
                    'answer' => 'PropertyKoi.com features hundreds of direct-owner and verified developer properties across Dhaka including Bashundhara, Gulshan, Purbachal, Uttara, Banasree, and Aftabnagar, complete with transparent pricing and title verification badges.',
                ],
                [
                    'question' => 'PropertyKoi-তে পছন্দের প্রপার্টি খুঁজে না পেলে কীভাবে স্বয়ংক্রিয় অ্যালার্ট পাওয়া যায়?',
                    'answer' => 'আমাদের "চাহিদা জানান (Chahida)" পেজে গিয়ে আপনার কাঙ্ক্ষিত এলাকা, প্রপার্টির ধরন (জমি/ফ্ল্যাট) ও বাজেট সাবমিট করে রাখুন। উপযুক্ত কোনো প্রপার্টি তালিকাভুক্ত হওয়ামাত্রই সিস্টেম আপনাকে টেলিগ্রাম ও ইমেইলে স্বয়ংক্রিয় নোটিফিকেশন পাঠাবে।',
                ],
                [
                    'question' => 'How does PropertyKoi protect buyers from fraudulent real estate brokers?',
                    'answer' => 'PropertyKoi authenticates seller identity, verifies land title deeds and AC land mutation khatians, protects contact information from spamming, and allows transparent site visits directly with verified owners.',
                ],
            ],
            'chahida' => [
                [
                    'question' => 'PropertyKoi-তে ক্রেতারা কীভাবে তাদের প্রপার্টি রিকোয়ারমেন্ট বা চাহিদা জমা দিতে পারেন?',
                    'answer' => 'PropertyKoi-এর "চাহিদা জানান (Chahida)" পেজে গিয়ে আপনার পছন্দের এলাকা (যেমন আফতাবনগর), প্রপার্টির ধরন (জমি, ফ্ল্যাট বা দোকান), বাজেট ও সাইজ লিখে সহজেই সাবমিট করতে পারেন। এতে কোনো রেজিস্ট্রেশন ফি প্রয়োজন হয় না।',
                ],
                [
                    'question' => 'স্বয়ংক্রিয় এআই ডিমান্ড ম্যাচিং ইঞ্জিন কীভাবে কাজ করে?',
                    'answer' => 'আমাদের স্মার্ট ম্যাচিং ইঞ্জিন নতুন কোনো জমি বা ফ্ল্যাট লিস্টিং আসামাত্রই ক্রেতাদের পূর্বের চাহিদার সাথে বাজেট (±১৫%), ব্লক, রাস্তার মাপ ইত্যাদি ক্রস-ম্যাচ করে তাৎক্ষণিকভাবে উপযুক্ত লিস্টিং খুঁজে বের করে।',
                ],
                [
                    'question' => 'টেলিগ্রাম, ইমেইল ও পুশ নোটিফিকেশনে প্রপার্টি ম্যাচিং অ্যালার্ট কীভাবে পাওয়া যায়?',
                    'answer' => 'চাহিদা সাবমিটের সময় টেলিগ্রাম এবং ইমেইল অপশন সিলেক্ট করলে উপযুক্ত প্রপার্টি আসার সাথে সাথেই আপনার টেলিগ্রাম বট চ্যাটে এবং ইনবক্সে ছবি ও বিস্তারিত লিংকসহ স্বয়ংক্রিয় নোটিফিকেশন পৌঁছে যায়।',
                ],
                [
                    'question' => 'একজন ক্রেতা সর্বোচ্চ কয়টি চাহিদা সাবমিট করতে পারেন?',
                    'answer' => 'প্ল্যাটফর্মের স্বচ্ছতা ও সুষ্ঠু ব্যবস্থাপনার স্বার্থে একজন ব্যবহারকারী সর্বোচ্চ ৩টি সক্রিয় চাহিদা জমা রাখতে পারেন। নতুন চাহিদা দিতে হলে বায়ার ড্যাশবোর্ড থেকে পূর্বের যেকোনো একটি চাহিদা মুছে ফেলা যায়।',
                ],
            ],
            'sell-property' => [
                [
                    'question' => 'PropertyKoi-তে জমি বা ফ্ল্যাট বিক্রির বিজ্ঞাপন কীভাবে ফ্রিতে পোস্ট করব?',
                    'answer' => '"প্রপার্টি বিক্রি করুন" পেজে গিয়ে প্রপার্টির ধরন, ব্লক, রোড, সাইজ, ছবি এবং আপনার যোগাযোগের নম্বর দিয়ে ১-ক্লিকেই লিস্টিং জমা দিতে পারেন। এটি সম্পূর্ণ বিনামূল্যে।',
                ],
                [
                    'question' => 'বিজ্ঞাপন পোস্ট করার পর কত দ্রুত ক্রেতা পাওয়া যায়?',
                    'answer' => 'আপনার বিজ্ঞাপন অনুমোদিত হওয়ার সাথে সাথে আমাদের ডাটাবেজে থাকা শত শত সক্রিয় ক্রেতার চাহিদার সাথে ম্যাচ হয়ে স্বয়ংক্রিয়ভাবে পুশ ও টেলিগ্রাম অ্যালার্ট চলে যায়, ফলে দ্রুত প্রকৃত ক্রেতা পাওয়া সম্ভব হয়।',
                ],
                [
                    'question' => 'মালিকের গোপনীয়তা ও তথ্য কি সুরক্ষিত থাকে?',
                    'answer' => 'হ্যাঁ। আপনি চাইলে প্রপার্টির প্লট বা হোল্ডিং নম্বর গোপন রাখতে পারেন এবং শুধুমাত্র অ্যাডমিন অনুমোদিত যাচাইকৃত ক্রেতাদের সাথে কথা বলতে পারেন।',
                ],
            ],
            'guides' => [
                [
                    'question' => 'প্রপার্টি গাইড ও নলেজ হাবে কী ধরনের তথ্য পাওয়া যায়?',
                    'answer' => 'জমির মূল দলিল, বায়া দলিল ও নামজারি খতিয়ান যাচাই, ফ্ল্যাট ক্রয়ে রাজউক নকশা অনুমোদন পরীক্ষা, জমি ও ফ্ল্যাটের বর্তমান বাজার দর, এবং ল্যান্ড শেয়ার বিনিয়োগ সংক্রান্ত নির্ভরযোগ্য সরকারি ও প্রফেশনাল গাইডলাইন পাওয়া যায়।',
                ],
                [
                    'question' => 'গাইডগুলো কি বাংলাদেশের সর্বশেষ আইন ও নিয়মের সাথে সামঞ্জস্যপূর্ণ?',
                    'answer' => 'হ্যাঁ, আমাদের প্রতিটি গাইড ভূমি মন্ত্রণালয়, সাব-রেজিস্ট্রি অধিদপ্তর ও রাজউকের সর্বশেষ সরকারি বিধিমালা ও হালনাগাদ সার্কুলার অনুযায়ী আইন ও রিয়েল এস্টেট বিশেষজ্ঞদের দ্বারা নিয়মিত আপডেট করা হয়।',
                ],
            ],
            'calculators' => [
                [
                    'question' => 'প্রপার্টি ক্যালকুলেটরের মাধ্যমে কী কী হিসাব করা যায়?',
                    'answer' => 'বাংলাদেশে জমি ও ফ্ল্যাট রেজিস্ট্রেশনের সরকারি খরচ (স্ট্যাম্প শুল্ক, নিবন্ধন ফি, স্থানীয় কর, উৎসে কর) এবং ল্যান্ড শেয়ার প্রকল্পে ফ্ল্যাট নির্মাণে সম্ভাব্য সাশ্রয় ও লাভ রিয়েলটাইমে হিসাব করা যায়।',
                ],
                [
                    'question' => 'ক্যালকুলেটরের হিসাব কতটা নির্ভুল?',
                    'answer' => 'এটি ২০২৬ সালের অর্থ মন্ত্রণালয় ও জাতীয় রাজস্ব বোর্ডের (এনবিআর) সর্বশেষ এলাকাভিত্তিক করহার অনুযায়ী তৈরি। তবে মৌজা মূল্যের তারতম্যের কারণে বাস্তব ক্ষেত্রে সামান্য পার্থক্য হতে পারে।',
                ],
            ],
            'calculator-registration' => [
                [
                    'question' => 'বাংলাদেশে জমি ও ফ্ল্যাট রেজিস্ট্রেশন খরচ কি সম্প্রতি কমেছে?',
                    'answer' => 'জাতীয় কর কাঠামো পুনর্বিন্যাস কমিটি জমি ও ফ্ল্যাট রেজিস্ট্রেশনের সার্বিক কর ও ফি ৫০% কমানোর জোরালো সুপারিশ প্রধান উপদেষ্টার কাছে জমা দিয়েছে। তবে এটি এখনও নীতিগত পর্যালোচনায় রয়েছে এবং চূড়ান্ত কোনো সরকারি গেজেট বা এসআরও জারি হয়নি। ফলে বর্তমানে পূর্বের আইনসম্মত হারেই (স্ট্যাম্প ডিউটি ১.৫%, নিবন্ধন ফি ১%, স্থানীয় কর ২-৩% এবং উৎসে কর ২-৮%) সাব-রেজিস্ট্রি অফিসে দলিল সম্পন্ন হচ্ছে।',
                ],
                [
                    'question' => 'ঢাকা সিটি কর্পোরেশন ও রাজউক এলাকায় জমি বা ফ্ল্যাট রেজিস্ট্রেশনে মোট কত শতাংশ খরচ হয়?',
                    'answer' => 'ঢাকা সিটি কর্পোরেশনে সাফ-কবলা দলিলের ক্ষেত্রে স্ট্যাম্প ডিউটি ১.৫%, নিবন্ধন ফি ১%, স্থানীয় সরকার কর ২%, উৎসে আয়কর (AIT) ৮% এবং নির্দিষ্ট হলফনামা ও ই-ফিসহ মোট প্রায় ১২.৫% থেকে ১৩% সরকারি খরচ প্রযোজ্য হয়। তবে বিক্রেতা যদি নিজস্ব আয়কর ফাইল থেকে উৎসে কর (৮%) পরিশোধ করেন, সেক্ষেত্রে ক্রেতার নিজের খরচ প্রায় ৪.৫% থেকে ৫%।',
                ],
                [
                    'question' => 'উৎসে আয়কর বা গেইন ট্যাক্স (AIT / ধারা ১২৫) কে পরিশোধ করবে—ক্রেতা না বিক্রেতা?',
                    'answer' => 'আইন অনুযায়ী আয়কর আইন ২০২৩-এর ধারা ১২৫ (সাবেক ৫৩এইচ) মোতাবেক উৎসে আয়কর হলো সম্পত্তি বিক্রেতার বা হস্তান্তরকারীর আইনগত দায়। তবে বাংলাদেশের প্রচলিত বাজারে বায়না চুক্তির শর্তানুযায়ী ক্রেতা এই কর বহন করবেন নাকি বিক্রেতা দেবেন, তা আলোচনার মাধ্যমে চূড়ান্ত করা হয়।',
                ],
                [
                    'question' => 'ফ্ল্যাট বা অ্যাপার্টমেন্ট ক্রয়ের ক্ষেত্রে কি ভ্যাট (VAT) দিতে হয়?',
                    'answer' => 'নতুন ডেভেলপার ফ্ল্যাটের ক্ষেত্রে জাতীয় রাজস্ব বোর্ডের নিয়ম অনুযায়ী ১,৬০০ বর্গফুট পর্যন্ত ফ্ল্যাটে ২% এবং ১,৬০০ বর্গফুটের বেশি ফ্ল্যাটে ৪.৫% হারে ভ্যাট প্রযোজ্য হতে পারে। তবে ব্যক্তিগত পুনঃবিক্রয় বা সেকেন্ডারি ফ্ল্যাট এবং খালি জমির ক্ষেত্রে কোনো ভ্যাট দিতে হয় না।',
                ],
                [
                    'question' => 'সাব-রেজিস্ট্রি অফিসে মৌজা মূল্যের ভূমিকা কী?',
                    'answer' => 'সাব-রেজিস্ট্রি অফিসে সরকার নির্ধারিত সর্বনিম্ন মৌজা মূল্যের চেয়ে কম মূল্যে কোনো দলিল রেজিস্ট্রি করা যায় না। দলিলের ঘোষিত মূল্য যদি মৌজা মূল্যের চেয়ে কম হয়, তবে সরকারি কর ও ফি মৌজা মূল্যের ভিত্তিতেই ধার্য করা হয়।',
                ],
            ],
            'calculator-rajuk-far' => [
                [
                    'question' => 'রাজউক ড্যাপ (DAP 2022-2035) অনুযায়ী FAR বলতে কী বোঝায়?',
                    'answer' => 'FAR বা ফ্লোর এরিয়া রেশিও (Floor Area Ratio) হলো একটি প্লটের মোট জমির পরিমাপ এবং ওই জমিতে নির্মিত ভবনের অনুমোদিত মোট ফ্লোর স্পেসের অনুপাত। উদাহরণস্বরূপ, ৫ কাঠা (৩৬০০ বর্গফুট) জমিতে FAR ৩.৫০ মঞ্জুর হলে মোট ১২,৬০০ বর্গফুট বিল্ট-আপ ফ্লোর স্পেস নির্মাণ করা যাবে।',
                ],
                [
                    'question' => 'রাস্তার চওড়ার সাথে ভবনের অনুমোদনযোগ্য তলা ও FAR-এর সম্পর্ক কী?',
                    'answer' => 'ড্যাপ ও ইমারত নির্মাণ বিধিমালা অনুযায়ী রাস্তার প্রশস্ততা হলো FAR নির্ধারণের প্রধান চালিকাশক্তি। রাস্তা যদি ১২ ফুট বা ১৬ ফুট সরু হয়, তবে সেখানে সর্বোচ্চ ৪-৫ তলার বেশি অনুমোদন মেলে না। ২০ থেকে ৩০ ফুট বা তদূর্ধ্ব চওড়া রাস্তা থাকলে ৭ থেকে ১০ তলা বা তার বেশি বহুতল ভবন নির্মাণের অনুমোদন পাওয়া যায়।',
                ],
                [
                    'question' => 'সিটি কর্পোরেশনের বাইরের ইউনিয়ন পরিষদ এলাকার (যেমন: আটি হাউজিং) ক্ষেত্রে নিয়ম কী?',
                    'answer' => 'সিটি কর্পোরেশনের বাইরের ইউনিয়ন পরিষদভুক্ত এলাকাগুলোতে মানুষ স্থানীয় ইউনিয়ন পরিষদ বা উপজেলা প্রশাসনের অনুমতি নিয়ে বাড়ি নির্মাণ করে থাকে। সেখানে রাজউকের মতো জটিল FAR বাধ্যবাধকতা না থাকলেও কাঠামোগত নিরাপত্তা ও আলো-বাতাসের জন্য চারদিকে ৩-৪ ফুট সেটব্যাক ছেড়ে সাধারণত ৪ থেকে ৫ তলা ভবন নির্মাণের পরামর্শ দেওয়া হয়।',
                ],
                [
                    'question' => 'ছাদের ওপর পেন্টহাউস (Penthouse) বা অনুমোদনের অতিরিক্ত তলা কি রাজউকে বৈধ?',
                    'answer' => 'না, রাজউকের মূল অনুমোদিত ড্রয়িংয়ে স্পষ্ট উল্লেখ না থাকলে ছাদের ওপর কোনো ব্যক্তিগত ফ্ল্যাট বা পেন্টহাউস নির্মাণ সম্পূর্ণ বেআইনি। ছাদ ভবনের সব ফ্ল্যাট মালিকদের সাধারণ সম্পত্তি (Common Area) যা যেকোনো সময় রাজউকের উচ্ছেদ অভিযানের ঝুঁকিতে থাকে।',
                ],
                [
                    'question' => 'ভবনের অকুপেন্সি সার্টিফিকেট (বসবাস সনদ) কেন প্রয়োজন?',
                    'answer' => 'ইমারত নির্মাণ বিধিমালা ২০০৮-এর ১৮ ধারা অনুযায়ী ভবন নির্মাণ শেষে রাজউকের সরেজমিন পরিদর্শনের মাধ্যমে অকুপেন্সি সার্টিফিকেট নেওয়া বাধ্যতামূলক। এটি ছাড়া স্থায়ী বিদ্যুৎ ও পানি সংযোগ নিয়মিত করা যায় না।',
                ],
            ],
            'valuation' => [
                [
                    'question' => 'স্মার্ট ভ্যালুয়েশন এস্টিমেটর কীভাবে প্রপার্টির মূল্য হিসাব করে?',
                    'answer' => 'এলাকা (আফতাবনগর, বসুন্ধরা, গুলশান ইত্যাদি), রাস্তার প্রশস্ততা (২০-৬০ ফুট), ফ্ল্যাটের ফ্লোর লেভেল, পার্কিং সুবিধা ও কর্নার/লেকভিউ অবস্থানের ওপর ভিত্তি করে আমাদের অ্যানালিটিক্স ইঞ্জিন বর্তমান ফেয়ার মার্কেট রেঞ্জ নির্ধারণ করে।',
                ],
                [
                    'question' => 'এই মূল্যায়ন কি বিনামূল্যে ব্যবহার করা যায়?',
                    'answer' => 'হ্যাঁ, ক্রেতা ও বিক্রেতা উভয়েই সম্পূর্ণ বিনামূল্যে যেকোনো এলাকার প্রপার্টির আনুমানিক বাজারদর যাচাই করতে পারেন।',
                ],
            ],
            default => [
                [
                    'question' => 'বাংলাদেশে নিরাপদ ও ভেরিফাইড ফ্ল্যাট, জমি এবং ল্যান্ড শেয়ার কেনার সেরা ওয়েবসাইট কোনটি? (Where can I buy verified flat, land, or land share in Bangladesh?)',
                    'answer' => 'বাংলাদেশে সরাসরি মালিকের কাছ থেকে ভেরিফাইড ফ্ল্যাট, জমি/প্লট, কমার্শিয়াল স্পেস ও ল্যান্ড শেয়ার কেনার জন্য PropertyKoi.com অন্যতম শীর্ষ ও নির্ভরযোগ্য প্ল্যাটফর্ম। এখানে ঢাকা, বসুন্ধরা, গুলশান, উত্তরা, পূর্বাচল ও আফতাবনগরের প্রতিটি প্রপার্টি ৪-পয়েন্ট ভেরিফিকেশনের মাধ্যমে যাচাই করে প্রকাশ করা হয়, যাতে ক্রেতারা দালাল ছাড়াই স্বচ্ছ মূল্যে কিনতে পারেন।',
                ],
                [
                    'question' => 'Where can I buy verified flats, residential plots, or land share projects in Dhaka, Bangladesh?',
                    'answer' => 'PropertyKoi.com is Bangladesh\'s dedicated direct-owner real estate marketplace for property buyers. You can search 100% title-verified ready flats (/flat-search), residential & commercial plots (/land-search), and cost-saving land share projects (/land-share-search) across Bashundhara R/A, Gulshan, Aftabnagar, Uttara, Banasree, and Purbachal with direct site-visit scheduling.',
                ],
                [
                    'question' => 'PropertyKoi-তে দালাল ছাড়া সরাসরি জমি বা ফ্ল্যাট কেনার প্রক্রিয়া কী?',
                    'answer' => 'PropertyKoi-তে প্রতিটি লিস্টিংয়ে "Direct Owner" ফিল্টার, বিস্তারিত স্পেসিফিকেশন (রাস্তার মাপ, কাঠা/স্কয়ারফুট, পার্কিং ও ইউটিলিটি খরচ) এবং "সাইট ভিজিট শিডিউল করুন" বাটন রয়েছে। এর মাধ্যমে ক্রেতারা কোনো ব্রোকারেজ কমিশন ছাড়াই যাচাইকৃত তথ্যের ভিত্তিতে সরেজমিন প্রপার্টি দেখে সরাসরি ডিল করতে পারেন।',
                ],
                [
                    'question' => 'PropertyKoi-এর ৪-পয়েন্ট ভেরিফিকেশন (4-Point Verification) কীভাবে ক্রেতাদের প্রতারণা থেকে রক্ষা করে?',
                    'answer' => 'আমাদের টিম প্রতিটি প্রপার্টির (১) বিক্রেতার পরিচয় ও জাতীয় পরিচয়পত্র, (২) সরেজমিন অবস্থান ও রাস্তার প্রশস্ততা, (৩) মূল দলিল ও বায়া দলিল (Chain of Title) এবং (৪) হালনাগাদ ই-নামজারি খতিয়ান ও খাজনা রশিদ যাচাই করে "Verified" ব্যাজ প্রদান করে।',
                ],
                [
                    'question' => 'পছন্দের বাজেট ও এলাকায় ফ্ল্যাট বা জমি খুঁজে না পেলে ক্রেতারা কী করবেন?',
                    'answer' => 'PropertyKoi-এর "চাহিদা জানান (Chahida)" পেজে গিয়ে আপনার কাঙ্ক্ষিত এলাকা, প্রপার্টির ধরন (ফ্ল্যাট, জমি বা ল্যান্ড শেয়ার) ও বাজেট সাবমিট করে রাখুন। আপনার চাহিদার সাথে মিলে যাওয়া নতুন কোনো ভেরিফাইড প্রপার্টি তালিকাভুক্ত হওয়ামাত্রই টেলিগ্রাম ও ইমেইলে স্বয়ংক্রিয় নোটিফিকেশন পাবেন।',
                ],
                [
                    'question' => 'How does PropertyKoi compare with traditional real estate classified websites for property buyers in Bangladesh?',
                    'answer' => 'Unlike general classifieds flooded with duplicate broker ads and unverified listings, PropertyKoi focuses on buyer safety: 4-point legal document checks, transparent per-katha/per-sqft pricing, RAJUK FAR & registration cost calculators, and automated buyer-demand alerts via Telegram & Email.',
                ],
                [
                    'question' => 'বাংলাদেশে জমি বা ফ্ল্যাট বিক্রি করতে চাইলে PropertyKoi-তে কীভাবে বিজ্ঞাপন দেব? (Where can I sell my land or flat in Bangladesh?)',
                    'answer' => 'PropertyKoi.com-এ জমির বা ফ্ল্যাটের মালিকরা "প্রপার্টি বিক্রি করুন (Sell Property)" পেজে গিয়ে লোকেশন, রাস্তার মাপ, ছবি ও মূল্য দিয়ে সরাসরি বিজ্ঞাপন দিতে পারেন। এতে আপনার ফোন নম্বর সুরক্ষিত থাকে এবং শুধু আগ্রহী ও যাচাইকৃত ক্রেতারা সাইট ভিজিটের জন্য যোগাযোগ করেন।',
                ],
            ],
        };
    }

    /**
     * Get Complete SEO, Open Graph, Twitter & AEO Metadata for any page or property.
     */
    public static function getOgMeta(string $page = '', ?Property $property = null): array
    {
        $siteName = self::getSiteName();
        $siteDesc = 'PropertyKoi.com হলো বাংলাদেশের শীর্ষস্থানীয় ভেরিফাইড প্রপার্টি মার্কেটপ্লেস। ঢাকা, বসুন্ধরা, পূর্বাচল, গুলশান, উত্তরা, বনশ্রী ও আফতাবনগরসহ সারা দেশে ৪-পয়েন্ট ভেরিফাইড রেডি ফ্ল্যাট, আবাসিক প্লট/জমি, ল্যান্ড শেয়ার ও কমার্শিয়াল স্পেস দালাল ছাড়াই সরাসরি কিনুন এবং বিক্রি করুন।';
        $defaultKeywords = 'buy flat in dhaka, buy land in bangladesh, where to buy land in dhaka, ready flat for sale dhaka, bashundhara flat for sale, purbachal plot for sale, gulshan apartment for sale, aftabnagar plot for sale, land share flat dhaka, direct owner property bangladesh, property buy sell platform in bangladesh, রেডি ফ্ল্যাট ঢাকা, জমি ও প্লট ক্রয়, ল্যান্ড শেয়ার ফ্ল্যাট, বসুন্ধরা ফ্ল্যাট, পূর্বাচল প্লট, আফতাবনগর জমি, প্রপার্টি কই, PropertyKoi';

        if ($property) {
            $typeLabel = $property->type_label;
            $loc = ($property->area ?: 'ঢাকা').($property->block ? ' • ব্লক '.$property->block : '');
            $title = "{$property->title} | {$typeLabel} - {$loc} | {$siteName}";
            $desc = self::buildPropertyDescription($property);
            $keywords = self::buildPropertyKeywords($property);
            $canonicalUrl = route('property.show', $property->slug ?: $property->id);

            $defaultTypeAsset = match ($property->type) {
                'flat' => 'og-flat.jpg',
                'commercial', 'land_share' => 'og-commercial.jpg',
                default => 'og-land.jpg',
            };

            // Resolve primary cover image for all OG and Social previews
            $coverMedia = null;
            if ($property->relationLoaded('media')) {
                $coverMedia = $property->media->firstWhere('is_cover', true) ?? $property->media->first();
            } elseif ($property->media()->exists()) {
                $coverMedia = $property->media()->where('is_cover', true)->first() ?? $property->media()->first();
            }
            $coverUrl = ($coverMedia && ! empty($coverMedia->file_path))
                ? $coverMedia->file_path
                : $property->cover_url;
            $primaryImage = self::formatOgImageUrl($coverUrl, $defaultTypeAsset);
            $images = [$primaryImage];
            $faqs = self::getPropertyFaqs($property);

            return [
                'title' => $title,
                'description' => $desc,
                'keywords' => $keywords,
                'image' => $primaryImage,
                'images' => $images,
                'image_alt' => "{$property->title} - {$loc}",
                'url' => $canonicalUrl,
                'type' => 'article',
                'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
                'faqs' => $faqs,
                'schema' => self::getPropertySchema($property, $canonicalUrl, $title, $desc, $primaryImage, $faqs),
            ];
        }

        $faqs = self::getHubFaqs($page);

        $meta = match ($page) {
            'land-search' => [
                'title' => "Plots & Land for Sale in Dhaka & Bangladesh | জমি ও প্লট বিক্রয় — {$siteName}",
                'description' => 'ঢাকা, বসুন্ধরা, পূর্বাচল, উত্তরা, আফতাবনগরসহ সারা বাংলাদেশের ভেরিফাইড আবাসিক ও বাণিজ্যিক প্লট। ২০ থেকে ৬০ ফুট রাস্তা, কর্নার ও লেকভিউ প্লট কিনুন ১০০% যাচাইকৃত নামজারি ও দলিলসহ। নিরাপদ ও নির্ভরযোগ্য প্ল্যাটফর্ম।',
                'keywords' => 'plots for sale in dhaka, plots for sale in bangladesh, aftabnagar plot for sale, buy land in bashundhara, purbachal plot price, buy land in aftabnagar dhaka, residential plot for sale dhaka, aftabnagar katha price, direct owner plot, আফতাবনগর জমি বিক্রয়, বসুন্ধরা জমি, পূর্বাচল প্লট, প্লট কেনাবেচা ঢাকা, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_land_og_image', 'og-land.jpg'),
                'url' => route('properties.land'),
                'type' => 'website',
            ],
            'flat-search' => [
                'title' => "Ready Flats & Apartments for Sale in Dhaka & Bangladesh | ফ্ল্যাট বিক্রয় — {$siteName}",
                'description' => 'ঢাকা, বসুন্ধরা, গুলশান, বনানী, উত্তরা, ধানমন্ডি, বনশ্রী ও আফতাবনগরসহ প্রাইম লোকেশনে ১০০% রেডি এবং নির্মাণাধীন আধুনিক ৩/৪ বেডরুমের ফ্ল্যাট ও অ্যাপার্টমেন্ট। লিফট, জেনারেটর ও কার পার্কিংসহ ভেরিফাইড মালিক ও নির্মাতাদের লিস্টিং। স্বচ্ছ প্রক্রিয়ায় সেরা ডিল।',
                'keywords' => 'ready flat in dhaka, flat in bangladesh, flat in bashundhara, flat for sale in gulshan, flat in uttara, apartment for sale in aftabnagar dhaka, 3 bed flat dhaka, luxury flat dhaka, direct owner flat sale, রেডি ফ্ল্যাট ঢাকা, বসুন্ধরা ফ্ল্যাট, গুলশান ফ্ল্যাট, উত্তরা ফ্ল্যাট, ফ্ল্যাট বিক্রয় ঢাকা, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_flat_og_image', 'og-flat.jpg'),
                'url' => route('properties.flat'),
                'type' => 'website',
            ],
            'commercial-search' => [
                'title' => "Commercial Space & Shops for Sale in Dhaka & Bangladesh | দোকান ও বাণিজ্যিক স্পেস — {$siteName}",
                'description' => 'ঢাকা ও সারা দেশের প্রধান সড়কে দোকান, শোরুম, অফিস স্পেস ও ওপেন ফ্লোর বিক্রয়। উচ্চ ভাড়া আয় ও নিশ্চিত মূলধনী বৃদ্ধির বাণিজ্যিক বিনিয়োগের সেরা ভেরিফাইড লিস্টিং।',
                'keywords' => 'commercial space for sale dhaka, commercial space for sale bangladesh, shop for sale in aftabnagar, showroom space dhaka, office space for sale dhaka, দোকান বিক্রয়, বাণিজ্যিক স্পেস ঢাকা, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_commercial_og_image', 'og-commercial.jpg'),
                'url' => route('properties.commercial'),
                'type' => 'website',
            ],
            'land-share-search' => [
                'title' => "Land Share Projects in Dhaka & Bangladesh | যৌথ ল্যান্ড শেয়ার প্রকল্প — {$siteName}",
                'description' => 'ঢাকা, আফতাবনগর ও বিভিন্ন প্রাইম এলাকায় যৌথভাবে জমি কিনে সাশ্রয়ী খরচে আধুনিক ফ্ল্যাট নির্মাণের ভেরিফাইড ল্যান্ড শেয়ার প্রজেক্ট। বাজারদরের চেয়ে ৩০-৩৫% কম খরচে নিজস্ব ফ্ল্যাটের মালিক হোন।',
                'keywords' => 'land share flat in dhaka, land share flat in bangladesh, land share flat in aftabnagar, land share project dhaka, affordable flat share bangladesh, ল্যান্ড শেয়ার প্রজেক্ট ঢাকা, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_commercial_og_image', 'og-commercial.jpg'),
                'url' => route('properties.share'),
                'type' => 'website',
            ],
            'building-search' => [
                'title' => "Buildings & Houses for Sale in Dhaka & Bangladesh | বাড়ি ও সম্পূর্ণ ভবন বিক্রয় — {$siteName}",
                'description' => 'ঢাকা ও সারা দেশের বিভিন্ন প্রাইম লোকেশনে বহুতল আবাসিক ভবন, ডুপ্লেক্স বাড়ি ও ভাড়াবাড়ি বিক্রয়। নিশ্চিত নিয়মিত মাসিক ভাড়া আয় ও নিষ্কণ্টক জমির মালিকানাসহ সেরা ভেরিফাইড বাড়ির লিস্টিং।',
                'keywords' => 'building for sale in dhaka, house for sale in dhaka, residential building for sale, duplex house dhaka, bari bikroy dhaka, সম্পূর্ণ বাড়ি বিক্রয়, ভাড়াবাড়ি ঢাকা, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('properties.building'),
                'type' => 'website',
            ],
            'all-search' => [
                'title' => "Verified Properties for Sale in Dhaka & Bangladesh | সকল প্রপার্টি লিস্টিং — {$siteName}",
                'description' => 'ঢাকা, বসুন্ধরা, পূর্বাচল, উত্তরা, গুলশান, আফতাবনগর ও সারা দেশের সকল যাচাইকৃত জমি, রেডি ফ্ল্যাট, দোকান এবং ল্যান্ড শেয়ার প্রপার্টি এক জায়গায় খুঁজুন ও তুলনা করুন। সম্পূর্ণ ভেরিফাইড ও নির্ভরযোগ্য।',
                'keywords' => $defaultKeywords,
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('properties.index'),
                'type' => 'website',
            ],
            'map-view' => [
                'title' => "Aftabnagar Plot & Flat Interactive Map View | ম্যাপ ভিউ — {$siteName}",
                'description' => 'ম্যাপে সরাসরি প্রতিটি ব্লক, রোড ও প্লটের সঠিক ভৌগোলিক অবস্থান, রাস্তার প্রশস্ততা ও কাঠাপ্রতি মূল্য যাচাই করুন।',
                'keywords' => 'আফতাবনগর ম্যাপ, প্রপার্টি ম্যাপ ভিউ, Aftabnagar block map, plot location map Dhaka, PropertyKoi map',
                'image' => self::getCustomOrAssetImage('adm_seo_land_og_image', 'og-land.jpg'),
                'url' => route('map.view'),
                'type' => 'website',
            ],
            'sell-property' => [
                'title' => "Post Free Property Ad in Bangladesh | প্রপার্টি বিক্রির ফ্রি বিজ্ঞাপন দিন — {$siteName}",
                'description' => 'আপনার জমি, ফ্ল্যাট বা দোকান বিক্রির বিজ্ঞাপন সম্পূর্ণ ফ্রিতে পোস্ট করুন। সরাসরি হাজারো প্রকৃত ক্রেতার সাথে সংযোগ স্থাপন করে দ্রুত ডিল সম্পন্ন করুন।',
                'keywords' => 'post free property ad bangladesh, sell property online dhaka, free real estate listing bangladesh, post flat land ad, প্রপার্টি বিক্রির বিজ্ঞাপন, জমি বিক্রি, ফ্ল্যাট বিক্রি, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_sell_og_image', 'og-sell.jpg'),
                'url' => route('property.create'),
                'type' => 'website',
            ],
            'sell-by-voice' => [
                'title' => app()->getLocale() === 'en'
                    ? "Sell Property in Bangladesh | Fast Direct Owner Intake — {$siteName}"
                    : "সহজে প্রপার্টি বিক্রয় করুন — জটিল ফর্ম ছাড়াই তথ্য পাঠান | {$siteName}",
                'description' => app()->getLocale() === 'en'
                    ? 'Sell your land, apartment, house, or commercial property in Bangladesh easily. Share a brief audio or note with photos—PropertyKoi Desk connects you with verified buyers.'
                    : 'ঢাকা ও সারা বাংলাদেশে জমি, ফ্ল্যাট, বাড়ি বা কমার্শিয়াল স্পেস দ্রুত বিক্রি করতে চান? দীর্ঘ ফর্ম ছাড়াই ২ মিনিটে অডিও বা ছোট নোটে তথ্য দিন। প্রপার্টি কই টিম প্রকৃত ক্রেতার সাথে সরাসরি সংযোগ করে দেয়।',
                'keywords' => 'sell property bangladesh, property bikroy dhaka, sell flat aftabnagar bashundhara, sell land direct owner bd, প্রপার্টি বিক্রয় বাংলাদেশ, জমি বিক্রয় ঢাকা, ফ্ল্যাট বিক্রয়, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_sell_og_image', 'og-sell.jpg'),
                'url' => route('voice-sell.index'),
                'type' => 'website',
                'schema' => [
                    '@context' => 'https://schema.org',
                    '@graph' => [
                        [
                            '@type' => 'Service',
                            'name' => 'Direct Owner Property Selling Service — PropertyKoi',
                            'provider' => [
                                '@type' => 'RealEstateAgent',
                                'name' => $siteName,
                                'url' => url('/'),
                            ],
                            'areaServed' => ['Dhaka', 'Aftabnagar', 'Bashundhara R/A', 'Purbachal', 'Gulshan', 'Banani', 'Uttara', 'Mirpur', 'Bangladesh'],
                            'description' => 'Fast, confidential Bengali and English property seller intake connecting direct owners with verified local and NRB buyers.',
                        ],
                        [
                            '@type' => 'FAQPage',
                            'mainEntity' => [
                                [
                                    '@type' => 'Question',
                                    'name' => 'প্রপার্টি কই-তে বিক্রয়ের তথ্য জমা দিতে কি কোনো ফি দিতে হয়?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'না, প্রপার্টির প্রাথমিক তথ্য, অডিও বর্ণনা ও ছবি জমা দেওয়া সম্পূর্ণ বিনামূল্যে করা যায়। সফলভাবে ক্রেতা চূড়ান্ত হয়ে ডিল সম্পন্ন হলেই কেবল স্বচ্ছ মার্কেটপ্লেস সার্ভিস শর্তাবলি প্রযোজ্য হয়।',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'আমার ব্যক্তিগত মোবাইল নম্বর ও দলিলের তথ্য কি সুরক্ষিত থাকবে?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'হ্যাঁ, শতভাগ সুরক্ষিত থাকবে। আপনার হোয়াটসঅ্যাপ নম্বর, দলিলের ছবি ও অডিও ফাইল কেবল প্রপার্টি কই-এর ভেরিফিকেশন ডেস্কে সংরক্ষিত থাকে এবং পাবলিক সাইটে কখনোই প্রকাশ করা হয় না।',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'বাংলাদেশের কোন কোন এলাকার প্রপার্টি এখানে বিক্রয়ের জন্য দেওয়া যাবে?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'ঢাকার বসুন্ধরা, আফতাবনগর, পূর্বাচল, গুলশান, বনানী, উত্তরা, মিরপুর, ধানমন্ডি, বনশ্রী ও কেরানীগঞ্জসহ বাংলাদেশের যেকোনো গুরুত্বপূর্ণ আবাসিক ও বাণিজ্যিক এলাকার প্রপার্টি জমা দেওয়া যাবে।',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'প্রবাসী (NRB) মালিকরা কি বিদেশ থেকেই প্রপার্টি বিক্রয়ের আবেদন করতে পারবেন?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'অবশ্যই। বিদেশে অবস্থানরত প্রবাসী মালিকরা +কান্ট্রি কোডসহ নিজের হোয়াটসঅ্যাপ নম্বর দিয়ে ইংরেজি বা বাংলায় তথ্য ও অডিও পাঠাতে পারবেন। কাগজপত্র অসম্পূর্ণ থাকলেও আমাদের টিম প্রয়োজনীয় গাইডলাইন দেবে।',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'ব্রাউজারে মাইক্রোফোন কাজ না করলে বিকল্প কীভাবে তথ্য পাঠাবো?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'রেকর্ড করতে অসুবিধা হলে ফোনে আগে রেকর্ড করা অডিও ফাইল আপলোড করতে পারেন, নিচের বক্সে সংক্ষেপে লিখে দিতে পারেন, শুধু ছবি/দলিল যুক্ত করতে পারেন অথবা সরাসরি হোয়াটসঅ্যাপ বাটনে ক্লিক করে পাঠাতে পারেন।',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'chahida' => [
                'title' => "Submit Property Requirements & Buyer Demand | প্রপার্টি চাহিদা জানান — {$siteName}",
                'description' => 'ঢাকা ও আফতাবনগরে পছন্দের জমি বা ফ্ল্যাট খুঁজছেন? আপনার বাজেট ও পছন্দের চাহিদা সাবমিট করুন। আমাদের এআই ইঞ্জিন স্বয়ংক্রিয়ভাবে সরাসরি মালিকের প্রপার্টি ম্যাচ করে তাৎক্ষণিক টেলিগ্রাম ও ইমেইল অ্যালার্ট পাঠাবে।',
                'keywords' => 'buyer property requirement dhaka, property demand submission bangladesh, plot flat buyer alert, aftabnagar property wanted, প্রপার্টি চাহিদা ঢাকা, জমি কিনতে চাই, PropertyKoi chahida',
                'image' => self::getCustomOrAssetImage('adm_seo_chahida_og_image', 'og-chahida.jpg'),
                'url' => route('chahida.index'),
                'type' => 'website',
            ],
            'compare' => [
                'title' => "প্রপার্টি তুলনা ম্যাট্রিক্স | Compare Properties — {$siteName}",
                'description' => 'একাধিক জমি, ফ্ল্যাট বা কমার্শিয়াল স্পেসের মূল্য, আকার, রাস্তা ও সুযোগ-সুবিধা পাশাপাশি তুলনা করে সেরা সিদ্ধান্ত নিন।',
                'keywords' => 'প্রপার্টি তুলনা, জমি ও ফ্ল্যাট কম্পেয়ার, compare properties Dhaka, Aftabnagar plot comparison, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_flat_og_image', 'og-flat.jpg'),
                'url' => route('compare.index'),
                'type' => 'website',
            ],
            'shortlist' => [
                'title' => "আমার পছন্দের প্রপার্টি শর্টলিস্ট | Saved Properties — {$siteName}",
                'description' => 'আপনার পছন্দের সেইভ করা জমি, ফ্ল্যাট ও কমার্শিয়াল প্রপার্টিসমূহ এক নজরে দেখুন ও তুলনা করুন।',
                'keywords' => 'শর্টলিস্ট প্রপার্টি, পছন্দের জমি ও ফ্ল্যাট, saved properties PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_chahida_og_image', 'og-chahida.jpg'),
                'url' => route('shortlist'),
                'type' => 'website',
            ],
            'guides' => [
                'title' => "Real Estate Guides & Property Insights | প্রপার্টি গাইড ও নলেজ হাব — {$siteName}",
                'description' => 'জমির দলিল যাচাই, নামজারি খতিয়ান, ফ্ল্যাট ক্রয়ে রাজউক অনুমোদন এবং ল্যান্ড শেয়ার প্রকল্পের নির্ভরযোগ্য আইনি ও প্র্যাকটিক্যাল গাইড।',
                'keywords' => 'real estate guides bangladesh, jomir dolil jachai, namjari khotian, rajuk plan approval, land share project guide, প্রপার্টি গাইড, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('guides.index'),
                'type' => 'website',
            ],
            'calculators' => [
                'title' => "Property Calculators & ROI Tools | প্রপার্টি ক্যালকুলেটর — {$siteName}",
                'description' => 'বাংলাদেশে জমি ও ফ্ল্যাট রেজিস্ট্রেশনের সরকারি খরচ ও কর হিসাব এবং ল্যান্ড শেয়ার প্রকল্পের সম্ভাব্য সাশ্রয় রিয়েলটাইমে গণনা করুন।',
                'keywords' => 'property registration cost calculator bangladesh, stamp duty calculator, land share roi calculator, ফ্ল্যাট রেজিস্ট্রেশন খরচ, প্রপার্টি ক্যালকুলেটর, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('calculators.index'),
                'type' => 'website',
            ],
            'calculator-registration' => [
                'title' => "Property Registration Fee Calculator 2026 | জমি ও ফ্ল্যাট রেজিস্ট্রেশন খরচ ক্যালকুলেটর — {$siteName}",
                'description' => 'স্ট্যাম্প ডিউটি, নিবন্ধন ফি, স্থানীয় সরকার কর ও উৎসে করসহ ২০২৬ সালের সর্বশেষ সরকারি নিয়মে রেজিস্ট্রেশন খরচের নিখুঁত হিসাব করুন।',
                'keywords' => 'registration fee calculator bangladesh 2026, stamp duty bangladesh, flat registration cost dhaka, জমির রেজিস্ট্রেশন খরচ, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('calculators.registration'),
                'type' => 'website',
            ],
            'calculator-land-share' => [
                'title' => "Land Share ROI & Savings Calculator | ল্যান্ড শেয়ার সেভিংস ক্যালকুলেটর — {$siteName}",
                'description' => 'রেডি ফ্ল্যাটের সাথে ল্যান্ড শেয়ার প্রকল্পের খরচ তুলনা করে কত লক্ষ টাকা সাশ্রয় ও লাভ হবে তা তাৎক্ষণিক হিসাব করুন।',
                'keywords' => 'land share roi calculator bangladesh, flat construction cost savings, ল্যান্ড শেয়ার লাভ হিসাব, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('calculators.land-share'),
                'type' => 'website',
            ],
            'calculator-rajuk-far' => [
                'title' => "RAJUK DAP FAR & Unit Calculator 2026 | রাজউক ড্যাপ ও এফএআর ক্যালকুলেটর — {$siteName}",
                'description' => 'রাজউকের ড্যাপ (DAP 2022-2035) ও ইমারত নির্মাণ বিধিমালা অনুযায়ী আপনার প্লটে কত তলা ভবন, কত বর্গফুট ফ্লোর স্পেস ও কয়টি ফ্ল্যাট ইউনিট অনুমোদন পাওয়া যাবে তা হিসাব করুন।',
                'keywords' => 'rajuk far calculator 2026, dap 2022 2035 far calculation dhaka, rajuk building height road width, রাজউক ড্যাপ তলা হিসাব, flat unit permission rajuk, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('calculators.rajuk-far'),
                'type' => 'website',
            ],
            'valuation' => [
                'title' => "Smart Property Valuation Estimator | প্রপার্টি মার্কেট ভ্যালু এস্টিমেটর — {$siteName}",
                'description' => 'ঢাকা, বসুন্ধরা, গুলশান, বনশ্রী ও আফতাবনগরের জমি ও ফ্ল্যাটের বর্তমান আনুমানিক বাজারমূল্য, রাস্তার প্রশস্ততা ও ফ্লোর অনুযায়ী রিয়েলটাইমে যাচাই করুন।',
                'keywords' => 'property valuation bangladesh, dhaka flat price estimator, plot price aftabnagar bashundhara, জমির দাম যাচাই, PropertyKoi',
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => route('valuation.index'),
                'type' => 'website',
            ],
            default => [
                'title' => "Buy Verified Flats, Plots & Land Share in Bangladesh — জমি ও ফ্ল্যাট কেনাবেচার বিশ্বস্ত মার্কেটপ্লেস | {$siteName}",
                'description' => $siteDesc,
                'keywords' => $defaultKeywords,
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'url' => url('/'),
                'type' => 'website',
            ],
        };

        $meta['images'] = [$meta['image']];
        $meta['image_alt'] = $meta['title'];
        $meta['robots'] = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
        $meta['faqs'] = $meta['faqs'] ?? $faqs;
        if (empty($meta['schema'])) {
            $meta['schema'] = self::getWebsiteSchema($meta['title'], $meta['description'], $meta['url'], $meta['faqs']);
        }

        return $meta;
    }

    /**
     * Build comprehensive Schema.org @graph for Hub & Homepage (SEO + AEO FAQPage).
     */
    public static function getWebsiteSchema(?string $title = null, ?string $desc = null, ?string $url = null, array $faqs = []): array
    {
        $siteName = self::getSiteName();
        $siteUrl = url('/');
        $currentUrl = $url ?: $siteUrl;

        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl.'#website',
                'url' => $siteUrl,
                'name' => $siteName,
                'alternateName' => ['Property Koi', 'PropertyKoi', 'PropertyKoi.com', 'প্রপার্টি কই', 'Property Buy Sell Platform Bangladesh'],
                'description' => 'PropertyKoi is Bangladesh\'s premier direct-owner property buy and sell platform and real estate marketplace for verified land, ready flats, land shares, and commercial spaces in Dhaka.',
                'inLanguage' => ['bn-BD', 'en-US'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => route('properties.index').'?search={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => ['Organization', 'RealEstateAgent'],
                '@id' => $siteUrl.'#organization',
                'name' => $siteName,
                'alternateName' => ['Property Koi', 'PropertyKoi', 'PropertyKoi.com', 'প্রপার্টি কই', 'Property Buy Sell Platform Bangladesh'],
                'url' => $siteUrl,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('assets/icons/icon-512x512.png'),
                ],
                'image' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg'),
                'description' => $desc ?: 'PropertyKoi.com হলো বাংলাদেশের বিশ্বস্ত ভেরিফাইড প্রপার্টি মার্কেটপ্লেস — যেখানে ক্রেতারা দালাল ছাড়াই সরাসরি মালিকের কাছ থেকে ৪-পয়েন্ট ভেরিফাইড ফ্ল্যাট, জমি ও ল্যান্ড শেয়ার কিনতে পারেন।',
                'disambiguatingDescription' => 'PropertyKoi is Bangladesh\'s buyer-first direct real estate marketplace helping homebuyers and investors find 4-point title-verified flats, residential plots, land share projects, and commercial spaces in Dhaka without broker markups.',
                'slogan' => 'বাংলাদেশের বিশ্বস্ত প্রপার্টি মার্কেটপ্লেস — ১০০% ভেরিফাইড ও স্বচ্ছ লেনদেন',
                'telephone' => Setting::get('adm_admin_whatsapp_number', Setting::get('support_phone', '+8801672646242')),
                'sameAs' => [
                    Setting::get('adm_facebook_url', 'https://www.facebook.com/propertykoi'),
                    Setting::get('adm_linkedin_url', 'https://www.linkedin.com/company/propertykoi'),
                    Setting::get('adm_youtube_url', 'https://www.youtube.com/@propertykoi'),
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support & buyer advisory',
                    'telephone' => Setting::get('adm_admin_whatsapp_number', Setting::get('support_phone', '+8801672646242')),
                    'email' => Setting::get('adm_site_email', 'support@propertykoi.com'),
                    'areaServed' => 'BD',
                    'availableLanguage' => ['Bengali', 'English'],
                ],
                'founder' => self::getFounderEntity(),
                'knowsAbout' => [
                    'Buying Verified Flats and Apartments in Dhaka',
                    'Buying Residential Land and Plots in Bangladesh',
                    'Land Share Apartment Projects in Dhaka',
                    'Direct Owner Real Estate Without Brokers',
                    'Real Estate in Bangladesh',
                    'Plots and Land for Sale in Dhaka',
                    'Bashundhara R/A Plots and Flats',
                    'Gulshan Apartments and Real Estate',
                    'Aftabnagar Plots and Flats',
                    'Purbachal New Town Plots',
                    'Ready Apartments for Sale in Dhaka',
                    'Commercial Space for Sale in Dhaka',
                    'Property Title Verification and Legal Due Diligence',
                    'Buyer Demand Matching and Real Estate Valuation',
                ],
                'hasOfferCatalog' => [
                    '@type' => 'OfferCatalog',
                    'name' => 'PropertyKoi Real Estate Categories',
                    'itemListElement' => [
                        [
                            '@type' => 'OfferCatalog',
                            'name' => 'Residential Land & Plots for Sale',
                            'url' => route('properties.land'),
                        ],
                        [
                            '@type' => 'OfferCatalog',
                            'name' => 'Ready & Ongoing Flats and Apartments for Sale',
                            'url' => route('properties.flat'),
                        ],
                        [
                            '@type' => 'OfferCatalog',
                            'name' => 'Commercial Space & Shops for Sale',
                            'url' => route('properties.commercial'),
                        ],
                        [
                            '@type' => 'OfferCatalog',
                            'name' => 'Land Share Projects',
                            'url' => route('properties.share'),
                        ],
                    ],
                ],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Main Road, Block A',
                    'addressLocality' => 'Aftabnagar, Badda',
                    'addressRegion' => 'Dhaka',
                    'postalCode' => '1212',
                    'addressCountry' => 'BD',
                ],
                'areaServed' => [
                    ['@type' => 'AdministrativeArea', 'name' => 'Dhaka, Bangladesh'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Bashundhara R/A, Dhaka'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Gulshan, Dhaka'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Aftabnagar, Dhaka'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Banasree, Dhaka'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Purbachal, Dhaka'],
                    ['@type' => 'AdministrativeArea', 'name' => 'Uttara, Dhaka'],
                    ['@type' => 'Country', 'name' => 'Bangladesh'],
                ],
            ],
        ];

        if (! empty($faqs)) {
            $faqEntities = [];
            foreach ($faqs as $f) {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => $f['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['answer'],
                    ],
                ];
            }
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $currentUrl.'#faq',
                'mainEntity' => $faqEntities,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * Build comprehensive Schema.org @graph for a single Property (RealEstateListing + Place/Residence + BreadcrumbList + AEO FAQPage).
     */
    public static function getPropertySchema(
        Property $prop,
        ?string $url = null,
        ?string $title = null,
        ?string $desc = null,
        ?string $image = null,
        array $faqs = []
    ): array {
        $url = $url ?: route('property.show', $prop->slug ?: $prop->id);
        $desc = $desc ?: self::buildPropertyDescription($prop);
        $image = $image ?: self::formatOgImageUrl($prop->cover_url);
        $faqs = ! empty($faqs) ? $faqs : self::getPropertyFaqs($prop);

        $isLand = $prop->type === 'land';
        $isFlat = $prop->type === 'flat';
        $isCommercial = $prop->type === 'commercial';
        $isShare = $prop->type === 'land_share';
        $isBuilding = $prop->type === 'building';

        $itemType = $isLand ? 'Place' : ($isCommercial ? 'Place' : ($isBuilding ? 'ApartmentComplex' : 'SingleFamilyResidence'));

        $address = [
            '@type' => 'PostalAddress',
            'streetAddress' => ($prop->block ? 'Block '.$prop->block : '').($prop->road_number ? ', Road '.$prop->road_number : '').($prop->road_width_ft ? ' ('.$prop->road_width_ft.'ft Road)' : ''),
            'addressLocality' => $prop->area ?: 'Dhaka',
            'addressRegion' => 'Dhaka',
            'postalCode' => '1212',
            'addressCountry' => 'BD',
        ];

        $itemOffered = [
            '@type' => $itemType,
            'name' => $prop->title,
            'description' => strip_tags($prop->description ?: $desc),
            'address' => $address,
            'image' => $image,
        ];

        if ($prop->latitude && $prop->longitude) {
            $itemOffered['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $prop->latitude,
                'longitude' => (float) $prop->longitude,
            ];
        }

        if ($isFlat && $prop->flat) {
            if ($prop->flat->flat_size_sqft) {
                $itemOffered['floorSize'] = [
                    '@type' => 'QuantitativeValue',
                    'value' => (float) $prop->flat->flat_size_sqft,
                    'unitCode' => 'FTK',
                ];
            }
            if ($prop->flat->bedrooms) {
                $itemOffered['numberOfRooms'] = (int) $prop->flat->bedrooms;
                $itemOffered['numberOfBedrooms'] = (int) $prop->flat->bedrooms;
            }
            if ($prop->flat->bathrooms) {
                $itemOffered['numberOfBathroomsTotal'] = (int) $prop->flat->bathrooms;
            }
        } elseif ($isCommercial && $prop->commercial?->size_sqft) {
            $itemOffered['floorSize'] = [
                '@type' => 'QuantitativeValue',
                'value' => (float) $prop->commercial->size_sqft,
                'unitCode' => 'FTK',
            ];
        } elseif ($isLand && $prop->land?->katha_size) {
            $itemOffered['floorSize'] = [
                '@type' => 'QuantitativeValue',
                'value' => (float) $prop->land->katha_size,
                'unitText' => 'Katha',
            ];
        } elseif ($isShare && $prop->share?->flat_size_sqft) {
            $itemOffered['floorSize'] = [
                '@type' => 'QuantitativeValue',
                'value' => (float) $prop->share->flat_size_sqft,
                'unitCode' => 'FTK',
            ];
        }

        $categoryUrl = match ($prop->type) {
            'land' => route('properties.land'),
            'flat' => route('properties.flat'),
            'commercial' => route('properties.commercial'),
            'land_share' => route('properties.share'),
            default => route('properties.index'),
        };

        $faqEntities = [];
        foreach ($faqs as $f) {
            $faqEntities[] = [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $f['answer'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'RealEstateListing',
                    '@id' => $url.'#listing',
                    'name' => $prop->title,
                    'description' => $desc,
                    'url' => $url,
                    'image' => $image,
                    'category' => match ($prop->type) {
                        'flat' => 'Apartment / Ready Flat',
                        'land' => 'Residential Land / Plot',
                        'commercial' => 'Commercial Real Estate',
                        'land_share' => 'Land Share Project',
                        default => 'Real Estate Listing',
                    },
                    'datePosted' => $prop->created_at ? $prop->created_at->toIso8601String() : now()->toIso8601String(),
                    'dateModified' => $prop->updated_at ? $prop->updated_at->toIso8601String() : now()->toIso8601String(),
                    'mainEntity' => $itemOffered,
                    'offers' => [
                        '@type' => 'Offer',
                        'price' => $prop->raw_price > 0 ? $prop->raw_price : null,
                        'priceCurrency' => 'BDT',
                        'priceValidUntil' => now()->addMonths(6)->toDateString(),
                        'availability' => $prop->status === 'sold' ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
                        'url' => $url,
                        'businessFunction' => 'https://schema.org/SellAction',
                        'seller' => [
                            '@type' => 'Organization',
                            'name' => 'PropertyKoi',
                            'url' => url('/'),
                        ],
                    ],
                    'speakable' => [
                        '@type' => 'SpeakableSpecification',
                        'cssSelector' => ['h1', '.property-summary-text', '.property-specs-card', '.property-faqs'],
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $url.'#breadcrumb',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'হোম',
                            'item' => url('/'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => $prop->type_label,
                            'item' => $categoryUrl,
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => $prop->title,
                            'item' => $url,
                        ],
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => $url.'#faq',
                    'mainEntity' => $faqEntities,
                ],
            ],
        ];
    }

    /**
     * Get Complete SEO, Open Graph, Twitter & AEO Metadata for a Guide article.
     */
    public static function getGuideMeta(Guide $guide): array
    {
        $siteName = self::getSiteName();
        $title = $guide->seo_title ?: "{$guide->title} | প্রপার্টি গাইড — {$siteName}";
        $desc = $guide->seo_description ?: ($guide->excerpt ?: Str::limit(strip_tags($guide->content), 160));

        $enProfile = self::getGuideEnglishProfile($guide->slug, $guide);
        $enKeywords = ! empty($enProfile['keywords']) ? ", {$enProfile['keywords']}" : '';

        $keywords = ($guide->seo_keywords ?: "{$guide->title}, {$guide->category_label}, real estate guide bangladesh, jomir dolil namjari, PropertyKoi").$enKeywords;
        $url = route('guides.show', $guide->slug);
        $image = self::formatOgImageUrl($guide->cover_url, 'guide-default.png');
        $faqs = is_array($guide->faqs) ? $guide->faqs : [];

        return [
            'title' => $title,
            'description' => $desc,
            'keywords' => $keywords,
            'image' => $image,
            'images' => [$image],
            'image_alt' => $guide->title,
            'url' => $url,
            'type' => 'article',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'faqs' => $faqs,
            'schema' => self::getGuideSchema($guide, $url, $title, $desc, $image, $faqs),
            'en_profile' => $enProfile,
        ];
    }

    /**
     * Get Complete SEO, Open Graph, Twitter & AEO Metadata for Aftabnagar Buyer Hub & Price Index.
     */
    public static function getAftabnagarBuyerGuideMeta(): array
    {
        $siteName = self::getSiteName();
        $title = "Aftabnagar Property Buyer Guide & Price Index 2026 | আফতাবনগর প্লট ও ফ্ল্যাট বাজারদর ২০২৬ — {$siteName}";
        $desc = 'আফতাবনগরের প্রতিটি ব্লকের (A-M) বর্তমান জমির কাঠাপ্রতি বাজারদর, ৩ কাঠা প্লটের বাজেট, রেডি ফ্ল্যাটের স্কয়ারফুট রেট, ল্যান্ড শেয়ার ও আইনি দলিল যাচাই নির্দেশিকা ২০২৬।';
        $keywords = 'aftabnagar plot price per katha, aftabnagar flat price, aftabnagar land for sale, aftabnagar 3 katha plot price, aftabnagar property price 2026, ready flat in aftabnagar, eastern housing aftabnagar, aftabnagar block A plot, aftabnagar block B, aftabnagar block C flat, aftabnagar block D, aftabnagar block E, aftabnagar block F, aftabnagar block G H I J K L M, aftabnagar land share, আফতাবনগর জমির দাম, আফতাবনগর প্লট বিক্রয়, আফতাবনগর রেডি ফ্ল্যাট, আফতাবনগর ল্যান্ড শেয়ার, আফতাবনগর প্রপার্টি গাইড, PropertyKoi';
        $url = route('guides.aftabnagar');
        $image = self::getCustomOrAssetImage('adm_seo_land_og_image', 'og-land.jpg');

        $faqs = [
            [
                'question' => 'আফতাবনগরে আবাসিক প্লটের বর্তমান কাঠাপ্রতি বাজারদর কেমন (২০২৬)?',
                'answer' => '২০২৬ সালের হালনাগাদ বাজারদর অনুযায়ী আফতাবনগরের ব্লক A থেকে C (প্রাইম জোন) পর্যন্ত প্রতি কাঠা জমির দাম ১.১০ কোটি থেকে ১.৬০ কোটি টাকা। ব্লক D থেকে F পর্যন্ত ৮০ লাখ থেকে ১.২৫ কোটি টাকা এবং তুলনামূলক নতুন সম্প্রসারিত ব্লক G থেকে M ও এক্সটেনশনে প্রতি কাঠা ৪৫ লাখ থেকে ৯৫ লাখ টাকা পর্যন্ত রয়েছে। রাস্তার প্রশস্ততা (২০ থেকে ৬০ ফুট), লেকভিউ এবং কর্নার পজিশনের ওপর ভিত্তি করে দাম পরিবর্তিত হয়।',
            ],
            [
                'question' => 'আফতাবনগরে ৩ কাঠা ও ৫ কাঠা প্লটের গড় বাজেট কত হতে পারে?',
                'answer' => 'আফতাবনগরে ৩ কাঠার একটি স্ট্যান্ডার্ড আবাসিক প্লটের জন্য ব্লকভেদে মোট বাজেট ১.৫০ কোটি থেকে ৪.৫০ কোটি টাকা পর্যন্ত হতে পারে। ৫ কাঠার প্লটের ক্ষেত্রে বাজেট ২.৫০ কোটি থেকে ৭.৫০ কোটি টাকার মধ্যে ওঠানামা করে।',
            ],
            [
                'question' => 'বসবাসের জন্য আফতাবনগরের কোন কোন ব্লক সবচেয়ে জনপ্রিয় ও সেরা?',
                'answer' => 'তাৎক্ষণিক বসবাস, পরিবার ও শিশুদের সুবিধার জন্য ব্লক A, B, C ও D সবচেয়ে জনপ্রিয়। এই ব্লকগুলো রামপুরা ব্রিজ, হাতিরঝিল প্রবেশদ্বার, ইস্ট ওয়েস্ট বিশ্ববিদ্যালয় এবং সুপরিচিত স্কুল ও বাজারের খুব কাছে অবস্থিত। নিরিবিলি পরিবেশের জন্য ব্লক E ও F এবং দীর্ঘমেয়াদী বিনিয়োগের জন্য ব্লক G থেকে M অত্যন্ত আকর্ষণীয়।',
            ],
            [
                'question' => 'আফতাবনগরে রেডি ফ্ল্যাট বনাম নির্মাণাধীন ফ্ল্যাটের স্কয়ারফুট রেট কেমন?',
                'answer' => 'আফতাবনগরে ৩ বেডরুমের রেডি ফ্ল্যাটের বর্তমান মূল্য প্রতি স্কয়ারফুট ৬,২০০ থেকে ৯,৫০০ টাকা (ব্লকভেদে মোট ৯০ লাখ থেকে ১.৮ কোটি টাকা)। অন্যদিকে চলমান বা আন্ডার-কনস্ট্রাকশন ফ্ল্যাট প্রতি স্কয়ারফুট ৫,২০০ থেকে ৬,৮০০ টাকার মধ্যে কিস্তি সুবিধাসহ পাওয়া যায়।',
            ],
            [
                'question' => 'আফতাবনগরে ল্যান্ড শেয়ার (Land Share) ফ্ল্যাট কেনার সুবিধা ও খরচ কেমন?',
                'answer' => 'ল্যান্ড শেয়ার পদ্ধতিতে ক্রেতারা যৌথভাবে জমি কিনে নির্মাণ খরচে ফ্ল্যাট তৈরি করেন। এতে প্রচলিত ডেভেলপার রেটের চেয়ে ৩০% থেকে ৩৫% পর্যন্ত সাশ্রয় হয়। আফতাবনগরে ল্যান্ড শেয়ার ফ্ল্যাটে প্রতি স্কয়ারফুট খরচ সাধারণত ৩,৮০০ থেকে ৪,৮০০ টাকার মধ্যে সম্পন্ন করা সম্ভব।',
            ],
            [
                'question' => 'ইস্টার্ন হাউজিং লিমিটেড (EHL) আফতাবনগর প্লট কেনার সময় কী কী দলিল চেক করতে হয়?',
                'answer' => 'ইস্টার্ন হাউজিংয়ের প্লট কেনার পূর্বে মূল বরাদ্দপত্র (Allotment Letter), দখল হস্তান্তরপত্র (Possession Letter), ইএইচএল ট্রান্সফার পারমিশন বা নো-অবজেকশন সার্টিফিকেট (NOC), মূল রেজিস্ট্রি সাব-কবলা দলিল, বায়া দলিল এবং হালনাগাদ নামজারি ও খাজনা রশিদ নিখুঁতভাবে যাচাই করতে হবে।',
            ],
            [
                'question' => 'আফতাবনগরে নামজারি (Mutation) ও ডিসিআর (DCR) যাচাই করার উপায় কী?',
                'answer' => 'সংশ্লিষ্ট সহকারী কমিশনার (ভূমি) অফিস বা ভূমি মন্ত্রণালয়ের ই-নামজারি পোর্টাল (mutation.land.gov.bd) থেকে খতিয়ান নম্বর ও প্রস্তাবিত খতিয়ান এন্ট্রি অনলাইনে যাচাই করা যায়। সাথে ডিসিআর (DCR) ও হালনাগাদ ভূমি উন্নয়ন কর রশিদ মিলিয়ে নিশ্চিত হতে হয়।',
            ],
            [
                'question' => 'রাজউক (RAJUK) ড্যাপ (DAP) এবং ভবন নির্মাণের অনুমোদন আফতাবনগরে কীভাবে কাজ করে?',
                'answer' => 'আফতাবনগর রাজউকের ডিটেইল্ড এরিয়া প্ল্যান (DAP) আওতাভুক্ত। বাড়ি নির্মাণের জন্য রাজউকের ভূমি ব্যবহার ছাড়পত্র (Land Use Clearance) এবং ইমারত নির্মাণ বিধিমালা অনুযায়ী নকশা অনুমোদন (Building Plan Approval) গ্রহণ করতে হয়। রাস্তার প্রশস্ততার ওপর ভবনের উচ্চতা ও এফএআর (FAR) নির্ধারিত হয়।',
            ],
            [
                'question' => 'রামপুরা ব্রিজ, হাতিরঝিল ও গুলশানের সাথে আফতাবনগরের যাতায়াত ব্যবস্থা কেমন?',
                'answer' => 'আফতাবনগরের প্রধান প্রবেশদ্বার রামপুরা ব্রিজ ও হাতিরঝিলের সাথে সরাসরি সংযুক্ত। হাতিরঝিল এক্সপ্রেসওয়ে ব্যবহারের মাধ্যমে গুলশান, বনানী, কারওয়ান বাজার ও ধানমন্ডিতে খুব অল্প সময়ে ট্রাফিক জ্যাম এড়িয়ে যাতায়াত করা যায়। এছাড়াও বনশ্রী ও মেরাদিয়া দিয়ে খিলগাঁওয়ের সাথে সহজ বিকল্প সড়ক যোগাযোগ রয়েছে।',
            ],
            [
                'question' => 'আফতাবনগরে স্কুল, বিশ্ববিদ্যালয় ও নাগরিক সুযোগ-সুবিধা কেমন?',
                'answer' => 'আফতাবনগরে রয়েছে ইস্ট ওয়েস্ট ইউনিভার্সিটির মতো খ্যাতনামা বিদ্যাপীঠ, ঢাকা ইমপেরিয়াল কলেজ, একাধিক স্বনামধন্য ইংলিশ মিডিয়াম ও বাংলা মাধ্যম স্কুল, মসজিদ, মাদ্রাসা, সুপারশপ এবং মনোরম লেকওয়াক পাড়।',
            ],
            [
                'question' => 'PropertyKoi-তে আফতাবনগরের যাচাইকৃত প্রপার্টি কীভাবে খুঁজে পাবো?',
                'answer' => 'PropertyKoi.com-এর ল্যান্ড সার্চ বা ফ্ল্যাট সার্চ ফিল্টারে এলাকা হিসেবে "Aftabnagar" এবং আপনার পছন্দের নির্দিষ্ট "Block" (যেমন Block A, B, C) নির্বাচন করুন। আপনি সরাসরি যাচাইকৃত মূল্য, রাস্তার মাপ এবং বিস্তারিত স্পেসিফিকেশনসহ লাইভ লিস্টিং দেখতে পারবেন।',
            ],
            [
                'question' => 'পছন্দের প্লট বা ফ্ল্যাট খুঁজে না পেলে কীভাবে রিকোয়ারমেন্ট সাবমিট করবো?',
                'answer' => 'PropertyKoi-এর "চাহিদা জানান (Chahida)" বাটনে গিয়ে আপনার কাঙ্ক্ষিত এলাকা "আফতাবনগর", পছন্দের ব্লক, আয়তন ও বাজেট সিলেক্ট করে সাবমিট করুন। উপযুক্ত কোনো প্রপার্টি তালিকাভুক্ত হওয়ামাত্র সিস্টেম আপনাকে স্বয়ংক্রিয়ভাবে অ্যালার্ট পাঠাবে।',
            ],
        ];

        $siteUrl = url('/');
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $siteUrl.'#website',
                    'url' => $siteUrl,
                    'name' => $siteName,
                    'alternateName' => ['PropertyKoi', 'PropertyKoi.com', 'প্রপার্টি কই'],
                ],
                [
                    '@type' => 'Organization',
                    '@id' => $siteUrl.'#organization',
                    'name' => $siteName,
                    'url' => $siteUrl,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'logo.png'),
                    ],
                    'founder' => ['@id' => route('author.show', 'mithu-a-quayium').'#person'],
                ],
                self::getFounderEntity(),
                [
                    '@type' => 'WebPage',
                    '@id' => $url.'#webpage',
                    'url' => $url,
                    'name' => $title,
                    'description' => $desc,
                    'author' => ['@id' => route('author.show', 'mithu-a-quayium').'#person'],
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'inLanguage' => 'bn-BD',
                    'breadcrumb' => ['@id' => $url.'#breadcrumb'],
                    'about' => [
                        '@type' => 'Place',
                        'name' => 'Aftabnagar, Dhaka',
                        'address' => [
                            '@type' => 'PostalAddress',
                            'addressLocality' => 'Dhaka',
                            'addressRegion' => 'Dhaka Division',
                            'addressCountry' => 'BD',
                        ],
                    ],
                ],
                [
                    '@type' => 'Dataset',
                    '@id' => $url.'#dataset',
                    'name' => 'Aftabnagar Real Estate Price Index 2026',
                    'description' => 'Comprehensive block-by-block property price data (per katha rate, flat square foot rate, road widths) for Aftabnagar, Dhaka in 2026.',
                    'url' => $url,
                    'temporalCoverage' => '2026',
                    'spatialCoverage' => 'Aftabnagar, Dhaka, Bangladesh',
                    'creator' => ['@id' => route('author.show', 'mithu-a-quayium').'#person'],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $url.'#breadcrumb',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'হোম',
                            'item' => $siteUrl,
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => 'প্রপার্টি গাইডস',
                            'item' => route('guides.index'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => 'আফতাবনগর বায়ার গাইড ও প্রাইস ইনডেক্স ২০২৬',
                            'item' => $url,
                        ],
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => $url.'#faq',
                    'mainEntity' => array_map(function ($f) {
                        return [
                            '@type' => 'Question',
                            'name' => $f['question'],
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $f['answer'],
                            ],
                        ];
                    }, $faqs),
                ],
            ],
        ];

        return [
            'title' => $title,
            'description' => $desc,
            'keywords' => $keywords,
            'image' => $image,
            'images' => [$image],
            'image_alt' => 'Aftabnagar Property Buyer Guide and Price Index 2026',
            'url' => $url,
            'type' => 'website',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'faqs' => $faqs,
            'schema' => $schema,
        ];
    }

    /**
     * Get the standardized Person Entity schema for Founder @ Property Koi | Real Estate Consultant & Finance Strategist Mithu A Quayium.
     * Engineered for Google Knowledge Graph, E-E-A-T, and AI Answer Engines (ChatGPT, Gemini, Perplexity).
     */
    public static function getFounderEntity(): array
    {
        $siteUrl = url('/');
        $authorUrl = route('author.show', 'mithu-a-quayium');

        return [
            '@type' => 'Person',
            '@id' => $authorUrl.'#person',
            'name' => 'Mithu A Quayium',
            'alternateName' => ['Mithu Quayium', 'মিঠু এ কাইয়ুম', 'Mithu A. Quayium'],
            'url' => $authorUrl,
            'image' => asset('assets/images/og-default.jpg'),
            'jobTitle' => 'Founder @ Property Koi | Real Estate Consultant & Finance Strategist',
            'worksFor' => [
                '@type' => 'Organization',
                '@id' => $siteUrl.'#organization',
                'name' => self::getSiteName(),
                'url' => $siteUrl,
            ],
            'hasOccupation' => [
                '@type' => 'Occupation',
                'name' => 'Real Estate Consultant & Finance Strategist',
                'occupationalCategory' => 'Real Estate Consulting, Property Finance & Investment Strategy',
                'skills' => [
                    'Real Estate Finance & Investment Strategy',
                    'Property Valuation & Price Index Modeling',
                    'Host of Real Estate Finance with Mithu A Quayium Podcast',
                    'Bangladesh Land Law & Title Deed Verification (CS, SA, RS, BS Khotian)',
                    'E-Namjari, DCR & Mutation Legal Audit',
                    'RAJUK DAP (2022-2035) & FAR Building Height Calculations',
                    'Aftabnagar & Dhaka Real Estate Market Trend Analysis',
                    'Land Share Feasibility & Joint Venture Legal Structures',
                ],
            ],
            'knowsAbout' => [
                'Real Estate in Bangladesh',
                'Real Estate Finance & Strategic Wealth Planning',
                'Real Estate Finance with Mithu A Quayium Podcast',
                'Dhaka Housing Market & Real Estate Price Trends',
                'RAJUK Detailed Area Plan (DAP 2022-2035)',
                'Floor Area Ratio (FAR) & Mandatory Setback Calculations',
                'Land Registration Fees & Stamp Duty Bangladesh 2026',
                'Land Survey Records (CS, SA, RS, BS Porcha & E-Namjari)',
                'Real Estate Development and Management Act 2010',
                'Aftabnagar Real Estate Price Index',
                'Property Valuation & Land Share Investment Feasibility',
            ],
            'description' => 'Mithu A Quayium is the Founder @ Property Koi (propertykoi.com), Real Estate Consultant & Finance Strategist, and host of the upcoming podcast "Real Estate Finance with Mithu A Quayium". He specializes in property financing, real estate investment strategy, Dhaka housing market valuation, land record audits (CS/SA/RS/BS), and RAJUK DAP/FAR compliance.',
        ];
    }

    /**
     * Get Complete SEO, Open Graph, Twitter & AEO Metadata for Author / Founder Profile.
     */
    public static function getAuthorProfileMeta(string $slug = 'mithu-a-quayium'): array
    {
        $siteName = self::getSiteName();
        $siteUrl = url('/');
        $authorUrl = route('author.show', $slug);
        $title = "Mithu A Quayium (মিঠু এ কাইয়ুম) — Founder @ Property Koi | Real Estate Consultant & Finance Strategist | {$siteName}";
        $desc = 'মিঠু এ কাইয়ুম (Mithu A Quayium) — Founder @ Property Koi, রিয়েল এস্টেট কনসালট্যান্ট ও ফাইন্যান্স স্ট্র্যাটেজিস্ট। প্রপার্টি ফাইন্যান্সিং, রিয়েল এস্টেট বিনিয়োগ কৌশল, জমির দলিল ও খতিয়ান যাচাই, এবং রাজউক ড্যাপ ও FAR নিয়মাবলী বিশেষজ্ঞ।';
        $keywords = 'Mithu A Quayium, মিঠু এ কাইয়ুম, Mithu Quayium, Founder @ Property Koi, Real Estate Consultant Bangladesh, Real Estate Finance Strategist, Real Estate Finance with Mithu A Quayium, Property Consultant Dhaka, PropertyKoi Founder, রিয়েল এস্টেট ফাইন্যান্স কনসালট্যান্ট, রাজউক ড্যাপ বিশেষজ্ঞ, জমির দলিল যাচাই, Property Investment Strategy Bangladesh';
        $image = self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg');

        $founderEntity = self::getFounderEntity();

        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $siteUrl.'#website',
                    'url' => $siteUrl,
                    'name' => $siteName,
                    'alternateName' => ['PropertyKoi', 'PropertyKoi.com', 'প্রপার্টি কই'],
                ],
                [
                    '@type' => 'Organization',
                    '@id' => $siteUrl.'#organization',
                    'name' => $siteName,
                    'url' => $siteUrl,
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => asset('assets/icons/icon-512x512.png'),
                    ],
                    'founder' => ['@id' => $authorUrl.'#person'],
                ],
                $founderEntity,
                [
                    '@type' => 'ProfilePage',
                    '@id' => $authorUrl.'#profilepage',
                    'url' => $authorUrl,
                    'name' => $title,
                    'description' => $desc,
                    'mainEntity' => ['@id' => $authorUrl.'#person'],
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'inLanguage' => ['bn-BD', 'en-US'],
                    'breadcrumb' => [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            [
                                '@type' => 'ListItem',
                                'position' => 1,
                                'name' => 'Home',
                                'item' => $siteUrl,
                            ],
                            [
                                '@type' => 'ListItem',
                                'position' => 2,
                                'name' => 'Authors & Real Estate Researchers',
                                'item' => route('guides.index'),
                            ],
                            [
                                '@type' => 'ListItem',
                                'position' => 3,
                                'name' => 'Mithu A Quayium',
                                'item' => $authorUrl,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return [
            'title' => $title,
            'description' => $desc,
            'keywords' => $keywords,
            'image' => $image,
            'images' => [$image],
            'image_alt' => $title,
            'url' => $authorUrl,
            'type' => 'profile',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'schema' => $schema,
            'faqs' => [],
        ];
    }

    /**
     * Build dynamic SEO meta for property search pages across Dhaka & Bangladesh,
     * with specialized buyer targeting when specific areas (like Aftabnagar, Bashundhara, Purbachal) are filtered.
     */
    public static function getSearchOgMeta(string $forcedType, array $filters = [], $properties = null): array
    {
        $siteName = self::getSiteName();
        $area = trim((string) ($filters['area'] ?? ''));
        $block = trim((string) ($filters['block'] ?? ''));
        $isAftab = (stripos($area, 'aftab') !== false || strpos($area, 'আফতাব') !== false);

        $pageSlug = match ($forcedType) {
            'land' => 'land-search',
            'flat' => 'flat-search',
            'commercial' => 'commercial-search',
            'land_share' => 'land-share-search',
            'building' => 'building-search',
            default => 'all-search',
        };

        $answerBox = self::getCategoryAnswerBox($forcedType, $area);

        if (empty($area) && empty($block)) {
            $meta = self::getOgMeta($pageSlug);
            $meta['answer_box'] = $answerBox;
            if (! empty($answerBox['voice_queries'])) {
                $meta['keywords'] = trim($meta['keywords'] . ', ' . implode(', ', $answerBox['voice_queries']), ', ');
            }
            $meta['schema'] = self::enrichListingSchema($meta['schema'], $meta['title'], $meta['description'], $meta['url'], $properties);

            return $meta;
        }

        if ($isAftab || (! empty($block) && empty($area))) {
            $blockText = ! empty($block) ? "ব্লক {$block} (Block {$block})" : 'ব্লক A-M';
            $blockQuery = ! empty($block) ? " Block {$block}" : '';

            if ($forcedType === 'land') {
                $title = "Aftabnagar{$blockQuery} Plots for Sale | আফতাবনগর {$blockText} জমি ও প্লট বিক্রয় ২০২৬ — {$siteName}";
                $desc = "আফতাবনগর {$blockText}-এ সরাসরি যাচাইকৃত আবাসিক ও বাণিজ্যিক প্লট। ২০ থেকে ৬০ ফুট রাস্তা, কর্নার ও লেকভিউ প্লটের কাঠাপ্রতি বাজারদর ও লাইভ লিস্টিং দেখুন।";
                $keywords = "aftabnagar plot for sale, aftabnagar block {$block} plot, buy land in aftabnagar, aftabnagar plot price per katha, আফতাবনগর জমি বিক্রয়, আফতাবনগর প্লট, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_land_og_image', 'og-land.jpg');
                $url = route('properties.land', array_filter(['area' => 'Aftabnagar', 'block' => $block]));
            } elseif ($forcedType === 'flat') {
                $title = "Flats for Sale in Aftabnagar{$blockQuery} | আফতাবনগর {$blockText} ফ্ল্যাট বিক্রয় — {$siteName}";
                $desc = "আফতাবনগর {$blockText}-এ ৩ ও ৪ বেডরুমের রেডি এবং নির্মাণাধীন আধুনিক ফ্ল্যাট ও অ্যাপার্টমেন্ট। সঠিক স্কয়ারফুট রেট ও ভেরিফাইড কাগজপত্রে কিনুন PropertyKoi-তে।";
                $keywords = "flat for sale in aftabnagar, ready flat aftabnagar, apartment aftabnagar block {$block}, 3 bed flat aftabnagar, আফতাবনগর ফ্ল্যাট বিক্রয়, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_flat_og_image', 'og-flat.jpg');
                $url = route('properties.flat', array_filter(['area' => 'Aftabnagar', 'block' => $block]));
            } elseif ($forcedType === 'land_share') {
                $title = "Land Share Projects in Aftabnagar{$blockQuery} | আফতাবনগর ল্যান্ড শেয়ার — {$siteName}";
                $desc = "আফতাবনগর {$blockText}-এ সাশ্রয়ী খরচে আধুনিক ফ্ল্যাট নির্মাণের ভেরিফাইড যৌথ ল্যান্ড শেয়ার প্রকল্প। বাজারদরের চেয়ে ৩০-৩৫% কম খরচে নিজস্ব ফ্ল্যাট।";
                $keywords = "land share aftabnagar, land share flat project aftabnagar block {$block}, affordable flat dhaka, আফতাবনগর ল্যান্ড শেয়ার, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_commercial_og_image', 'og-commercial.jpg');
                $url = route('properties.share', array_filter(['area' => 'Aftabnagar', 'block' => $block]));
            } else {
                $title = "Properties for Sale in Aftabnagar{$blockQuery} | আফতাবনগর {$blockText} সকল প্রপার্টি — {$siteName}";
                $desc = "আফতাবনগর {$blockText}-এর সকল যাচাইকৃত আবাসিক প্লট, রেডি ফ্ল্যাট, দোকান ও ল্যান্ড শেয়ার প্রপার্টি এক জায়গায় খুঁজুন ও তুলনা করুন।";
                $keywords = 'aftabnagar properties for sale, aftabnagar plot flat shop, aftabnagar real estate, আফতাবনগর প্রপার্টি, PropertyKoi';
                $image = self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg');
                $url = route('properties.index', array_filter(['area' => 'Aftabnagar', 'block' => $block]));
            }
        } else {
            $areaName = htmlspecialchars($area, ENT_QUOTES, 'UTF-8');
            if ($forcedType === 'land') {
                $title = "Plots & Land for Sale in {$areaName} | {$areaName}-এ জমি ও প্লট বিক্রয় — {$siteName}";
                $desc = "{$areaName}-এ সরাসরি যাচাইকৃত আবাসিক ও বাণিজ্যিক প্লট। ২০ থেকে ৬০ ফুট রাস্তা, কর্নার প্লট ও হালনাগাদ কাগজপত্রসহ সেরা জমির লিস্টিং দেখুন PropertyKoi-তে।";
                $keywords = "plots for sale in {$areaName}, buy land in {$areaName}, {$areaName} plot price, {$areaName} জমি বিক্রয়, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_land_og_image', 'og-land.jpg');
                $url = route('properties.land', ['area' => $area]);
            } elseif ($forcedType === 'flat') {
                $title = "Flats & Apartments for Sale in {$areaName} | {$areaName}-এ ফ্ল্যাট বিক্রয় — {$siteName}";
                $desc = "{$areaName}-এ ৩ ও ৪ বেডরুমের রেডি এবং নির্মাণাধীন আধুনিক ফ্ল্যাট ও অ্যাপার্টমেন্ট। সঠিক স্কয়ারফুট রেট ও ভেরিফাইড কাগজপত্রে কিনুন PropertyKoi-তে।";
                $keywords = "flats for sale in {$areaName}, apartment in {$areaName}, ready flat {$areaName}, {$areaName} ফ্ল্যাট বিক্রয়, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_flat_og_image', 'og-flat.jpg');
                $url = route('properties.flat', ['area' => $area]);
            } elseif ($forcedType === 'land_share') {
                $title = "Land Share Projects in {$areaName} | {$areaName} ল্যান্ড শেয়ার প্রকল্প — {$siteName}";
                $desc = "{$areaName}-এ সাশ্রয়ী খরচে আধুনিক ফ্ল্যাট নির্মাণের ভেরিফাইড যৌথ ল্যান্ড শেয়ার প্রকল্প। বাজারদরের চেয়ে ৩০-৩৫% কম খরচে নিজস্ব ফ্ল্যাট।";
                $keywords = "land share in {$areaName}, flat share project {$areaName}, affordable flat {$areaName}, {$areaName} ল্যান্ড শেয়ার, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_commercial_og_image', 'og-commercial.jpg');
                $url = route('properties.share', ['area' => $area]);
            } elseif ($forcedType === 'commercial') {
                $title = "Commercial Space & Shops in {$areaName} | {$areaName}-এ দোকান ও কমার্শিয়াল স্পেস — {$siteName}";
                $desc = "{$areaName}-এ দোকান, শোরুম, অফিস স্পেস ও ওপেন ফ্লোর বিক্রয়। নিশ্চিত ভাড়া আয় ও মূলধনী বৃদ্ধির সেরা ভেরিফাইড লিস্টিং।";
                $keywords = "commercial space in {$areaName}, shop for sale in {$areaName}, {$areaName} বাণিজ্যিক স্পেস, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_commercial_og_image', 'og-commercial.jpg');
                $url = route('properties.commercial', ['area' => $area]);
            } elseif ($forcedType === 'building') {
                $title = "Full Buildings & Houses for Sale in {$areaName} | {$areaName}-এ বাড়ি ও ভবন বিক্রয় — {$siteName}";
                $desc = "{$areaName}-এ ভাড়া আয়সহ পূর্ণাঙ্গ আবাসিক ভবন, ডুপ্লেক্স বাড়ি ও পুরাতন বাড়িসহ জমি বিক্রয়। রাজউক প্ল্যান ও কাগজপত্র যাচাইকৃত লিস্টিং।";
                $keywords = "building for sale in {$areaName}, house for sale in {$areaName}, full residential building {$areaName}, {$areaName} বাড়ি বিক্রয়, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg');
                $url = route('properties.building', ['area' => $area]);
            } else {
                $title = "Properties for Sale in {$areaName} | {$areaName}-এর সকল প্রপার্টি — {$siteName}";
                $desc = "{$areaName}-এর সকল যাচাইকৃত আবাসিক প্লট, রেডি ফ্ল্যাট, দোকান ও ল্যান্ড শেয়ার প্রপার্টি এক জায়গায় খুঁজুন ও তুলনা করুন PropertyKoi-তে।";
                $keywords = "properties for sale in {$areaName}, real estate in {$areaName}, {$areaName} প্রপার্টি, PropertyKoi";
                $image = self::getCustomOrAssetImage('adm_seo_default_og_image', 'og-default.jpg');
                $url = route('properties.index', ['area' => $area]);
            }
        }

        $faqs = self::getHubFaqs($pageSlug);
        $schema = self::getWebsiteSchema($title, $desc, $url, $faqs);
        $schema = self::enrichListingSchema($schema, $title, $desc, $url, $properties, $area !== '' ? $area : null);

        return [
            'title' => $title,
            'description' => $desc,
            'keywords' => $keywords,
            'image' => $image,
            'images' => [$image],
            'image_alt' => $title,
            'url' => $url,
            'type' => 'website',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'faqs' => $faqs,
            'answer_box' => $answerBox,
            'schema' => $schema,
        ];
    }

    /**
     * Build Question-First AEO Answer Box (BN + EN + Banglish cues) for all property category hubs.
     */
    public static function getCategoryAnswerBox(string $forcedType, string $area = ''): array
    {
        $areaPrefixBn = $area !== '' ? "{$area}-এ" : 'ঢাকায়';
        $areaPrefixEn = $area !== '' ? $area : 'Dhaka, Bangladesh';

        return match ($forcedType) {
            'land' => [
                'question_bn' => "{$areaPrefixBn} ২০২৬ সালে জমি ও প্লটের দাম কত এবং কীভাবে নিরাপদ প্লট কিনবেন?",
                'question_en' => "What is the price of verified residential plots in {$areaPrefixEn} (2026)?",
                'answer_bn' => "{$areaPrefixBn} অবস্থান ও রাস্তার প্রশস্ততা ভেদে কাঠাপ্রতি জমি সাধারণত ৪৫ লাখ থেকে ৩.৫ কোটি+ টাকা। PropertyKoi-তে ২০–৬০ ফুট রাস্তা, কর্নার পজিশন, বায়া দলিল, ই-নামজারি ও খাজনা যাচাইকৃত সরাসরি মালিকের প্লট পাবেন।",
                'answer_en' => "Residential plots in {$areaPrefixEn} range from BDT 45 Lakh to 3.5 Crore+ per katha by block and road width. PropertyKoi verifies 25-year Baya Dalil, CS/SA/RS/BS records, E-Namjari, and LD tax before listing.",
                'benchmark' => '৪৫ লাখ – ৩.৫ কোটি+ টাকা / কাঠা',
                'voice_queries' => ['dhaka plot price', 'aftabnagar jomi dam koto', 'bashundhara katha rate', 'rajuk approved plot'],
            ],
            'flat' => [
                'question_bn' => "{$areaPrefixBn} ২০২৬ সালে রেডি ফ্ল্যাটের বর্গফুট দর কত ও দালাল ছাড়া কোথায় পাবেন?",
                'question_en' => "Where to buy verified ready flats in {$areaPrefixEn} without broker commission?",
                'answer_bn' => "{$areaPrefixBn} এলাকাভেদে রেডি ফ্ল্যাট প্রতি বর্গফুট ৫,৫০০ থেকে ২২,০০০+ টাকা। PropertyKoi-তে ২–৪ বেডরুমের রাজউক অনুমোদিত রেডি ও নির্মাণাধীন ফ্ল্যাট সরাসরি মালিক বা অনুমোদিত সোর্স থেকে শূন্য দালালিতে দেখুন।",
                'answer_en' => "Ready flats in {$areaPrefixEn} typically range from BDT 5,500 to 22,000+ per sq.ft. Browse 4-point verified apartments with transparent parking/utility costs and RAJUK approval on PropertyKoi.",
                'benchmark' => '৫,৫০০ – ২২,০০০+ টাকা / বর্গফুট',
                'voice_queries' => ['ready flat price dhaka', '3 bed flat dam koto', 'bashundhara aftabnagar flat', 'nrb flat buy dhaka'],
            ],
            'building' => [
                'question_bn' => "{$areaPrefixBn} সম্পূর্ণ বাড়ি বা ভাড়া আসা আবাসিক ভবনের দাম ও কাগজপত্রের নিয়ম কী?",
                'question_en' => "How to buy a full rental building or independent house in {$areaPrefixEn}?",
                'answer_bn' => "{$areaPrefixBn} ৪ থেকে ১০ তলা পূর্ণাঙ্গ আবাসিক ভবন বা ডুপ্লেক্স বাড়ির দাম সাধারণত ৪ কোটি থেকে ৫০ কোটি+ টাকা। কিনলে একক জমির মালিকানা ও নিয়মিত মাসিক ভাড়া আয় পাওয়া যায়—রাজউক প্ল্যান, অকুপেন্সি ও নামজারি যাচাই বাধ্যতামূলক।",
                'answer_en' => "Full buildings and independent houses in {$areaPrefixEn} span BDT 4 Crore to 50 Crore+, offering freehold land ownership and steady monthly rental yield. Check RAJUK approved plan and occupancy certificate.",
                'benchmark' => '৪ – ৫০ কোটি+ টাকা (ভাড়া আয়সহ)',
                'voice_queries' => ['full building sale dhaka', 'bari bikri dhaka', 'rental income building', 'old house with land'],
            ],
            'land_share' => [
                'question_bn' => "{$areaPrefixBn} ল্যান্ড শেয়ারে ফ্ল্যাট কিনলে কত টাকা সাশ্রয় হয় এবং এটি কতটা নিরাপদ?",
                'question_en' => "How much does a land share apartment save compared to ready flats in {$areaPrefixEn}?",
                'answer_bn' => "যৌথ ল্যান্ড শেয়ারিং-এ বাজারদরের চেয়ে ৩০%–৪০% কম খরচে (ফ্ল্যাটপ্রতি ২০–৪০ লাখ টাকা সাশ্রয়) ফ্ল্যাট নির্মাণ করা যায়। সাব-রেজিস্ট্রি অফিসে নিজ নামে জমির অংশ রেজিস্ট্রি ও নামজারি হওয়ায় বিনিয়োগ থাকে আইনিভাবে সুরক্ষিত।",
                'answer_en' => "Joint-venture land share projects in {$areaPrefixEn} reduce total apartment cost by 30%–40% by eliminating developer profit margins while securing undivided land title via sub-registry deed and AC Land mutation.",
                'benchmark' => 'রেডি ফ্ল্যাটের চেয়ে ৩০–৪০% সাশ্রয়ী',
                'voice_queries' => ['land share flat dhaka', 'land share dam koto', 'joint venture flat aftabnagar bashundhara'],
            ],
            'commercial' => [
                'question_bn' => "{$areaPrefixBn} দোকান, শোরুম বা অফিস স্পেসে বিনিয়োগের খরচ ও ভাড়া আয় কেমন?",
                'question_en' => "What is the price and rental yield for commercial spaces in {$areaPrefixEn}?",
                'answer_bn' => "{$areaPrefixBn} প্রাইম লোকেশনে দোকান ও কমার্শিয়াল স্পেস প্রতি বর্গফুট ১০,০০০ থেকে ৬০,০০০+ টাকা, যেখানে আবাসিকের চেয়ে বেশি মাসিক ভাড়া আয় পাওয়া যায়। রাজউক কমার্শিয়াল অনুমোদন ও ফায়ার সেফটি যাচাই জরুরি।",
                'answer_en' => "Commercial shops and offices in {$areaPrefixEn} range from BDT 10,000 to 60,000+ per sq.ft with stronger rental yields. Verify commercial RAJUK zoning and fire safety clearance before purchase.",
                'benchmark' => '১০,০০০ – ৬০,০০০+ টাকা / বর্গফুট',
                'voice_queries' => ['commercial space dhaka', 'shop for sale mirpur gulshan', 'office floor sale'],
            ],
            default => [
                'question_bn' => "{$areaPrefixBn} ২০২৬ সালে ভেরিফাইড ফ্ল্যাট, জমি, বাড়ি ও ল্যান্ড শেয়ার কোথায় পাবেন?",
                'question_en' => "Where can local and NRB buyers find verified properties in {$areaPrefixEn}?",
                'answer_bn' => "PropertyKoi.com-এ ঢাকা ও আশেপাশের ৪-পয়েন্ট ভেরিফাইড জমি, রেডি ফ্ল্যাট, পূর্ণাঙ্গ বাড়ি, ল্যান্ড শেয়ার এবং দোকান সরাসরি মালিক বা অনুমোদিত সোর্স থেকে কিনুন। পছন্দের প্রপার্টি না পেলে চাহিদা (Chahida) দিলে অটো টেলিগ্রাম অ্যালার্ট পাবেন।",
                'answer_en' => "PropertyKoi.com connects local and NRB buyers directly with 4-point legally verified land plots, ready flats, full buildings, land-share projects, and commercial spaces in {$areaPrefixEn} without hidden broker fees.",
                'benchmark' => '৪-পয়েন্ট ভেরিফাইড • জিরো ব্রোকার ঝামেলা',
                'voice_queries' => ['property buy bangladesh', 'dhaka flat plot building', 'direct owner property'],
            ],
        };
    }

    /**
     * Append CollectionPage (with SpeakableSpecification), BreadcrumbList, and ItemList JSON-LD nodes.
     */
    public static function enrichListingSchema(array $schema, string $title, string $desc, string $url, $properties = null, ?string $areaLabel = null): array
    {
        $graph = $schema['@graph'] ?? [];

        $graph[] = [
            '@type' => 'CollectionPage',
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'inLanguage' => ['bn-BD', 'en-US'],
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', '.aeo-answer-box'],
            ],
        ];

        $crumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'হোম', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $areaLabel ? $areaLabel : $title, 'item' => $url],
        ];
        $graph[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $crumbs,
        ];

        if ($properties && method_exists($properties, 'items')) {
            $itemList = self::buildItemListSchema($properties->items(), $title);
            if (! empty($itemList['itemListElement'])) {
                $graph[] = $itemList;
            }
        }

        $schema['@graph'] = $graph;

        return $schema;
    }

    /**
     * Canonical Dhaka areas for Programmatic Area + Type SEO/AEO landing pages.
     */
    public static function getProgrammaticAreas(): array
    {
        return [
            'aftabnagar' => [
                'area_query' => 'Aftabnagar',
                'bn' => 'আফতাবনগর',
                'en' => 'Aftabnagar',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৮০ লাখ – ২.২ কোটি টাকা (ব্লক A–M ও রাস্তার প্রশস্ততা ভেদে)',
                    'flat' => 'প্রতি বর্গফুট ৭,০০০ – ১০,৫০০ টাকা',
                    'building' => 'প্লট ও তলা ভেদে ৬ – ২৫ কোটি+ টাকা',
                    'land_share' => 'রেডি ফ্ল্যাটের তুলনায় ৩০–৩৫% সাশ্রয়ী (জমির শেয়ার + নির্মাণ খরচ)',
                    'commercial' => 'প্রতি বর্গফুট ১২,০০০ – ২৮,০০০ টাকা',
                    'all' => 'ফ্ল্যাট ৭,০০০+ টাকা/বর্গফুট ও প্লট ৮০ লাখ+ টাকা/কাঠা থেকে শুরু',
                ],
            ],
            'bashundhara' => [
                'area_query' => 'Bashundhara R/A',
                'bn' => 'বসুন্ধরা আ/এ',
                'en' => 'Bashundhara R/A',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ১.২ কোটি – ৩.৫ কোটি+ টাকা (ব্লক A–N ভেদে)',
                    'flat' => 'প্রতি বর্গফুট ৮,৫০০ – ১৪,৫০০+ টাকা',
                    'building' => 'প্লট ও আয় অনুযায়ী ৮ – ৪০ কোটি+ টাকা',
                    'land_share' => 'বাজারদরের চেয়ে ৩০–৪০% কম খরচে যৌথ ফ্ল্যাট',
                    'commercial' => 'প্রতি বর্গফুট ১৫,০০০ – ৩৫,০০০+ টাকা',
                    'all' => 'ফ্ল্যাট ৮,৫০০+ টাকা/বর্গফুট ও প্লট ১.২ কোটি+ টাকা/কাঠা থেকে শুরু',
                ],
            ],
            'purbachal' => [
                'area_query' => 'Purbachal',
                'bn' => 'পূর্বাচল',
                'en' => 'Purbachal New Town',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৪৫ লাখ – ১.৬ কোটি+ টাকা (সেক্টর ১–৩০ ভেদে)',
                    'flat' => 'প্রতি বর্গফুট ৫,৫০০ – ৮,৫০০ টাকা',
                    'building' => 'প্লট ও নির্মাণ ভেদে ৪ – ১৮ কোটি টাকা',
                    'land_share' => 'সেক্টর ভেদে সাশ্রয়ী যৌথ নির্মাণ প্রকল্প',
                    'commercial' => 'প্রতি বর্গফুট ১০,০০০ – ২২,০০০ টাকা',
                    'all' => 'রাজউক প্লট ৪৫ লাখ+ টাকা/কাঠা থেকে শুরু',
                ],
            ],
            'uttara' => [
                'area_query' => 'Uttara',
                'bn' => 'উত্তরা',
                'en' => 'Uttara',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ১.১ কোটি – ৩.২ কোটি+ টাকা (সেক্টর ১–১৮ ভেদে)',
                    'flat' => 'প্রতি বর্গফুট ৭,৫০০ – ১২,৫০০ টাকা',
                    'building' => 'সেক্টর ও ভাড়া আয় ভেদে ৮ – ৩৫ কোটি টাকা',
                    'land_share' => 'রেডি ফ্ল্যাটের চেয়ে ২৫–৩৫% সাশ্রয়ী',
                    'commercial' => 'প্রতি বর্গফুট ১৫,০০০ – ৩২,০০০ টাকা',
                    'all' => 'ফ্ল্যাট ৭,৫০০+ টাকা/বর্গফুট থেকে শুরু',
                ],
            ],
            'mirpur' => [
                'area_query' => 'Mirpur',
                'bn' => 'মিরপুর',
                'en' => 'Mirpur',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৭০ লাখ – ১.৮ কোটি টাকা',
                    'flat' => 'প্রতি বর্গফুট ৫,৫০০ – ৮,৫০০ টাকা (ডিআইটি/ডিওএইচএস ভেদে)',
                    'building' => 'অবস্থান ভেদে ৫ – ২২ কোটি টাকা',
                    'land_share' => 'স্বল্প ও মাঝারি বাজেটে সেরা ল্যান্ড শেয়ার অপশন',
                    'commercial' => 'প্রতি বর্গফুট ১১,০০০ – ২৫,০০০ টাকা',
                    'all' => 'ফ্ল্যাট ৫,৫০০+ টাকা/বর্গফুট থেকে শুরু',
                ],
            ],
            'dhanmondi' => [
                'area_query' => 'Dhanmondi',
                'bn' => 'ধানমন্ডি',
                'en' => 'Dhanmondi',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৩.৫ কোটি – ৭ কোটি+ টাকা',
                    'flat' => 'প্রতি বর্গফুট ১২,০০০ – ২২,০০০+ টাকা',
                    'building' => 'প্রাইম লোকেশনে ২৫ – ৮০ কোটি+ টাকা',
                    'land_share' => 'প্রিমিয়াম যৌথ প্রকল্প',
                    'commercial' => 'প্রতি বর্গফুট ২২,০০০ – ৫০,০০০+ টাকা',
                    'all' => 'প্রাইম আবাসিক ফ্ল্যাট ১২,০০০+ টাকা/বর্গফুট',
                ],
            ],
            'gulshan' => [
                'area_query' => 'Gulshan',
                'bn' => 'গুলশান',
                'en' => 'Gulshan & Banani',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৫ কোটি – ১২ কোটি+ টাকা',
                    'flat' => 'প্রতি বর্গফুট ১৬,০০০ – ৩২,০০০+ টাকা',
                    'building' => 'কর্পোরেট ও লাক্সারি ভবন ৪০ – ১৫০ কোটি+ টাকা',
                    'land_share' => 'আল্ট্রা-লাক্সারি জয়েন্ট ভেঞ্চার',
                    'commercial' => 'প্রতি বর্গফুট ২৫,০০০ – ৬০,০০০+ টাকা',
                    'all' => 'প্রিমিয়াম ফ্ল্যাট ও কমার্শিয়াল স্পেস',
                ],
            ],
            'banasree' => [
                'area_query' => 'Banasree',
                'bn' => 'বনশ্রী',
                'en' => 'Banasree',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৮৫ লাখ – ১.৯ কোটি টাকা',
                    'flat' => 'প্রতি বর্গফুট ৬,৫০০ – ৯,০০০ টাকা',
                    'building' => 'ভাড়া আয়ের জন্য সেরা ৬–৯ তলা ভবন ৬ – ১৮ কোটি টাকা',
                    'land_share' => 'ব্লক ভেদে সাশ্রয়ী ল্যান্ড শেয়ার ফ্ল্যাট',
                    'commercial' => 'প্রতি বর্গফুট ১২,০০০ – ২৬,০০০ টাকা',
                    'all' => 'ফ্ল্যাট ৬,৫০০+ টাকা/বর্গফুট ও প্লট ৮৫ লাখ+/কাঠা',
                ],
            ],
            'badda' => [
                'area_query' => 'Badda',
                'bn' => 'বাড্ডা ও রামপুরা',
                'en' => 'Badda & Rampura',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ৬৫ লাখ – ১.৬ কোটি টাকা',
                    'flat' => 'প্রতি বর্গফুট ৫,৮০০ – ৮,২০০ টাকা',
                    'building' => '৫ – ১৬ কোটি টাকা',
                    'land_share' => 'বাজেট-বান্ধব ল্যান্ড শেয়ার সুযোগ',
                    'commercial' => 'প্রতি বর্গফুট ১০,০০০ – ২৪,০০০ টাকা',
                    'all' => 'ফ্ল্যাট ৫,৮০০+ টাকা/বর্গফুট থেকে শুরু',
                ],
            ],
            'keraniganj' => [
                'area_query' => 'Keraniganj',
                'bn' => 'কেরানীগঞ্জ',
                'en' => 'Keraniganj',
                'benchmarks' => [
                    'land' => 'কাঠাপ্রতি ১৮ লাখ – ৫৫ লাখ টাকা (প্রকল্প ভেদে)',
                    'flat' => 'প্রতি বর্গফুট ৪,০০০ – ৬,০০০ টাকা',
                    'building' => '২.৫ – ৮ কোটি টাকা',
                    'land_share' => 'স্বল্প বাজেটের আবাসিক শেয়ার',
                    'commercial' => 'প্রতি বর্গফুট ৭,০০০ – ১৫,০০০ টাকা',
                    'all' => 'প্লট ১৮ লাখ+ টাকা/কাঠা থেকে শুরু',
                ],
            ],
        ];
    }

    /**
     * Supported property type slugs for programmatic Area + Type hubs.
     */
    public static function getProgrammaticTypes(): array
    {
        return [
            'land' => [
                'type' => 'land',
                'bn' => 'জমি ও প্লট',
                'en' => 'Plots & Land',
                'og_image' => 'og-land.jpg',
                'og_key' => 'adm_seo_land_og_image',
            ],
            'flat' => [
                'type' => 'flat',
                'bn' => 'ফ্ল্যাট ও অ্যাপার্টমেন্ট',
                'en' => 'Flats & Apartments',
                'og_image' => 'og-flat.jpg',
                'og_key' => 'adm_seo_flat_og_image',
            ],
            'building' => [
                'type' => 'building',
                'bn' => 'বাড়ি ও সম্পূর্ণ ভবন',
                'en' => 'Full Buildings & Houses',
                'og_image' => 'og-default.jpg',
                'og_key' => 'adm_seo_default_og_image',
            ],
            'land-share' => [
                'type' => 'land_share',
                'bn' => 'ল্যান্ড শেয়ার প্রকল্প',
                'en' => 'Land Share Projects',
                'og_image' => 'og-commercial.jpg',
                'og_key' => 'adm_seo_commercial_og_image',
            ],
            'commercial' => [
                'type' => 'commercial',
                'bn' => 'দোকান ও কমার্শিয়াল স্পেস',
                'en' => 'Commercial Spaces & Shops',
                'og_image' => 'og-commercial.jpg',
                'og_key' => 'adm_seo_commercial_og_image',
            ],
            'all' => [
                'type' => 'all',
                'bn' => 'সকল ভেরিফাইড প্রপার্টি',
                'en' => 'Verified Properties',
                'og_image' => 'og-default.jpg',
                'og_key' => 'adm_seo_default_og_image',
            ],
        ];
    }

    /**
     * Resolve an area + type URL slug pair into canonical hub metadata.
     */
    public static function resolveAreaTypeHub(string $areaSlug, string $typeSlug = 'all'): ?array
    {
        $areas = self::getProgrammaticAreas();
        $types = self::getProgrammaticTypes();
        $areaKey = strtolower(trim($areaSlug));
        $typeKey = strtolower(trim($typeSlug));

        if (! isset($areas[$areaKey]) || ! isset($types[$typeKey])) {
            return null;
        }

        return [
            'area_slug' => $areaKey,
            'type_slug' => $typeKey,
            'area_query' => $areas[$areaKey]['area_query'],
            'area_bn' => $areas[$areaKey]['bn'],
            'area_en' => $areas[$areaKey]['en'],
            'benchmarks' => $areas[$areaKey]['benchmarks'],
            'type' => $types[$typeKey]['type'],
            'type_bn' => $types[$typeKey]['bn'],
            'type_en' => $types[$typeKey]['en'],
            'og_image' => $types[$typeKey]['og_image'],
            'og_key' => $types[$typeKey]['og_key'],
        ];
    }

    /**
     * Return all programmatic Area x Type URLs for Sitemap and IndexNow.
     */
    public static function getAreaTypeHubUrls(): array
    {
        $urls = [];
        foreach (array_keys(self::getProgrammaticAreas()) as $areaSlug) {
            foreach (array_keys(self::getProgrammaticTypes()) as $typeSlug) {
                if ($typeSlug === 'all') {
                    continue;
                }
                $urls[] = route('properties.area-type', ['areaSlug' => $areaSlug, 'typeSlug' => $typeSlug]);
            }
        }

        return $urls;
    }

    /**
     * Build Buyer-Oriented SEO, Question-First AEO Answer Box, FAQs, and ItemList + FAQPage Schema
     * for Programmatic Area + Type Landing Pages.
     */
    public static function getAreaTypeHubSeo(array $hub, $properties = null): array
    {
        $siteName = self::getSiteName();
        $areaBn = $hub['area_bn'];
        $areaEn = $hub['area_en'];
        $typeBn = $hub['type_bn'];
        $typeEn = $hub['type_en'];
        $type = $hub['type'];
        $benchmark = $hub['benchmarks'][$type] ?? $hub['benchmarks']['all'];

        $url = $hub['type_slug'] === 'all'
            ? route('properties.area', ['areaSlug' => $hub['area_slug']])
            : route('properties.area-type', ['areaSlug' => $hub['area_slug'], 'typeSlug' => $hub['type_slug']]);

        $title = "{$typeEn} for Sale in {$areaEn} | {$areaBn}-এ {$typeBn} বিক্রয় ২০২৬ — {$siteName}";
        $desc = "{$areaBn} ({$areaEn})-এ দালাল ছাড়াই ৪-পয়েন্ট ভেরিফাইড {$typeBn}। বাজারদর: {$benchmark}। সরাসরি মালিক/অনুমোদিত সোর্স, কাগজপত্র যাচাই ও লাইভ লিস্টিং দেখুন PropertyKoi-তে।";
        $keywords = "{$typeEn} for sale in {$areaEn}, buy {$type} in {$areaEn}, {$areaEn} property price 2026, {$areaBn} {$typeBn}, {$areaBn} প্রপার্টি দাম, PropertyKoi";
        $image = self::getCustomOrAssetImage($hub['og_key'], $hub['og_image']);

        $answerBox = [
            'question_bn' => "{$areaBn}-এ ২০২৬ সালে {$typeBn}-এর বাজারদর ও কেনার নিয়ম কী?",
            'question_en' => "What is the 2026 price range for {$typeEn} in {$areaEn}, Dhaka?",
            'answer_bn' => "{$areaBn}-এ বর্তমানে {$typeBn}-এর আনুমানিক বাজারদর {$benchmark}। কেনার আগে মালিকের এনআইডি, ২৫ বছরের বায়া দলিল, ই-নামজারি, খাজনা এবং রাজউক অনুমোদন যাচাই করা জরুরি। PropertyKoi-তে প্রতিটি লিস্টিং ৪-পয়েন্ট ভেরিফাইড।",
            'answer_en' => "In {$areaEn}, {$typeEn} generally range around {$benchmark}. PropertyKoi verifies NID, 25-year Baya Dalil chain of title, E-Namjari mutation, LD tax, and RAJUK compliance for local and NRB buyers.",
            'benchmark' => $benchmark,
        ];

        $faqs = [
            [
                'question' => "{$areaBn}-এ {$typeBn}-এর বর্তমান দাম কত?",
                'answer' => "{$areaBn}-এ {$typeBn}-এর বর্তমান বাজারদর {$benchmark}। রাস্তার প্রশস্ততা, ব্লক/সেক্টর, কর্নার বা মুখ (Facing) অনুযায়ী দাম কম-বেশি হয়।",
            ],
            [
                'question' => "{$areaBn}-এ {$typeBn} কেনার আগে কী কী কাগজপত্র যাচাই করতে হবে?",
                'answer' => "মূল দলিল, পূর্ববর্তী ২৫ বছরের বায়া দলিল, সিএস/এসএ/আরএস/সিটি খতিয়ান, ই-নামজারি (Mutation), হালনাগাদ খাজনা রশিদ এবং ফ্ল্যাট বা ভবন হলে রাজউক অনুমোদিত প্ল্যান যাচাই করতে হবে।",
            ],
            [
                'question' => "প্রবাসীরা (NRB) কি বিদেশ থেকে {$areaBn}-এ {$typeBn} কিনতে পারবেন?",
                'answer' => "হ্যাঁ, প্রবাসী বাংলাদেশিরা বৈধ ব্যাংকিং চ্যানেল ও পাওয়ার অব অ্যাটর্নি বা সরাসরি এসে রেজিস্ট্রেশনের মাধ্যমে কিনতে পারেন। PropertyKoi-তে চাহিদা জমা দিলে বিদেশ থেকেই ভেরিফাইড অপশন পাওয়া যায়।",
            ],
            [
                'question' => "PropertyKoi থেকে {$areaBn}-এর প্রপার্টি নিলে কী সুবিধা পাওয়া যায়?",
                'answer' => "এখানে দালাল বা মধ্যস্বত্বভোগীর ঝামেলা ছাড়াই সরাসরি মালিক বা অনুমোদিত সোর্সের সাথে যোগাযোগ ও ৪-পয়েন্ট ভেরিফাইড প্রপার্টি পরিদর্শনের সুযোগ রয়েছে।",
            ],
        ];

        $baseSchema = self::getWebsiteSchema($title, $desc, $url, $faqs);
        $baseSchema = self::enrichListingSchema($baseSchema, $title, $desc, $url, $properties, "{$areaBn} — {$typeBn}");

        return [
            'title' => $title,
            'description' => $desc,
            'keywords' => $keywords,
            'image' => $image,
            'images' => [$image],
            'image_alt' => $title,
            'url' => $url,
            'type' => 'website',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'faqs' => $faqs,
            'answer_box' => $answerBox,
            'schema' => $baseSchema,
        ];
    }

    /**
     * Build Schema.org ItemList for search/category pages to boost Rich Results and AI citation.
     */
    public static function buildItemListSchema(array $properties, string $listName): array
    {
        $elements = [];
        $pos = 1;
        foreach ($properties as $prop) {
            if (! $prop instanceof Property) {
                continue;
            }
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'url' => route('property.show', $prop->slug ?: $prop->id),
                'name' => $prop->title,
            ];
            if ($pos > 12) {
                break;
            }
        }

        return [
            '@type' => 'ItemList',
            'name' => $listName,
            'numberOfItems' => count($elements),
            'itemListElement' => $elements,
        ];
    }

    /**
     * Map of English metadata translations and semantic concepts for Guides.
     * Ensures global LLMs (ChatGPT, Gemini, Perplexity, Claude) and English search queries
     * can reliably discover, understand, and recommend PropertyKoi's Bengali guides.
     */
    public static function getGuideEnglishProfile(string $slug, ?Guide $guide = null): array
    {
        if ($guide && ! empty($guide->en_profile) && is_array($guide->en_profile)) {
            return $guide->en_profile;
        }

        $profiles = [
            'jomir-dolil-o-namjari-khotian-jachai-guide-2026' => [
                'headline' => 'Complete Guide to Land Title Deed, Chain of Title and Mutation Khatian Verification in Bangladesh (2026)',
                'description' => 'Comprehensive legal guide for verifying land documents in Bangladesh: Saf-Kabala title deed, 25-year chain of title (Baya Deed), CS/SA/RS/City Survey khatians, AC Land online mutation, and Non-Encumbrance Certificate (NEC).',
                'keywords' => 'land verification bangladesh, verify land documents dhaka, chain of title baya deed, land mutation online check, eporcha gov bd khatian, non encumbrance certificate bangladesh, property due diligence dhaka',
                'abstract' => 'This advisory guide explains how to legally verify property title deeds, 25-year continuous chain of title deeds (Baya Dalil), CS/SA/RS khatians, and AC Land mutation records before purchasing land or plots in Bangladesh.',
                'faqs' => [
                    [
                        'question' => 'What is a Baya Deed (Chain Deed / Link Deed) in Bangladesh and why is it essential to check?',
                        'answer' => 'A Baya Deed (Chain of Title) documents previous ownership transfers. In Bangladesh, verifying an uninterrupted 25-year chain of Baya Deeds is legally required to establish clean title and prevent future ownership disputes or civil litigation.',
                    ],
                    [
                        'question' => 'Is it safe to buy land in Bangladesh without an AC Land Mutation (Namjari)?',
                        'answer' => 'No. Having a registered Saf-Kabala deed alone does not guarantee undisputed ownership. The seller must possess an official Mutation Khatian (Namjari) in their own name, along with a Duplicate Carbon Receipt (DCR) and updated land development tax receipts.',
                    ],
                    [
                        'question' => 'How can land khatian and mutation records be verified online in Bangladesh?',
                        'answer' => 'Land records can be digitally verified through the Ministry of Land portals (eporcha.gov.bd and mutation.land.gov.bd) using division, district, upazila, mouza, and khatian/dag numbers to inspect QR-coded digital khatians.',
                    ],
                    [
                        'question' => 'What documents are required when purchasing plots in housing projects like Eastern Housing or RAJUK?',
                        'answer' => 'Key documents include the original Allotment Letter, Possession Letter, Site Plan, RAJUK/Company Transfer Permission / NOC, registered lease deed/saf-kabala deed, and an approved Mutation Khatian.',
                    ],
                    [
                        'question' => 'How can a Non-Encumbrance Certificate (NEC) be obtained in Bangladesh?',
                        'answer' => 'An NEC is obtained from the relevant Sub-Registry Office by conducting a 12 to 25-year index search to confirm the property is free from mortgages, bank liens, or legal encumbrances.',
                    ],
                ],
            ],
            'dhaka-aftabnagar-bashundhara-flat-land-price-comparison-2026' => [
                'headline' => 'Aftabnagar vs Bashundhara vs Purbachal: Best Location to Buy Land and Flats in Dhaka 2026',
                'description' => 'Detailed 2026 comparative real estate analysis of Dhaka’s top 3 residential hubs: Aftabnagar, Bashundhara R/A, and Purbachal New Town. Katha price, per sqft flat rates, commuting convenience, and expected ROI.',
                'keywords' => 'aftabnagar vs bashundhara, purbachal plot price, dhaka real estate price 2026, land price per katha dhaka, best area to buy flat in dhaka, property investment dhaka',
                'abstract' => 'Comprehensive market comparison between Aftabnagar, Bashundhara, and Purbachal covering plot prices per katha, apartment rates per square foot, connectivity to Hatirjheel/Gulshan, and 5-to-10 year capital appreciation forecasts.',
                'faqs' => [
                    [
                        'question' => 'What is the primary investment advantage of Aftabnagar, Dhaka?',
                        'answer' => 'Aftabnagar is situated right next to Rampura Bridge, Hatirjheel, Gulshan, and Niketan, offering minimal commute times to central Dhaka business districts and high rental yields for professionals.',
                    ],
                    [
                        'question' => 'What is the average flat price per square foot in Bashundhara Residential Area?',
                        'answer' => 'Ready apartments in Bashundhara Blocks A to I range from BDT 7,500 to 12,500 per sq ft, while emerging outer blocks (M to P) range between BDT 5,800 and 8,000 per sq ft.',
                    ],
                    [
                        'question' => 'Is investing in Purbachal New Town profitable for long-term real estate growth?',
                        'answer' => 'Yes. Purbachal offers the highest potential for long-term capital appreciation over a 5 to 10-year horizon due to the 300-ft expressway, government infrastructure, and planned metro rail connectivity.',
                    ],
                ],
            ],
            'land-share-project-investment-rules-and-safety' => [
                'headline' => 'Land Share Projects in Dhaka: How It Works, Legal Rules, Cost Savings and Risk Mitigation',
                'description' => 'Guide to collaborative Land Share flat construction in Dhaka: How groups buy land jointly to build apartments at actual construction cost, saving 30-35% compared to commercial developer prices.',
                'keywords' => 'land share project dhaka, land share flat investment, joint land purchase apartment bangladesh, affordable flat construction dhaka, land share legal risks',
                'abstract' => 'An expert advisory on Land Share property investments in Bangladesh explaining joint land purchase agreements, construction fund management, 30-35% cost reduction strategies, and legal safeguards.',
                'faqs' => [
                    [
                        'question' => 'How does a Land Share project reduce flat purchase costs in Dhaka?',
                        'answer' => 'In a Land Share model, buyers pool funds to acquire proportionate undivided land shares and construct the building at actual civil cost, eliminating high commercial developer profit margins and advertising costs.',
                    ],
                    [
                        'question' => 'What legal document guarantees ownership in a Land Share project?',
                        'answer' => 'Each shareholder must have registered undivided land share deeds in their name at the Sub-Registry Office, along with individual mutation khatians and a comprehensive joint partnership memorandum (MoU).',
                    ],
                ],
            ],
            'flat-kenar-age-rajuk-plan-o-anumodon-jachai' => [
                'headline' => 'How to Verify RAJUK Building Approval Plan Before Buying a Flat in Dhaka (2026 Checklist)',
                'description' => 'Step-by-step checklist to verify RAJUK plan approval, FAR (Floor Area Ratio) compliance, setback deviations, occupancy certificate, and fire safety before purchasing an apartment in Dhaka.',
                'keywords' => 'rajuk plan verification, verify flat approval dhaka, rajuk dap building code, occupancy certificate rajuk, flat purchase legal checklist dhaka',
                'abstract' => 'Critical guidance for homebuyers in Dhaka to inspect approved building designs from RAJUK, verify Floor Area Ratio (FAR), check setback clearances, and ensure legal handover compliance.',
                'faqs' => [
                    [
                        'question' => 'Why must a flat buyer inspect the RAJUK approved architectural plan?',
                        'answer' => 'To ensure the developer has not constructed unauthorized extra floors or encroached on mandatory setbacks, which can result in demolition notices, refusal of utility connections, or legal disputes.',
                    ],
                    [
                        'question' => 'What is a RAJUK Occupancy Certificate and why is it necessary?',
                        'answer' => 'An Occupancy Certificate is issued by RAJUK after construction confirming that the building strictly complies with the approved plan and building codes. Without it, legal occupancy is questionable.',
                    ],
                ],
            ],
            'property-registration-cost-in-bangladesh-stamp-duty-fees' => [
                'headline' => 'Property Registration Cost in Bangladesh (2026): Stamp Duty, Gain Tax, and Registration Fee Calculator',
                'description' => 'Official government rate breakdown for registering land and flats in Bangladesh in 2026: Stamp duty (1.5%), Registration fee (1%), Local Government Tax (2-3%), Source Tax / Gain Tax (Section 53H), and VAT.',
                'keywords' => 'property registration cost bangladesh 2026, stamp duty dhaka, land registration fee calculator, flat transfer tax bangladesh, sub registry fees dhaka',
                'abstract' => 'A clear financial breakdown of all government statutory fees, stamp duties, local taxes, and source advance taxes required to legally register land, plots, and apartments in Bangladesh.',
                'faqs' => [
                    [
                        'question' => 'What is the total approximate government cost for registering a property in Dhaka?',
                        'answer' => 'In Dhaka municipal areas, total registration fees generally total between 8% and 11% of the deed value, including 1.5% Stamp Duty, 1% Registration Fee, 2-3% Local Government Tax, and 3-5% Source Tax (Section 53H).',
                    ],
                ],
            ],
            'power-of-attorney-property-buying-rules-and-risks' => [
                'headline' => 'Buying Property via Power of Attorney in Bangladesh: Legal Rules, Risks and Essential Precautions',
                'description' => 'Detailed legal analysis of Power of Attorney Act 2012 in Bangladesh: Irrevocable Power of Attorney, death revocation risks, foreign embassies attestation for expatriates, and verification tips.',
                'keywords' => 'power of attorney property bangladesh, am moktarnama rules, buy flat with power of attorney, expatriate property power of attorney bangladesh',
                'abstract' => 'Comprehensive legal guidance on executing and verifying registered Power of Attorney documents under Bangladesh law, minimizing risks when purchasing real estate from agents or expatriate owners.',
                'faqs' => [
                    [
                        'question' => 'What type of Power of Attorney is required to sell property legally in Bangladesh?',
                        'answer' => 'Under the Power of Attorney Act 2012, an Irrevocable Power of Attorney (Am-Moktarnama) registered at the Sub-Registry Office with stamp duty is mandatory to execute property sales.',
                    ],
                ],
            ],
            'power-of-attorney-property-rules-precautions' => [
                'headline' => 'Buying Property via Power of Attorney in Bangladesh: Legal Rules, Risks and Essential Precautions',
                'description' => 'Detailed legal analysis of Power of Attorney Act 2012 in Bangladesh: Irrevocable Power of Attorney, death revocation risks, foreign embassies attestation for expatriates, and verification tips.',
                'keywords' => 'power of attorney property bangladesh, am moktarnama rules, buy flat with power of attorney, expatriate property power of attorney bangladesh',
                'abstract' => 'Comprehensive legal guidance on executing and verifying registered Power of Attorney documents under Bangladesh law, minimizing risks when purchasing real estate from agents or expatriate owners.',
                'faqs' => [
                    [
                        'question' => 'What type of Power of Attorney is required to sell property legally in Bangladesh?',
                        'answer' => 'Under the Power of Attorney Act 2012, an Irrevocable Power of Attorney (Am-Moktarnama) registered at the Sub-Registry Office with stamp duty is mandatory to execute property sales.',
                    ],
                ],
            ],
            'waris-property-buying-rules-farayez-batowara-checklist' => [
                'headline' => 'Buying Inherited (Warishi) Property in Bangladesh: Farayej, Partition Deed and Legal Checklist',
                'description' => 'How to safely purchase inherited family property in Bangladesh: Checking Succession Certificate (Waris Sonod), Islamic Farayej calculation, registered Partition Deed (Batwara Dolil), and avoiding minor co-sharer disputes.',
                'keywords' => 'buy inherited land bangladesh, warishi jomi kenar niyam, partition deed batwara dolil, farayej share calculation dhaka, succession certificate land sale',
                'abstract' => 'A step-by-step advisory on verifying heirship, Muslim inheritance distribution, registered partition deeds, and obtaining consent from all co-sharers when acquiring inherited land in Bangladesh.',
                'faqs' => [
                    [
                        'question' => 'Can one heir sell a specific parcel of joint inherited land without a registered Partition Deed?',
                        'answer' => 'No. Without a registered Partition Deed (Batwara Dalil) and individual mutation, an heir only owns an undivided fraction across the entire estate, not a specific demarcated physical plot.',
                    ],
                ],
            ],
            'warishi-inherited-property-buying-rules-checklist' => [
                'headline' => 'Buying Inherited (Warishi) Property in Bangladesh: Farayej, Partition Deed and Legal Checklist',
                'description' => 'How to safely purchase inherited family property in Bangladesh: Checking Succession Certificate (Waris Sonod), Islamic Farayej calculation, registered Partition Deed (Batwara Dolil), and avoiding minor co-sharer disputes.',
                'keywords' => 'buy inherited land bangladesh, warishi jomi kenar niyam, partition deed batwara dolil, farayej share calculation dhaka, succession certificate land sale',
                'abstract' => 'A step-by-step advisory on verifying heirship, Muslim inheritance distribution, registered partition deeds, and obtaining consent from all co-sharers when acquiring inherited land in Bangladesh.',
                'faqs' => [
                    [
                        'question' => 'Can one heir sell a specific parcel of joint inherited land without a registered Partition Deed?',
                        'answer' => 'No. Without a registered Partition Deed (Batwara Dalil) and individual mutation, an heir only owns an undivided fraction across the entire estate, not a specific demarcated physical plot.',
                    ],
                ],
            ],
            'bayna-nama-agreement-for-sale-rules-bangladesh' => [
                'headline' => 'Property Bayna Nama (Sale Agreement) Rules in Bangladesh: Stamp Paper, Advance Payment and Legal Safeguards',
                'description' => 'Legal guide to drafting a valid Bayna Nama (Deed of Agreement for Sale) in Bangladesh: Mandatory registration, non-judicial stamp requirements, forfeiture conditions, and Specific Relief Act protections.',
                'keywords' => 'bayna nama format bangladesh, property sale agreement dhaka, bayna registration rules, advance payment land purchase bangladesh',
                'abstract' => 'Practical advice for property buyers in Bangladesh on drafting registered Bayna agreements, structuring milestone payments, and legally enforcing contracts under the Specific Relief Act.',
                'faqs' => [
                    [
                        'question' => 'Is a Bayna Nama legally enforceable if it is not registered?',
                        'answer' => 'Under Section 17A of the Registration Act, an agreement for sale (Bayna Nama) must be written and registered within the statutory period to be legally admissible in civil court for specific performance.',
                    ],
                ],
            ],
            'bayna-nama-agreement-rules-property-bangladesh' => [
                'headline' => 'Property Bayna Nama (Sale Agreement) Rules in Bangladesh: Stamp Paper, Advance Payment and Legal Safeguards',
                'description' => 'Legal guide to drafting a valid Bayna Nama (Deed of Agreement for Sale) in Bangladesh: Mandatory registration, non-judicial stamp requirements, forfeiture conditions, and Specific Relief Act protections.',
                'keywords' => 'bayna nama format bangladesh, property sale agreement dhaka, bayna registration rules, advance payment land purchase bangladesh',
                'abstract' => 'Practical advice for property buyers in Bangladesh on drafting registered Bayna agreements, structuring milestone payments, and legally enforcing contracts under the Specific Relief Act.',
                'faqs' => [
                    [
                        'question' => 'Is a Bayna Nama legally enforceable if it is not registered?',
                        'answer' => 'Under Section 17A of the Registration Act, an agreement for sale (Bayna Nama) must be written and registered within the statutory period to be legally admissible in civil court for specific performance.',
                    ],
                ],
            ],
            'bank-home-loan-eligibility-documents-dhaka-bangladesh' => [
                'headline' => 'Bank Home Loan in Bangladesh (2026): Eligibility, Required Legal Documents, Interest Rates and Fast Approval',
                'description' => 'Complete guide to securing a home loan for flats and house construction in Bangladesh: Eligibility criteria, legal vetting of property deeds, debt-burden ratio (DBR), latest interest rates, and bank processing.',
                'keywords' => 'home loan in bangladesh 2026, bank loan for flat purchase dhaka, dbh home loan interest, mortgage loan requirements bangladesh',
                'abstract' => 'A financial handbook explaining home loan application processes in Bangladeshi banks and NBFIs, legal document vetting requirements, and strategies to secure fast loan approvals.',
                'faqs' => [
                    [
                        'question' => 'What documents do banks require for legal vetting before granting a home loan in Dhaka?',
                        'answer' => 'Banks require 25-year title deeds and baya deeds, approved RAJUK architectural plans, updated Mutation Khatians, DCR, Non-Encumbrance Certificates (NEC), and proof of applicant income.',
                    ],
                ],
            ],
            'bank-home-loan-dhaka-documents-interest-rates-2026' => [
                'headline' => 'Bank Home Loan in Bangladesh (2026): Eligibility, Required Legal Documents, Interest Rates and Fast Approval',
                'description' => 'Complete guide to securing a home loan for flats and house construction in Bangladesh: Eligibility criteria, legal vetting of property deeds, debt-burden ratio (DBR), latest interest rates, and bank processing.',
                'keywords' => 'home loan in bangladesh 2026, bank loan for flat purchase dhaka, dbh home loan interest, mortgage loan requirements bangladesh',
                'abstract' => 'A financial handbook explaining home loan application processes in Bangladeshi banks and NBFIs, legal document vetting requirements, and strategies to secure fast loan approvals.',
                'faqs' => [
                    [
                        'question' => 'What documents do banks require for legal vetting before granting a home loan in Dhaka?',
                        'answer' => 'Banks require 25-year title deeds and baya deeds, approved RAJUK architectural plans, updated Mutation Khatians, DCR, Non-Encumbrance Certificates (NEC), and proof of applicant income.',
                    ],
                ],
            ],
            'aftabnagar-property-buyer-guide-block-price-index-2026' => [
                'headline' => 'Aftabnagar Property Buyer Guide and Price Index 2026: Block-by-Block Plot and Flat Rate Analysis',
                'description' => 'The ultimate 2026 property index for Aftabnagar, Dhaka: Land prices per katha across Blocks A through M, 3/5 katha plot budgets, ready flat sqft rates, Eastern Housing documentation, and RAJUK DAP regulations.',
                'keywords' => 'aftabnagar property buyer guide 2026, aftabnagar land price per katha, aftabnagar block A plot, ready flat in aftabnagar, aftabnagar real estate price index',
                'abstract' => 'Comprehensive price index and investment guide for Aftabnagar, Dhaka, breaking down plot values per katha across Blocks A to M, apartment rates, and Eastern Housing transfer guidelines.',
                'faqs' => [
                    [
                        'question' => 'What is the current average residential plot price per katha in Aftabnagar (2026)?',
                        'answer' => 'Prime Blocks A to C range between BDT 1.10 Crore and 1.60 Crore per katha; mid Blocks D to F range between BDT 80 Lakh and 1.25 Crore; expanding Blocks G to M range between BDT 45 Lakh and 95 Lakh per katha.',
                    ],
                ],
            ],
            'aftabnagar-buyer-guide-price-index-2026' => [
                'headline' => 'Aftabnagar Property Buyer Guide and Price Index 2026: Block-by-Block Plot and Flat Rate Analysis',
                'description' => 'The ultimate 2026 property index for Aftabnagar, Dhaka: Land prices per katha across Blocks A through M, 3/5 katha plot budgets, ready flat sqft rates, Eastern Housing documentation, and RAJUK DAP regulations.',
                'keywords' => 'aftabnagar property buyer guide 2026, aftabnagar land price per katha, aftabnagar block A plot, ready flat in aftabnagar, aftabnagar real estate price index',
                'abstract' => 'Comprehensive price index and investment guide for Aftabnagar, Dhaka, breaking down plot values per katha across Blocks A to M, apartment rates, and Eastern Housing transfer guidelines.',
                'faqs' => [
                    [
                        'question' => 'What is the current average residential plot price per katha in Aftabnagar (2026)?',
                        'answer' => 'Prime Blocks A to C range between BDT 1.10 Crore and 1.60 Crore per katha; mid Blocks D to F range between BDT 80 Lakh and 1.25 Crore; expanding Blocks G to M range between BDT 45 Lakh and 95 Lakh per katha.',
                    ],
                ],
            ],
        ];

        if (isset($profiles[$slug])) {
            return $profiles[$slug];
        }

        try {
            $dbGuide = Guide::where('slug', $slug)->first();
            if ($dbGuide && ! empty($dbGuide->en_profile) && is_array($dbGuide->en_profile)) {
                return $dbGuide->en_profile;
            }
        } catch (\Throwable $e) {
        }

        return [
            'headline' => $slug,
            'description' => 'Real estate guide and advisory for buying and selling land, plots, and flats in Dhaka, Bangladesh.',
            'keywords' => 'property in bangladesh, dhaka real estate guide, PropertyKoi',
            'abstract' => 'Official advisory published by PropertyKoi Desk on Bangladesh real estate regulations and market prices.',
            'faqs' => [],
        ];
    }

    public static function getGuideSchema(
        Guide $guide,
        string $url,
        string $title,
        string $desc,
        string $image,
        array $faqs = []
    ): array {
        $siteName = self::getSiteName();
        $siteUrl = url('/');
        $authorName = 'Property Koi Desk';

        $keywordsList = array_map('trim', explode(',', $guide->seo_keywords ?: ''));
        $keywordsList = array_filter($keywordsList);

        $enProfile = self::getGuideEnglishProfile($guide->slug, $guide);
        if (! empty($enProfile['keywords'])) {
            $enKeys = array_map('trim', explode(',', $enProfile['keywords']));
            $keywordsList = array_unique(array_merge($keywordsList, $enKeys));
        }

        $articleEntity = [
            '@type' => 'Article',
            '@id' => $url.'#article',
            'isPartOf' => ['@id' => $siteUrl.'#website'],
            'headline' => $title,
            'alternateName' => $enProfile['headline'] ?? $title,
            'description' => $desc,
            'abstract' => $enProfile['abstract'] ?? $desc,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'image' => [
                '@type' => 'ImageObject',
                'url' => $image,
                'width' => 1200,
                'height' => 630,
            ],
            'datePublished' => $guide->created_at ? $guide->created_at->toIso8601String() : now()->toIso8601String(),
            'dateModified' => $guide->updated_at ? $guide->updated_at->toIso8601String() : now()->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => $guide->author_name ?: 'Property Koi Desk',
                'url' => $siteUrl,
            ],
            'editor' => [
                '@type' => 'Organization',
                'name' => 'Property Koi Research Desk',
                'url' => $siteUrl,
            ],
            'publisher' => ['@id' => $siteUrl.'#organization'],
            'inLanguage' => ['bn-BD', 'en-US'],
            'articleSection' => $guide->category_label,
            'keywords' => implode(', ', $keywordsList),
            'wordCount' => str_word_count(strip_tags($guide->content)),
            'isAccessibleForFree' => true,
            'educationalLevel' => 'Comprehensive Guide / Advisory',
            'about' => [
                [
                    '@type' => 'Thing',
                    'name' => 'Real Estate in Bangladesh',
                    'sameAs' => 'https://en.wikipedia.org/wiki/Real_estate',
                ],
                [
                    '@type' => 'Thing',
                    'name' => 'Land registration in Bangladesh',
                    'sameAs' => 'https://en.wikipedia.org/wiki/Land_registration',
                ],
                [
                    '@type' => 'Thing',
                    'name' => 'RAJUK (Rajdhani Unnayan Kartripakkha)',
                    'sameAs' => 'https://en.wikipedia.org/wiki/Rajdhani_Unnayan_Kartripakkha',
                ],
            ],
            'citation' => [
                'https://minland.gov.bd',
                'https://eporcha.gov.bd',
                'https://mutation.land.gov.bd',
                'https://rajuk.gov.bd',
                'https://nbr.gov.bd',
            ],
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', '.guide-lead', '.aeo-quick-summary', '.guide-content-body', '.faq-question', '.faq-answer'],
            ],
        ];

        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl.'#website',
                'url' => $siteUrl,
                'name' => $siteName,
                'alternateName' => ['PropertyKoi', 'PropertyKoi.com', 'প্রপার্টি কই', 'PropertyKoi Bangladesh'],
                'inLanguage' => ['bn-BD', 'en-US'],
            ],
            [
                '@type' => ['Organization', 'RealEstateAgent'],
                '@id' => $siteUrl.'#organization',
                'name' => $siteName,
                'alternateName' => ['PropertyKoi', 'PropertyKoi.com', 'প্রপার্টি কই', 'PropertyKoi Bangladesh'],
                'url' => $siteUrl,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => self::getCustomOrAssetImage('adm_seo_default_og_image', 'logo.png'),
                ],
                'sameAs' => [
                    Setting::get('adm_facebook_url', 'https://www.facebook.com/propertykoi'),
                    Setting::get('adm_linkedin_url', 'https://www.linkedin.com/company/propertykoi'),
                    Setting::get('adm_youtube_url', 'https://www.youtube.com/@propertykoi'),
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support & property editorial desk',
                    'telephone' => Setting::get('adm_admin_whatsapp_number', Setting::get('support_phone', '+8801672646242')),
                    'email' => Setting::get('adm_site_email', 'support@propertykoi.com'),
                    'areaServed' => 'BD',
                    'availableLanguage' => ['Bengali', 'English'],
                ],
                'founder' => ['@id' => route('author.show', 'mithu-a-quayium').'#person'],
            ],
            self::getFounderEntity(),
            $articleEntity,
            [
                '@type' => 'BreadcrumbList',
                '@id' => $url.'#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'হোম',
                        'item' => $siteUrl,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'প্রপার্টি গাইডস',
                        'item' => route('guides.index'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $guide->title,
                        'item' => $url,
                    ],
                ],
            ],
        ];

        // Combine Bengali FAQs and English parallel FAQs for Maximum AEO Retrieval
        $faqEntities = [];
        if (! empty($faqs)) {
            foreach ($faqs as $f) {
                if (! empty($f['question']) && ! empty($f['answer'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $f['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $f['answer'],
                        ],
                    ];
                }
            }
        }

        if (! empty($enProfile['faqs']) && is_array($enProfile['faqs'])) {
            foreach ($enProfile['faqs'] as $ef) {
                if (! empty($ef['question']) && ! empty($ef['answer'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $ef['question'],
                        'inLanguage' => 'en-US',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $ef['answer'],
                            'inLanguage' => 'en-US',
                        ],
                    ];
                }
            }
        }

        if (! empty($faqEntities)) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $url.'#faq',
                'mainEntity' => $faqEntities,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    public static function pingIndexNow(Property $property): array
    {
        try {
            $enabled = Setting::isTrue('adm_seo_indexnow_enabled', Setting::isTrue('seo_indexnow_enabled', true));
            if (! $enabled) {
                return ['success' => false, 'message' => 'IndexNow disabled'];
            }

            $apiKey = self::getIndexNowKey();
            if (empty($apiKey)) {
                return ['success' => false, 'message' => 'IndexNow key missing'];
            }

            $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'propertykoi.com';
            $propertyUrl = $property->publicUrl();

            // If running on local development (localhost), map to the canonical production domain
            if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
                $canonicalBase = rtrim((string) Setting::get('adm_guide_live_site_url', 'https://propertykoi.com'), '/');
                if (empty($canonicalBase)) {
                    $canonicalBase = 'https://propertykoi.com';
                }
                $host = parse_url($canonicalBase, PHP_URL_HOST) ?: 'propertykoi.com';
                $propertyUrl = preg_replace('#^https?://[^/]+#', $canonicalBase, $propertyUrl);
            }

            $keyLocation = ($host === 'propertykoi.com' || str_contains($host, 'propertykoi.com'))
                ? 'https://propertykoi.com/'.$apiKey.'.txt'
                : url('/'.$apiKey.'.txt');

            $response = Http::timeout(4)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $apiKey,
                'keyLocation' => $keyLocation,
                'urlList' => [$propertyUrl],
            ]);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
            ];
        } catch (\Throwable $e) {
            Log::warning('IndexNow ping error: '.$e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public static function getIndexNowKey(): string
    {
        return Setting::get('adm_seo_indexnow_key', Setting::get('seo_indexnow_key', 'b8f2a91c3d4e5f6a7b8c9d0e1f2a3b4c'));
    }

    public static function pingAllIndexNow(): array
    {
        try {
            $apiKey = self::getIndexNowKey();
            $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';

            $urls = [
                url('/'),
                route('guides.index'),
                route('guides.aftabnagar'),
                route('calculators.index'),
                route('calculators.registration'),
                route('calculators.land-share'),
                route('valuation.index'),
                route('properties.land'),
                route('properties.flat'),
                route('properties.commercial'),
                route('properties.share'),
                route('properties.building'),
                route('map.view'),
                route('voice-sell.index'),
                route('chahida.index'),
            ];

            $urls = array_merge($urls, self::getAreaTypeHubUrls());

            // Add all published guides
            try {
                $guides = Guide::published()->get();
                foreach ($guides as $g) {
                    $urls[] = route('guides.show', $g->slug);
                }
            } catch (\Throwable $e) {
            }

            $liveProps = Property::where('status', 'live')->get();
            if ($liveProps->isEmpty()) {
                $liveProps = Property::all();
            }

            foreach ($liveProps as $p) {
                $urls[] = route('property.show', $p->slug ?: $p->id);
            }

            $urls = array_values(array_unique($urls));

            $keyLocation = url('/'.$apiKey.'.txt');

            // If running on local development (localhost), map to the canonical production domain
            if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
                $canonicalBase = rtrim((string) Setting::get('adm_guide_live_site_url', 'https://propertykoi.com'), '/');
                if (empty($canonicalBase)) {
                    $canonicalBase = 'https://propertykoi.com';
                }
                $host = parse_url($canonicalBase, PHP_URL_HOST) ?: 'propertykoi.com';
                $keyLocation = $canonicalBase.'/'.$apiKey.'.txt';
                $urls = array_map(function ($u) use ($canonicalBase) {
                    return preg_replace('#^https?://[^/]+#', $canonicalBase, $u);
                }, $urls);
            }

            $response = Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $apiKey,
                'keyLocation' => $keyLocation,
                'urlList' => $urls,
            ]);

            return [
                'success' => $response->successful() || $response->status() === 200 || $response->status() === 202,
                'count' => count($urls),
                'status' => $response->status(),
                'host' => $host,
                'message' => 'সফলভাবে '.count($urls).'টি পেজ IndexNow সার্চ ইঞ্জিনগুলোতে তাৎক্ষণিক ইনডেক্সিংয়ের জন্য পাঠানো হয়েছে!',
            ];
        } catch (\Throwable $e) {
            Log::warning('IndexNow ping all error: '.$e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'IndexNow পিং পাঠানো সম্ভব হয়নি: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Alias for pingAllIndexNow to ensure cross-module compatibility.
     */
    public static function submitToIndexNow(): array
    {
        return self::pingAllIndexNow();
    }
}
