<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyInternationalDetail extends Model
{
    public const LISTING_KINDS = ['apartment', 'villa', 'penthouse', 'commercial', 'project'];

    public const COMPLETION_STATUSES = ['ready', 'under_construction', 'off_plan'];

    public const TURKEY_ROOM_FORMATS = ['1+0', '1+1', '2+1', '3+1', '4+1', '5+1', '6+1'];

    public const PURPOSES = ['citizenship', 'residence', 'rental_income', 'study', 'own_use'];

    protected $fillable = [
        'property_id',
        'listing_kind',
        'city',
        'district',
        'city_side',
        'room_format',
        'bedrooms',
        'bathrooms',
        'size_net_sqm',
        'size_gross_sqm',
        'size_sqft',
        'floor_number',
        'total_floors',
        'price',
        'price_is_starting_from',
        'completion_status',
        'completion_date',
        'title_deed_status',
        'citizenship_eligible',
        'residence_permit_eligible',
        'tenure',
        'lease_years',
        'foreigner_eligible',
        'furnishing',
        'has_installment',
        'installment_note',
        'partner_name',
        'partner_type',
        'documents_seen',
        'video_tour_available',
        'amenities',
        'nearby',
    ];

    protected $casts = [
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'size_net_sqm' => 'float',
        'size_gross_sqm' => 'float',
        'size_sqft' => 'float',
        'price' => 'float',
        'price_is_starting_from' => 'boolean',
        'completion_date' => 'date',
        'citizenship_eligible' => 'boolean',
        'residence_permit_eligible' => 'boolean',
        'foreigner_eligible' => 'boolean',
        'has_installment' => 'boolean',
        'documents_seen' => 'boolean',
        'video_tour_available' => 'boolean',
        'amenities' => 'array',
        'nearby' => 'array',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withoutGlobalScopes();
    }

    /**
     * "2+1" explained for BD buyers: "২ বেডরুম + ১ লিভিং" / "2 bedrooms + 1 living room".
     */
    public function roomFormatExplained(bool $isEn): ?string
    {
        if (!$this->room_format || !preg_match('/^(\d)\+(\d)$/', $this->room_format, $matches)) {
            return null;
        }

        if ($isEn) {
            return $matches[1] . ' bedroom' . ($matches[1] === '1' ? '' : 's') . ' + ' . $matches[2] . ' living room';
        }

        return Property::toBnNumber($matches[1], true) . ' বেডরুম + ' . Property::toBnNumber($matches[2], true) . ' লিভিং';
    }

    public static function sqmToSqft(?float $sqm): ?float
    {
        return $sqm ? round($sqm * 10.7639) : null;
    }
}
