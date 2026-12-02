<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Legal / market number for one country, with its official source and verified date.
 *
 * @property string $country
 * @property string $key
 * @property string $value
 * @property string $value_type
 * @property \Illuminate\Support\Carbon|null $verified_at
 */
class MarketFact extends Model
{
    /** Facts older than this many days are flagged for re-checking. */
    public const STALE_AFTER_DAYS = 90;

    protected $fillable = [
        'country',
        'key',
        'label_bn',
        'label_en',
        'value',
        'value_type',
        'currency',
        'source_name',
        'source_url',
        'verified_at',
        'notes',
        'watch_keywords',
        'source_hash',
        'source_checked_at',
        'needs_review',
    ];

    protected $casts = [
        'verified_at' => 'date',
        'source_checked_at' => 'datetime',
        'needs_review' => 'boolean',
    ];

    public static function valueFor(string $country, string $key, mixed $default = null): mixed
    {
        $fact = static::where('country', strtoupper($country))->where('key', $key)->first();

        return $fact ? $fact->value : $default;
    }

    public function isStale(): bool
    {
        return $this->needs_review
            || $this->verified_at === null
            || $this->verified_at->lt(now()->subDays(static::STALE_AFTER_DAYS));
    }
}
