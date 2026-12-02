<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Services\MoneyFormatter;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[ScopedBy([CountryScope::class])]
class Property extends Model
{
    protected $fillable = [
        'property_code',
        'type',
        'country',
        'currency',
        'title',
        'slug',
        'description',
        'area',
        'sub_area',
        'block',
        'sector',
        'road_number',
        'road_width_ft',
        'plot_number',
        'holding_number',
        'address_visibility',
        'facing',
        'status',
        'is_featured',
        'is_best_deal',
        'is_negotiable',
        'created_by_user_id',
        'latitude',
        'longitude',
        'google_map_pin_url',
        'other_features',
        'custom_fields',
        'hidden_note',
        'hidden_tags',
        'fb_caption',
        'fb_post_id',
        'views_count',
        'last_verified_at',
    ];

    protected $casts = [
        'address_visibility' => 'array',
        'other_features' => 'array',
        'custom_fields' => 'array',
        'hidden_tags' => 'array',
        'is_featured' => 'boolean',
        'is_best_deal' => 'boolean',
        'is_negotiable' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'views_count' => 'integer',
        'last_verified_at' => 'datetime',
    ];

    public function setCustomFieldsAttribute($value): void
    {
        if (is_array($value)) {
            $this->attributes['custom_fields'] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $this->attributes['custom_fields'] = $value;
        }
    }

    // Relationships
    public function land(): HasOne
    {
        return $this->hasOne(PropertyLandDetail::class);
    }

    public function flat(): HasOne
    {
        return $this->hasOne(PropertyFlatDetail::class);
    }

    public function share(): HasOne
    {
        return $this->hasOne(PropertyShareDetail::class);
    }

    public function commercial(): HasOne
    {
        return $this->hasOne(PropertyCommercialDetail::class);
    }

    public function building(): HasOne
    {
        return $this->hasOne(PropertyBuildingDetail::class);
    }

    public function landDetail(): HasOne
    {
        return $this->hasOne(PropertyLandDetail::class);
    }

    public function flatDetail(): HasOne
    {
        return $this->hasOne(PropertyFlatDetail::class);
    }

    public function shareDetail(): HasOne
    {
        return $this->hasOne(PropertyShareDetail::class);
    }

    public function commercialDetail(): HasOne
    {
        return $this->hasOne(PropertyCommercialDetail::class);
    }

    public function buildingDetail(): HasOne
    {
        return $this->hasOne(PropertyBuildingDetail::class);
    }

    /**
     * Turkey / Malaysia listing details (see PropertyInternationalDetail).
     */
    public function internationalDetail(): HasOne
    {
        return $this->hasOne(PropertyInternationalDetail::class);
    }

    public function directSources(): HasMany
    {
        return $this->hasMany(PropertyDirectSource::class);
    }

    public function verification(): HasOne
    {
        return $this->hasOne(PropertyVerification::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PropertyMedia::class)->orderBy('sort_order');
    }

