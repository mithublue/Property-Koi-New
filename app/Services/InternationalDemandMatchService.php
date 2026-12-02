<?php

namespace App\Services;

use App\Models\BuyerDemand;
use App\Models\Property;

/**
 * Matches Turkey / Malaysia buyer demands (Chahida) with listings of the same country.
 *
 * criteria_details keys used: room_formats[], citizenship_required, installment_required, completion[].
 * Hard filters: country, live, citizenship / installment when required.
 * Same result shape as BuyerDemandMatchService: [['property' => Property, 'score' => float, 'reasons' => string[]]].
 */
class InternationalDemandMatchService
{
    public const MIN_SCORE = 50.0;

    public const MAX_RESULTS = 5;

    /**
     * @return array<int, array{property: Property, score: float, reasons: array<int, string>}>
     */
    public static function findMatches(BuyerDemand $demand): array
    {
        $country = strtoupper((string) $demand->country);
        if ($country === '' || $country === 'BD') {
            return [];
        }

        $criteria = is_array($demand->criteria_details) ? $demand->criteria_details : [];
        $cities = array_values(array_filter((array) ($demand->preferred_areas ?? [])));
        $roomFormats = array_values(array_filter((array) ($criteria['room_formats'] ?? [])));
        $completion = array_values(array_filter((array) ($criteria['completion'] ?? [])));
        $bedrooms = array_map('intval', array_values(array_filter((array) ($criteria['bedrooms'] ?? []))));

        $properties = Property::inCountry($country)
            ->with(['internationalDetail', 'media'])
            ->where('status', 'live')
            ->whereHas('internationalDetail', function ($query) use ($criteria) {
                if (!empty($criteria['citizenship_required'])) {
                    $query->where('citizenship_eligible', true);
                }
                if (!empty($criteria['installment_required'])) {
                    $query->where('has_installment', true);
                }
            })
            ->get();

        $matches = [];

        foreach ($properties as $property) {
            $detail = $property->internationalDetail;
            $score = 100.0;
            $reasons = [];

            if ($cities) {
                if (in_array($detail->city, $cities, true)) {
                    $reasons[] = 'পছন্দের শহর (' . $detail->city . ')';
                } else {
                    $score -= 35.0;
                    $reasons[] = 'শহর ভিন্ন (' . $detail->city . ')';
                }
            }

            $price = static::priceInDemandCurrency($property, $demand);
            $max = (float) ($demand->max_budget ?? 0);
            $min = (float) ($demand->min_budget ?? 0);
            if ($price !== null && $max > 0) {
                if ($price <= $max && ($min <= 0 || $price >= $min)) {
                    $reasons[] = 'বাজেটের মধ্যে';
                } elseif ($price > $max && $price <= $max * 1.1) {
                    $score -= 20.0;
                    $reasons[] = 'বাজেটের চেয়ে সামান্য বেশি';
                } elseif ($price > $max) {
                    $score -= 60.0;
                } else {
                    $score -= 10.0;
                    $reasons[] = 'বাজেটের চেয়ে কম দামে';
                }
            }

            if ($roomFormats && $detail->room_format) {
                if (in_array($detail->room_format, $roomFormats, true)) {
                    $reasons[] = 'পছন্দের রুম (' . $detail->room_format . ')';
                } else {
                    $score -= 20.0;
                }
            }

            if ($bedrooms && $detail->bedrooms) {
                $bedMatch = in_array(min((int) $detail->bedrooms, 4), $bedrooms, true);
                if ($bedMatch) {
                    $reasons[] = 'পছন্দের বেডরুম (' . $detail->bedrooms . ')';
                } else {
                    $score -= 20.0;
                }
            }

            if ($completion && !in_array($detail->completion_status, $completion, true)) {
                $score -= 15.0;
            }

            if (!empty($criteria['citizenship_required'])) {
                $reasons[] = 'নাগরিকত্ব যোগ্য';
            }
            if (!empty($criteria['installment_required'])) {
                $reasons[] = 'কিস্তি সুবিধা আছে';
            }

            if ($score >= static::MIN_SCORE) {
                $matches[] = [
                    'property' => $property,
                    'score' => round(min(100.0, $score), 1),
                    'reasons' => $reasons,
                ];
            }
        }

        usort($matches, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($matches, 0, static::MAX_RESULTS);
    }

    /**
     * Listing price expressed in the demand's budget currency. Null when currencies differ and no FX rate is set.
     */
    protected static function priceInDemandCurrency(Property $property, BuyerDemand $demand): ?float
    {
        $price = $property->raw_price;
        $from = strtoupper($property->currency ?: 'USD');
        $to = strtoupper($demand->budget_currency ?: $from);

        if ($price <= 0) {
            return null;
        }

        return $from === $to ? $price : MoneyFormatter::convert($price, $from, $to);
    }
}
