<?php

namespace App\View\Components;

use App\Models\NewsletterForm as NewsletterFormModel;
use App\Services\Newsletter\NewsletterSettings;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NewsletterForm extends Component
{
    public ?NewsletterFormModel $form;

    public bool $recaptchaEnabled = false;

    public string $recaptchaSiteKey = '';

    public function __construct(public string $key)
    {
        $this->form = NewsletterFormModel::where('public_key', $key)
            ->where('status', 'published')
            ->first();

        $nl = app(NewsletterSettings::class);
        $this->recaptchaEnabled = $nl->get('adm_newsletter_recaptcha_enabled') === 'yes';
        $this->recaptchaSiteKey = (string) $nl->get('adm_newsletter_recaptcha_site_key', '');
    }

    public function render(): View|string
    {
        if (! $this->form) {
            return '';
        }

        return view('components.newsletter-form');
    }

    /**
     * Replace [newsletter_form key="..."] shortcodes inside rendered guide HTML.
     */
    public static function renderShortcodes(string $html): string
    {
        return preg_replace_callback('/\[newsletter_form\s+key=["\']([a-zA-Z0-9_-]+)["\']\s*\]/', function (array $m): string {
            $component = new self($m[1]);
            $rendered = $component->render();
            if ($rendered === '') {
                return '';
            }

            return $rendered->with([
                'form' => $component->form,
                'recaptchaEnabled' => $component->recaptchaEnabled,
                'recaptchaSiteKey' => $component->recaptchaSiteKey,
            ])->render();
        }, $html) ?? $html;
    }

    /**
     * Strip [newsletter_form ...] shortcodes for PDF exports, SEO descriptions, and emails.
     */
    public static function stripShortcodes(string $html): string
    {
        return trim(preg_replace('/\[newsletter_form\s+key=["\'][a-zA-Z0-9_-]+["\']\s*\]/', '', $html) ?? $html);
    }
}