    public function coverMedia(): HasOne
    {
        return $this->hasOne(PropertyMedia::class)->where('is_cover', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    // Accessors
    /**
     * True for Bangladesh listings. BD-only side effects (demand matching, Facebook auto-post,
     * Telegram publish alerts, Sheets sync, valuation) must check this first.
     */
    public function isBangladesh(): bool
    {
        return strtoupper((string) ($this->country ?: CountryScope::DEFAULT_COUNTRY)) === CountryScope::DEFAULT_COUNTRY;
    }

    /**
     * URL slug of this listing's market ("turkey"), or null for Bangladesh.
     */
    public function getMarketSlugAttribute(): ?string
    {
        return $this->isBangladesh() ? null : config('markets.countries.' . strtoupper((string) $this->country) . '.slug');
    }

    /**
     * Public URL of the listing: /property/{slug} for BD, /{market}/property/{slug} (+ /en prefix) for TR / MY.
     */
    public function publicUrl(?string $locale = null): string
    {
        if ($this->isBangladesh() || !$this->market_slug) {
            return route('property.show', $this->slug ?: $this->id);
        }

        return \App\Services\InternationalSeoService::localizedUrl(
            $this->market_slug . '/property/' . $this->slug,
            $locale ?? \App\Services\InternationalSeoService::DEFAULT_LOCALE
        );
    }

    public function getTypeLabelAttribute(): string
    {
        $isEn = app()->getLocale() === 'en';
        return match ($this->type) {
            'land' => $isEn ? 'Land' : 'জমি',
            'flat' => $isEn ? 'Flat' : 'ফ্ল্যাট',
            'land_share' => $isEn ? 'Land Share' : 'ল্যান্ড শেয়ার',
            'commercial' => $isEn ? 'Commercial' : 'দোকান/কমার্শিয়াল',
            'building' => $isEn ? 'House / Building' : 'বাড়ি / ভবন',
            default => $isEn ? 'Property' : 'প্রপার্টি',
        };
    }

    public function getCoverUrlAttribute(): string
    {
        $cover = $this->media->firstWhere('is_cover', true) ?? $this->media->first();
        if ($cover && !empty($cover->file_path)) {
            return Str::startsWith($cover->file_path, ['http://', 'https://'])
                ? $cover->file_path
                : asset($cover->file_path);
        }

        // If no photo/thumbnail uploaded, fallback to official default thumbnail
        return asset('assets/images/guide-default.png');
    }

    public function getRawPriceAttribute(): float
    {
        if (!$this->isBangladesh() && $this->internationalDetail) {
            return (float) $this->internationalDetail->price;
        }

        if ($this->type === 'land' && $this->land) {
            return (float) $this->land->price_total;
        } elseif ($this->type === 'flat' && $this->flat) {
            return (float) $this->flat->price_total;
        } elseif ($this->type === 'land_share' && $this->share) {
            return (float) $this->share->share_price;
        } elseif ($this->type === 'commercial' && $this->commercial) {
            return (float) $this->commercial->price_total;
        } elseif ($this->type === 'building' && $this->building) {
            return (float) $this->building->price_total;
        }
        return 0.0;
    }

    public function getFormattedPriceAttribute(): string
    {
        return MoneyFormatter::format($this->raw_price, $this->currency ?: 'BDT');
    }

    /**
     * "≈ ৳…" helper for foreign-currency listings; null for BD listings or when no FX rate is set.
     */
    public function getApproxBdtPriceAttribute(): ?string
    {
        return MoneyFormatter::approximateBdt($this->raw_price, $this->currency ?: 'BDT');
    }

    public function getAskingPriceAttribute(): ?float
    {
        return $this->raw_price > 0 ? $this->raw_price : null;
    }

    public function getSizeAttribute(): ?float
    {
        if (!$this->isBangladesh() && $this->internationalDetail) {
            return $this->internationalDetail->size_net_sqm ?: ($this->internationalDetail->size_sqft ?: null);
        }

        if ($this->type === 'land' && $this->landDetail) {
            return (float) $this->landDetail->katha_size;
        } elseif ($this->type === 'flat' && $this->flatDetail) {
            return (float) $this->flatDetail->flat_size_sqft;
        } elseif ($this->type === 'commercial' && $this->commercialDetail) {
            return (float) $this->commercialDetail->size_sqft;
        } elseif ($this->type === 'land_share' && $this->shareDetail) {
            return (float) $this->shareDetail->land_size_katha;
        } elseif ($this->type === 'building' && $this->buildingDetail) {
            return (float) $this->buildingDetail->land_size_katha;
        }
        return null;
    }

    public function getPricePerKathaAttribute(): ?float
    {
        if ($this->type === 'land' && $this->landDetail) {
            return (float) $this->landDetail->price_per_katha;
        }
        return null;
    }

    public static function toBnNumber(int|float|string|null $num, bool $force = false): string
    {
        if ($num === null) return '';
        if (!$force && app()->getLocale() === 'en') {
            return (string) $num;
        }
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        return str_replace($en, $bn, (string) $num);
    }

    public function isAddressVisible(string $field): bool
    {
        $vis = $this->address_visibility;
        if (is_array($vis) && isset($vis[$field])) {
            return (bool) $vis[$field];
        }
        return true;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'live' => 'Live (অনুমোদিত)',
            'pending', 'pending_verification' => 'Pending (পেন্ডিং)',
            'sold' => 'Sold (বিক্রিত)',
            'booked' => 'Booked (বুকড)',
            'draft' => 'Draft (ড্রাফট)',
            'archived' => 'Archived (আর্কাইভ)',
            'verified' => 'Verified (ভেরিফাইড)',
            'rejected' => 'Rejected (বাতিল)',
            default => ucfirst($this->status),
        };
    }

    public function getStatusColorClassAttribute(): string
    {
        return match ($this->status) {
            'live' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'pending', 'pending_verification' => 'bg-amber-100 text-amber-800 border-amber-300',
            'sold' => 'bg-slate-800 text-white border-slate-700',
            'booked' => 'bg-blue-100 text-blue-800 border-blue-300',
            'draft' => 'bg-gray-100 text-gray-700 border-gray-300',
            'archived' => 'bg-rose-100 text-rose-800 border-rose-300',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public static function getDistinctAreas(): array
    {
        $presets = [
            'Aftabnagar'      => 'আফতাবনগর (Aftabnagar)',
            'Bashundhara R/A' => 'বসুন্ধরা আ/এ (Bashundhara)',
            'Purbachal'       => 'পূর্বাচল (Purbachal)',
            'Uttara'          => 'উত্তরা (Uttara)',
            'Banasree'        => 'বনশ্রী (Banasree)',
            'Badda'           => 'বাড্ডা (Badda)',
            'Gulshan'         => 'গুলশান (Gulshan)',
            'Dhanmondi'       => 'ধানমন্ডি (Dhanmondi)',
            'Mirpur'          => 'মিরপুর (Mirpur)',
            'Mohammadpur'     => 'মোহাম্মদপুর (Mohammadpur)',
            'Uttarkhan'       => 'উত্তরখান (Uttarkhan)',
            'Dakshinkhan'     => 'দক্ষিণখান (Dakshinkhan)',
            'Dasherkandi'     => 'দাশেরকান্দি (Dasherkandi)',
        ];

        try {
            $dbAreas = self::whereNotNull('area')
                ->where('area', '!=', '')
                ->distinct()
                ->pluck('area');

            foreach ($dbAreas as $a) {
                $a = trim($a);
                if (!empty($a) && !isset($presets[$a])) {
                    $presets[$a] = $a;
                }
            }
        } catch (\Throwable $e) {
            // fallback
        }

        return $presets;
    }

    public static function getDistinctCustomKeys(): array
    {
        $presets = [
            'মৌজা (Mouza)',
            'RS দাগ নম্বর',
            'CS দাগ নম্বর',
            'SA দাগ নম্বর',
            'BS দাগ নম্বর',
            'খতিয়ান নম্বর',
            'কাগজপত্রের অবস্থা',
            'হস্তান্তর সময়সীমা',
            'নিকটবর্তী ল্যান্ডমার্ক',
            'রাস্তার অবস্থান ও চওড়া',
            'বিদ্যুৎ সংযোগ',
            'ওয়াইড ড্রেনেজ ব্যবস্থা',
            'নিরাপদ আবাসিক পরিবেশ',
            'গ্যাস সংযোগ',
            'পানি সরবরাহ (WASA)',
            'বাউন্ডারি ওয়াল',
            'মাটি ভরাট স্ট্যাটাস',
            'ফেসবুক / মেসেঞ্জার লিংক',
        ];

        try {
            $records = self::whereNotNull('custom_fields')->pluck('custom_fields');
            foreach ($records as $fields) {
                if (is_string($fields)) {
                    $fields = json_decode($fields, true);
                }
                if (is_array($fields)) {
                    foreach ($fields as $item) {
                        $key = '';
                        if (is_array($item) && !empty($item['key'])) {
                            $key = trim($item['key']);
                        } elseif (is_string($item)) {
                            $key = trim($item);
                        }
                        if (!empty($key) && !in_array($key, $presets, true)) {
                            $presets[] = $key;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // fallback
        }

        return array_values(array_unique($presets));
    }
}
