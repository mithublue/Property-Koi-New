<?php

namespace App\Services;

class DemandParserService
{
    /**
     * Area keyword map (Bengali/English aliases => canonical area name used in Property & BuyerDemand).
     */
    private const AREA_MAP = [
        'Aftabnagar'      => ['আফতাবনগর', 'aftabnagar', 'aftab nagar'],
        'Bashundhara R/A' => ['বসুন্ধরা', 'bashundhara', 'basundhara'],
        'Purbachal'       => ['পূর্বাচল', 'purbachal', 'purbachol'],
        'Uttara'          => ['উত্তরা', 'uttara'],
        'Gulshan'         => ['গুলশান', 'gulshan'],
        'Banani'          => ['বনানী', 'বনানি', 'banani'],
        'Baridhara'       => ['বারিধারা', 'baridhara'],
        'Dhanmondi'       => ['ধানমন্ডি', 'ধানমণ্ডি', 'dhanmondi'],
        'Mirpur'          => ['মিরপুর', 'mirpur'],
        'Banasree'        => ['বনশ্রী', 'banasree', 'bonosree'],
        'Keraniganj'      => ['কেরানীগঞ্জ', 'কেরানিগঞ্জ', 'keraniganj'],
        'Badda'           => ['বাড্ডা', 'badda'],
        'Rampura'         => ['রামপুরা', 'rampura'],
        'Mohammadpur'     => ['মোহাম্মদপুর', 'mohammadpur'],
        'Khilgaon'        => ['খিলগাঁও', 'khilgaon'],
        'Motijheel'       => ['মতিঝিল', 'motijheel'],
        'Jatrabari'       => ['যাত্রাবাড়ী', 'যাত্রাবাড়ি', 'jatrabari'],
        'Savar'           => ['সাভার', 'savar'],
        'Gazipur'         => ['গাজীপুর', 'gazipur'],
    ];

    /**
     * Parse natural-language Bengali/English buyer demand text + optional quick overrides
     * into fillable BuyerDemand model attributes.
     */
    public static function parse(string $rawText, array $overrides = []): array
    {
        $normalized = self::normalizeText($rawText);

        $propertyType = self::detectPropertyType($normalized, $overrides['property_type'] ?? null);
        $areas        = self::detectAreas($normalized, $overrides['preferred_areas'] ?? []);
        $blocks       = self::detectBlocks($normalized);
        $facings      = self::detectFacings($normalized);
        $roadWidth    = self::detectRoadWidth($normalized);
        [$minSize, $maxSize]     = self::detectSize($normalized, $propertyType);
        [$minBudget, $maxBudget] = self::detectBudget($normalized);
        $purpose      = self::detectPurpose($normalized);
        $timeline     = self::detectTimeline($normalized);
        $criteria     = self::detectCriteriaDetails($normalized);

        return [
            'property_type'     => $propertyType,
            'preferred_areas'   => !empty($areas) ? $areas : ['Aftabnagar'],
            'preferred_blocks'  => $blocks,
            'preferred_facings' => !empty($facings) ? $facings : ['Any'],
            'min_road_width_ft' => $roadWidth,
            'min_size'          => $minSize,
            'max_size'          => $maxSize,
            'min_budget'        => $minBudget,
            'max_budget'        => $maxBudget,
            'purpose'           => $purpose,
            'purchase_timeline' => $timeline,
            'criteria_details'  => $criteria,
        ];
    }

    /**
     * Convert Bengali digits and common Bengali number words into ASCII digits for reliable regex parsing.
     */
    public static function normalizeText(string $text): string
    {
        $bnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $enDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $out = str_replace($bnDigits, $enDigits, mb_strtolower(trim($text)));

        $wordMap = [
            'দেড়'  => '1.5',
            'দেড়' => '1.5',
            'আড়াই' => '2.5',
            'আড়াই' => '2.5',
            'পৌনে দুই' => '1.75',
            'সাড়ে তিন' => '3.5',
            'সাড়ে তিন' => '3.5',
            'সাড়ে চার' => '4.5',
            'সাড়ে চার' => '4.5',
            'সাড়ে পাঁচ' => '5.5',
            'সাড়ে পাঁচ' => '5.5',
            'এক'   => '1',
            'দুই'  => '2',
            'তিন'  => '3',
            'চার'  => '4',
            'পাঁচ' => '5',
            'ছয়'   => '6',
            'সাত'  => '7',
            'আট'   => '8',
            'নয়'   => '9',
            'দশ'   => '10',
        ];

        foreach ($wordMap as $bnWord => $num) {
            $out = preg_replace('/(?<=^|\s)' . preg_quote($bnWord, '/') . '(?=\s|$)/u', $num, $out) ?? $out;
        }

        return $out;
    }

