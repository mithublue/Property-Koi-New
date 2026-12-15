<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterContactList extends Model
{
    protected $table = 'newsletter_contact_list';

    protected $fillable = [
        'contact_id',
        'list_id',
        'status',
        'source',
        'form_id',
        'confirm_token',
        'confirm_sent_at',
        'confirmed_at',
        'consent_ip',
    ];

    protected $casts = [
        'confirm_sent_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(NewsletterContact::class, 'contact_id');
    }

    public function list(): BelongsTo
    {
        return $this->belongsTo(NewsletterList::class, 'list_id');
    }
}
