<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class NewsletterContact extends Model
{
    protected $table = 'newsletter_contacts';

    protected $fillable = [
        'email',
        'name',
        'lastname',
        'middlename',
        'phone',
        'date_of_birth',
        'company_name',
        'industry',
        'department',
        'job_title',
        'state',
        'postal_code',
        'lead_source',
        'salary',
        'country',
        'city',
        'tags',
        'email_check',
        'unsubscribe_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $contact): void {
            if (empty($contact->unsubscribe_token)) {
                $contact->unsubscribe_token = Str::random(48);
            }
        });
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterList::class, 'newsletter_contact_list', 'contact_id', 'list_id')
            ->withPivot(['status', 'source', 'form_id', 'confirm_token', 'confirm_sent_at', 'confirmed_at', 'consent_ip'])
            ->withTimestamps();
    }
}
