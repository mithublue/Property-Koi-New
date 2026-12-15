@if ($form)
<div class="adm-newsletter-form-wrap my-6 p-5 sm:p-6 bg-slate-50 border border-slate-200 rounded-2xl"
     x-data="{
        submitting: false,
        msg: '',
        ok: false,
        values: {},
        hp: '',
        async submitForm() {
            this.submitting = true;
            this.msg = '';
            try {
                let recaptchaToken = '';
                @if ($recaptchaEnabled && !empty($recaptchaSiteKey))
                if (window.grecaptcha) {
                    recaptchaToken = await grecaptcha.execute('{{ $recaptchaSiteKey }}', { action: 'newsletter' });
                }
                @endif
                const payload = Object.assign({}, this.values, {
                    website_hp: this.hp,
                    'g-recaptcha-response': recaptchaToken
                });
                const res = await fetch('{{ url('/api/newsletter/forms/' . $form->public_key . '/submit') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.ok = true;
                    this.msg = data.message;
                    this.values = {};
                } else {
                    this.ok = false;
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    this.msg = firstErr || data.message || 'সাবমিট করা যায়নি।';
                }
            } catch (e) {
                this.ok = false;
                this.msg = 'নেটওয়ার্ক সমস্যা হয়েছে। আবার চেষ্টা করুন।';
            } finally {
                this.submitting = false;
            }
        }
     }">

    <form @submit.prevent="submitForm()"
          class="{{ $form->type === 'inline' ? 'flex flex-wrap items-end gap-3' : 'space-y-3' }}">
        <input type="text" x-model="hp" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">

        @foreach (($form->fields ?? []) as $field)
            <div class="{{ $form->type === 'inline' ? 'flex-1 min-w-[180px]' : '' }}">
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    {{ $field['label'] ?? $field['key'] }}
                    @if (!empty($field['required'])) <span class="text-rose-500">*</span> @endif
                </label>
                <input type="{{ $field['key'] === 'email' ? 'email' : ($field['key'] === 'date_of_birth' ? 'date' : 'text') }}"
                       x-model="values['{{ $field['key'] }}']"
                       @if (!empty($field['required'])) required @endif
                       placeholder="{{ $field['placeholder'] ?? '' }}"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:outline-none focus:border-emerald-500">
            </div>
        @endforeach

        <button type="submit" :disabled="submitting"
                class="{{ $form->type === 'inline' ? 'px-6 py-3' : 'w-full px-6 py-3.5 text-base shadow-lg shadow-emerald-600/20' }} bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm rounded-xl transition cursor-pointer disabled:opacity-50 shrink-0">
            <span x-text="submitting ? 'অপেক্ষা করুন...' : '{{ $form->button_text ?: 'সাবস্ক্রাইব করুন' }}'"></span>
        </button>
    </form>

    <div x-show="msg" x-cloak class="mt-3 p-3 rounded-xl text-xs font-bold"
         :class="ok ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
         x-text="msg"></div>
</div>
@endif
