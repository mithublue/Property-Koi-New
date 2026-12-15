<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class NewsletterRecipient extends Model
{
    protected $table = 'newsletter_recipients';

    protected $fillable = [
        'campaign_id',
        'contact_id',
        'email',
        'name',
        'status',
        'attempts',
        'next_attempt_at',
        'claimed_at',
        'sent_at',
        'error',
        'track_token',
        'open_count',
        'first_opened_at',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'next_attempt_at' => 'datetime',
        'claimed_at' => 'datetime',
        'sent_at' => 'datetime',
        'open_count' => 'integer',
        'first_opened_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $recipient): void {
            if (empty($recipient->track_token)) {
                $recipient->track_token = Str::random(48);
            }
        });
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(NewsletterCampaign::class, 'campaign_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(NewsletterContact::class, 'contact_id');
    }

    public function opens(): HasMany
    {
        return $this->hasMany(NewsletterOpen::class, 'recipient_id');
    }
}