    private static function detectPropertyType(string $text, ?string $override): string
    {
        $allowed = ['land', 'flat', 'land_share', 'commercial', 'any'];
        if ($override && in_array($override, $allowed, true) && $override !== 'any') {
            return $override;
        }

        if (preg_match('/(ল্যান্ড\s*শেয়ার|ল্যান্ড\s*শেয়ার|শেয়ার\s*ফ্ল্যাট|শেয়ার\s*ফ্ল্যাট|land\s*share)/u', $text)) {
            return 'land_share';
        }
        if (preg_match('/(দোকান|কমার্শিয়াল|কমার্শিয়াল|অফিস|স্পেস|commercial|shop|office|showroom)/u', $text)) {
            return 'commercial';
        }
        if (preg_match('/(ফ্ল্যাট|অ্যাপার্টমেন্ট|স্কয়ার\s*ফিট|স্কয়ার\s*ফিট|বর্গফুট|বেড|flat|apartment|sqft|sft|sq\.ft)/u', $text)) {
            return 'flat';
        }
        if (preg_match('/(জমি|প্লট|কাঠা|শতাংশ|বিঘা|land|plot|katha)/u', $text)) {
            return 'land';
        }

        return ($override && in_array($override, $allowed, true)) ? $override : 'land';
    }

    private static function detectAreas(string $text, array $overrideAreas): array
    {
        $found = [];
        foreach ($overrideAreas as $area) {
            if (is_string($area) && trim($area) !== '') {
                $found[] = trim($area);
            }
        }

        foreach (self::AREA_MAP as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if (str_contains($text, $alias)) {
                    $found[] = $canonical;
                    break;
                }
            }
        }

