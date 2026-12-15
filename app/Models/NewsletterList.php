<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsletterList extends Model
{
    protected $table = 'newsletter_lists';

    protected $fillable = [
        'name',
        'subscription_message',
    ];

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterContact::class, 'newsletter_contact_list', 'list_id', 'contact_id')
            ->withPivot(['status', 'source', 'form_id', 'confirm_token', 'confirm_sent_at', 'confirmed_at', 'consent_ip'])
            ->withTimestamps();
    }

    public function forms(): HasMany
    {
        return $this->hasMany(NewsletterForm::class, 'list_id');
    }

    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterCampaign::class, 'newsletter_campaign_list', 'list_id', 'campaign_id');
    }

    /**
     * Active subscriber count excluding suppressed emails.
     */
    public function activeAudienceCount(): int
    {
        return $this->contacts()
            ->wherePivot('status', 'active')
            ->whereNotIn('newsletter_contacts.email', NewsletterSuppression::query()->select('email'))
            ->count();
    }
}
