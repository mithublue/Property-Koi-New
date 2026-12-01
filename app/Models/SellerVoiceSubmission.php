<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerVoiceSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_code',
        'upload_token',
        'property_type',
        'seller_name',
        'whatsapp_number',
        'email',
        'voice_audio_path',
        'voice_duration_sec',
        'text_note',
        'media_files',
        'ai_summary',
        'ai_extracted_data',
        'status',
        'converted_property_id',
        'admin_notes',
        'locale',
        'ip_address',
        'finalized_at',
    ];

    protected $casts = [
        'media_files' => 'array',
        'ai_extracted_data' => 'array',
        'voice_duration_sec' => 'integer',
        'finalized_at' => 'datetime',
    ];

    public function convertedProperty(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'converted_property_id');
    }

    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->whereIn('status', ['new', 'reviewing'])
            ->whereNull('converted_property_id');
    }

    public function scopeProcessed(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', ['converted', 'archived'])
              ->orWhereNotNull('converted_property_id');
        });
    }

    public function getIsProcessedAttribute(): bool
    {
        return in_array($this->status, ['converted', 'archived'], true) || !is_null($this->converted_property_id);
    }

    /**
     * Convert Bengali digits (০-৯) to ASCII, strip prefixes, and validate BD or international WhatsApp numbers.
     */
    public static function normalizeWhatsappNumber(string $raw): ?string
    {
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $ascii = str_replace($bn, $en, trim($raw));

        $hasExplicitPlus = str_starts_with($ascii, '+');
        $digits = preg_replace('/\D+/', '', $ascii);

        if ($hasExplicitPlus && !str_starts_with($digits, '880')) {
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                return '+' . $digits;
            }
            return null;
        }

        $digits = preg_replace('/^(00)?880/', '', $digits);
        $digits = preg_replace('/^0+/', '', $digits);

        if (preg_match('/^1[3-9]\d{8}$/', $digits)) {
            return '+880' . $digits;
        }

        return null;
    }

    public static function generateUniqueReferenceCode(): string
    {
        do {
            $code = 'PK-V-' . random_int(10000, 99999);
        } while (static::where('reference_code', $code)->exists());

        return $code;
    }

    public function getPropertyTypeLabelAttribute(): string
    {
        $isEn = app()->getLocale() === 'en';
        return match ($this->property_type) {
            'land' => $isEn ? 'Land / Plot' : 'জমি / প্লট',
            'flat' => $isEn ? 'Flat / Apartment' : 'ফ্ল্যাট / অ্যাপার্টমেন্ট',
            'building' => $isEn ? 'House / Building' : 'বাড়ি / সম্পূর্ণ ভবন',
            'commercial' => $isEn ? 'Shop / Commercial' : 'দোকান / কমার্শিয়াল',
            'land_share' => $isEn ? 'Land Share' : 'ল্যান্ড শেয়ার',
            default => $isEn ? 'Other Property' : 'অন্যান্য প্রপার্টি',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'new' => 'নতুন ভয়েস/লিড',
            'reviewing' => 'পর্যালোচনা চলছে',
            'converted' => 'প্রপার্টিতে কনভার্ট হয়েছে',
            'archived' => 'আর্কাইভড',
            default => 'নতুন',
        };
    }

    public function getFormattedDurationAttribute(): string
    {
        $secs = max(0, (int) $this->voice_duration_sec);
        $mins = intdiv($secs, 60);
        $rem  = $secs % 60;
        return sprintf('%02d:%02d', $mins, $rem);
    }

    public function getWhatsappUrlAttribute(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number);
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '880' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '880') && strlen($digits) === 10) {
            $digits = '880' . $digits;
        }
        $msg = urlencode("আসসালামু আলাইকুম {$this->seller_name}, PropertyKoi-তে আপনার ভয়েস প্রপার্টি রিকোয়েস্ট ({$this->reference_code}) পেয়েছি। আপনার সাথে কথা বলতে চাই।");
        return "https://wa.me/{$digits}?text={$msg}";
    }
}