        return array_values(array_unique($found));
    }

    private static function detectBlocks(string $text): array
    {
        $blocks = [];

        if (preg_match_all('/(?:ব্লক|block|সেক্টর|sector)\s*[-:]?\s*([a-z]{1,2}|\d{1,2})/iu', $text, $m)) {
            foreach ($m[1] as $b) {
                $blocks[] = strtoupper(trim($b));
            }
        }
        if (preg_match_all('/\b([a-n])\s*(?:ব্লক|block)\b/iu', $text, $m2)) {
            foreach ($m2[1] as $b) {
                $blocks[] = strtoupper(trim($b));
            }
        }

        $bnBlockMap = [
            'এ' => 'A', 'বি' => 'B', 'সি' => 'C', 'ডি' => 'D', 'ই' => 'E',
            'এফ' => 'F', 'জি' => 'G', 'এইচ' => 'H', 'আই' => 'I', 'জে' => 'J',
            'কে' => 'K', 'এল' => 'L', 'এম' => 'M', 'এন' => 'N',
        ];
        foreach ($bnBlockMap as $bn => $en) {
            $q = preg_quote($bn, '/');
            if (preg_match('/(?:ব্লক\s*[-:]?\s*' . $q . '|' . $q . '\s*ব্লক)/u', $text)) {
                $blocks[] = $en;
            }
        }

        return array_values(array_unique($blocks));
    }

    private static function detectFacings(string $text): array
    {
        $facings = [];
        if (preg_match('/(দক্ষিণ|south)/u', $text)) {
            $facings[] = 'South';
        }
        if (preg_match('/(উত্তর|north)/u', $text)) {
            $facings[] = 'North';
        }
        if (preg_match('/(পূর্ব|east)/u', $text)) {
            $facings[] = 'East';
        }
        if (preg_match('/(পশ্চিম|west)/u', $text)) {
            $facings[] = 'West';
        }
        return $facings;
    }

    private static function detectRoadWidth(string $text): ?int
    {
        if (preg_match('/(\d{2,3})\s*(?:ফিট|ফুট|ft|feet)\s*(?:রাস্তা|রোড|road)?/u', $text, $m)) {
            $ft = (int) $m[1];
            if ($ft >= 8 && $ft <= 200) {
                return $ft;
            }
        }
        return null;
    }

    private static function detectSize(string $text, string $propertyType): array
    {
        // 1. Land / Katha range or single value
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:থেকে|to|-|–)\s*(\d+(?:\.\d+)?)\s*(?:কাঠা|katha)/u', $text, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:কাঠা|katha)/u', $text, $m)) {
            $val = (float) $m[1];
            return [$val, $val];
        }

        // 2. Sq.ft range or single value
        if (preg_match('/(\d{3,5})\s*(?:থেকে|to|-|–)\s*(\d{3,5})\s*(?:স্কয়ার\s*ফিট|স্কয়ার\s*ফিট|বর্গফুট|sqft|sft|sq\.ft)/u', $text, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }
        if (preg_match('/(\d{3,5})\s*(?:স্কয়ার\s*ফিট|স্কয়ার\s*ফিট|বর্গফুট|sqft|sft|sq\.ft)/u', $text, $m)) {
            $val = (float) $m[1];
            return [max(300, $val - 150), $val + 150];
        }

        // Fallback if flat type mentioned without unit
        if ($propertyType === 'flat' && preg_match('/\b(1\d{3}|2\d{3}|3\d{3})\b/', $text, $m)) {
            $val = (float) $m[1];
            return [max(300, $val - 150), $val + 150];
        }

        return [null, null];
    }

    private static function detectBudget(string $text): array
    {
        $toBdt = function (float $num, string $unit): float {
            $u = mb_strtolower($unit);
            if (str_contains($u, 'কোটি') || str_contains($u, 'crore') || $u === 'cr') {
                return $num * 10000000;
            }
            return $num * 100000; // লাখ / lac / lakh
        };

        // Range with unit at end: "1 থেকে 1.5 কোটি" or "50-80 লাখ"
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:থেকে|to|-|–)\s*(\d+(?:\.\d+)?)\s*(কোটি|crore|cr|লাখ|লক্ষ|lac|lakh)/u', $text, $m)) {
            $min = $toBdt((float) $m[1], $m[3]);
            $max = $toBdt((float) $m[2], $m[3]);
            return [min($min, $max), max($min, $max)];
        }

        // Range with different units: "80 লাখ থেকে 1.2 কোটি"
        if (preg_match('/(\d+(?:\.\d+)?)\s*(কোটি|crore|cr|লাখ|লক্ষ|lac|lakh)\s*(?:থেকে|to|-|–)\s*(\d+(?:\.\d+)?)\s*(কোটি|crore|cr|লাখ|লক্ষ|lac|lakh)/u', $text, $m)) {
            $min = $toBdt((float) $m[1], $m[2]);
            $max = $toBdt((float) $m[3], $m[4]);
            return [min($min, $max), max($min, $max)];
        }

        // Single budget figure -> ±15% range
        if (preg_match('/(\d+(?:\.\d+)?)\s*(কোটি|crore|cr|লাখ|লক্ষ|lac|lakh)/u', $text, $m)) {
            $mid = $toBdt((float) $m[1], $m[2]);
            return [round($mid * 0.85), round($mid * 1.15)];
        }

        return [null, null];
    }

    private static function detectPurpose(string $text): string
    {
        if (preg_match('/(বিনিয়োগ|বিনিয়োগ|ইনভেস্ট|invest)/u', $text)) {
            return 'investment';
        }
        if (preg_match('/(কমার্শিয়াল|ব্যবসা|অফিস|ভাড়া|ভাড়া|commercial|business|rent)/u', $text)) {
            return 'commercial';
        }
        return 'own_house';
    }

    private static function detectTimeline(string $text): string
    {
        if (preg_match('/(জরুরি|এখনই|দ্রুত|urgent|immediately|asap)/u', $text)) {
            return 'immediately';
        }
        if (preg_match('/(১ মাস|1 month|এক মাস)/u', $text)) {
            return 'within_1_month';
        }
        return 'within_3_months';
    }

    private static function detectCriteriaDetails(string $text): array
    {
        $details = [];

        if (preg_match('/(কর্নার|corner)/u', $text)) {
            $details['corner_plot'] = 'corner';
        }
        if (preg_match('/(\d)\s*(?:বেড|bed)/u', $text, $m)) {
            $details['bed_count'] = $m[1];
        }
        if (preg_match('/(\d)\s*(?:বাথ|bath)/u', $text, $m)) {
            $details['bath_count'] = $m[1];
        }
        if (preg_match('/(পার্কিং|গ্যারেজ|parking|garage)/u', $text)) {
            $details['parking_needed'] = 'yes';
        }
        if (preg_match('/(রেডি|ready)/u', $text)) {
            $details['handover_status'] = 'ready';
        }

        return $details;
    }
}
