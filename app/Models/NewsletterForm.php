<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NewsletterForm extends Model
{
    protected $table = 'newsletter_forms';

    protected $fillable = [
        'name',
        'public_key',
        'type',
        'status',
        'list_id',
        'fields',
        'double_opt_in',
        'button_text',
        'success_message',
    ];

    protected $casts = [
        'fields' => 'array',
        'double_opt_in' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $form): void {
            if (empty($form->public_key)) {
                $form->public_key = Str::lower(Str::random(10));
            }
        });
    }

    public function list(): BelongsTo
    {
        return $this->belongsTo(NewsletterList::class, 'list_id');
    }
}
