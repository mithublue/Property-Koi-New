<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSuppression extends Model
{
    protected $table = 'newsletter_suppressions';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'reason',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }
}
