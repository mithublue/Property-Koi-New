<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterOpen extends Model
{
    protected $table = 'newsletter_opens';

    public $timestamps = false;

    protected $fillable = [
        'recipient_id',
        'opened_at',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
    ];

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(NewsletterRecipient::class, 'recipient_id');
    }
}
