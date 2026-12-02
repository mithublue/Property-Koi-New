{{--
    International inquiry / video-tour form.
    - Phone with country code (NRBs live in the Gulf, Europe, Malaysia ...)
    - Buyer's time zone is detected; the chosen time is shown in Dhaka and market time too.
    Expects: $property, $market
--}}
@php
    $isEnglish = app()->getLocale() === 'en';
    $dialCodes = [
        ['BD', 'Bangladesh', '+880'], ['SA', 'Saudi Arabia', '+966'], ['AE', 'UAE', '+971'], ['QA', 'Qatar', '+974'],
        ['KW', 'Kuwait', '+965'], ['OM', 'Oman', '+968'], ['BH', 'Bahrain', '+973'], ['MY', 'Malaysia', '+60'],
        ['SG', 'Singapore', '+65'], ['TR', 'Turkey', '+90'], ['GB', 'United Kingdom', '+44'], ['IT', 'Italy', '+39'],
        ['US', 'USA', '+1'], ['CA', 'Canada', '+1'], ['AU', 'Australia', '+61'],
    ];
    $purposes = [
        'citizenship' => $isEnglish ? 'Citizenship / passport' : 'নাগরিকত্ব / পাসপোর্ট',
        'residence' => $isEnglish ? 'Residence permit' : 'রেসিডেন্স পারমিট',
        'rental_income' => $isEnglish ? 'Rental income' : 'ভাড়া আয়',
        'study' => $isEnglish ? "Children's study" : 'সন্তানের পড়াশোনা',
        'own_use' => $isEnglish ? 'Live / holiday home' : 'নিজে থাকা / ছুটির বাড়ি',
    ];
    $channels = ['whatsapp' => 'WhatsApp', 'imo' => 'IMO', 'zoom' => 'Zoom', 'google_meet' => 'Google Meet', 'phone' => $isEnglish ? 'Phone call' : 'ফোন কল'];
@endphp

<form x-data="intlInquiryForm({
          action: @js(route('intl.inquiry', [$market['slug'], $property->slug])),
          marketTz: @js($market['timezone']),
          marketName: @js($market['name'][$isEnglish ? 'en' : 'bn']),
          isEn: @js($isEnglish),
      })"
      @submit.prevent="submit" class="space-y-3" novalidate>

    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="{{ $isEnglish ? 'Request type' : 'অনুরোধের ধরন' }}">
        <button type="button" @click="form.enquiry_type = 'visit_request'"
                :class="form.enquiry_type === 'visit_request' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-700 border-slate-300'"
                class="min-h-11 px-3 py-2 rounded-xl border text-sm font-bold transition">🎥 {{ $isEnglish ? 'Video tour' : 'ভিডিও ট্যুর' }}</button>
        <button type="button" @click="form.enquiry_type = 'more_info'"
                :class="form.enquiry_type === 'more_info' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-700 border-slate-300'"
                class="min-h-11 px-3 py-2 rounded-xl border text-sm font-bold transition">💬 {{ $isEnglish ? 'Ask a question' : 'তথ্য জানতে চাই' }}</button>
    </div>

    <div>
        <label for="intl-name" class="block text-xs font-semibold text-slate-700 mb-1">{{ $isEnglish ? 'Your name' : 'আপনার নাম' }} *</label>
        <input id="intl-name" type="text" x-model="form.buyer_name" required autocomplete="name"
               class="w-full min-h-11 px-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none">
    </div>

    <div>
        <label for="intl-phone" class="block text-xs font-semibold text-slate-700 mb-1">{{ $isEnglish ? 'WhatsApp / phone' : 'WhatsApp / ফোন নম্বর' }} *</label>
        <div class="flex gap-2">
            <select x-model="dial" @change="syncCountry" aria-label="{{ $isEnglish ? 'Country code' : 'দেশের কোড' }}"
                    class="min-h-11 w-32 shrink-0 px-2 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-rose-500 focus:outline-none">
                @foreach($dialCodes as [$iso, $name, $code])
                    <option value="{{ $iso }}|{{ $code }}|{{ $name }}">{{ $iso }} {{ $code }}</option>
                @endforeach
            </select>
            <input id="intl-phone" type="tel" inputmode="tel" x-model="localPhone" required autocomplete="tel-national"
                   placeholder="{{ $isEnglish ? 'Number' : 'নম্বর' }}"
                   class="flex-1 min-w-0 min-h-11 px-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none">
        </div>
        <p class="text-[11px] text-slate-500 mt-1">{{ $isEnglish ? 'Where do you live now?' : 'আপনি এখন কোন দেশে থাকেন?' }} <span class="font-semibold" x-text="form.buyer_country"></span></p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        <div>
            <label for="intl-purpose" class="block text-xs font-semibold text-slate-700 mb-1">{{ $isEnglish ? 'Main goal' : 'মূল উদ্দেশ্য' }}</label>
            <select id="intl-purpose" x-model="form.purpose" class="w-full min-h-11 px-2 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-rose-500 focus:outline-none">
                <option value="">{{ $isEnglish ? 'Choose…' : 'বেছে নিন…' }}</option>
                @foreach($purposes as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="intl-channel" class="block text-xs font-semibold text-slate-700 mb-1">{{ $isEnglish ? 'Contact me on' : 'যোগাযোগের মাধ্যম' }}</label>
            <select id="intl-channel" x-model="form.contact_channel" class="w-full min-h-11 px-2 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-rose-500 focus:outline-none">
                @foreach($channels as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div x-show="form.enquiry_type === 'visit_request'" x-transition>
        <label for="intl-time" class="block text-xs font-semibold text-slate-700 mb-1">
            {{ $isEnglish ? 'Preferred time (your local time)' : 'পছন্দের সময় (আপনার দেশের সময়)' }}
        </label>
        <input id="intl-time" type="datetime-local" x-model="form.preferred_call_local" :min="minDateTime"
               class="w-full min-h-11 px-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none">
        <p class="text-[11px] text-slate-600 mt-1" x-show="form.preferred_call_local" x-text="timeHint"></p>
        <p class="text-[11px] text-slate-400 mt-0.5" x-text="'{{ $isEnglish ? 'Your time zone' : 'আপনার টাইম জোন' }}: ' + form.buyer_timezone"></p>
    </div>

    <div>
        <label for="intl-message" class="block text-xs font-semibold text-slate-700 mb-1">{{ $isEnglish ? 'Message (optional)' : 'বার্তা (ঐচ্ছিক)' }}</label>
        <textarea id="intl-message" x-model="form.message" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
    </div>

    <p x-show="error" x-text="error" class="text-xs font-semibold text-red-600" role="alert"></p>
    <p x-show="success" x-text="success" class="text-sm font-semibold text-emerald-700 bg-emerald-50 rounded-xl p-3" role="status"></p>

    <button type="submit" :disabled="loading" x-show="!success"
            class="w-full min-h-12 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white font-bold text-sm transition shadow-sm">
        <span x-show="!loading" x-text="form.enquiry_type === 'visit_request' ? '{{ $isEnglish ? 'Book video tour' : 'ভিডিও ট্যুর বুক করুন' }}' : '{{ $isEnglish ? 'Send question' : 'প্রশ্ন পাঠান' }}'"></span>
        <span x-show="loading">{{ $isEnglish ? 'Sending…' : 'পাঠানো হচ্ছে…' }}</span>
    </button>
    <p class="text-[11px] text-slate-500 text-center">{{ $isEnglish ? 'Free. Bangla support. No obligation.' : 'ফ্রি · বাংলায় কথা বলুন · কোনো বাধ্যবাধকতা নেই' }}</p>
</form>

@once
    @push('scripts')
        <script>
            function intlInquiryForm(config) {
                const tz = (() => { try { return Intl.DateTimeFormat().resolvedOptions().timeZone || 'Asia/Dhaka'; } catch (e) { return 'Asia/Dhaka'; } })();
                const guessByTz = { 'Asia/Riyadh': 'SA', 'Asia/Dubai': 'AE', 'Asia/Qatar': 'QA', 'Asia/Kuwait': 'KW', 'Asia/Muscat': 'OM', 'Asia/Bahrain': 'BH', 'Asia/Kuala_Lumpur': 'MY', 'Asia/Singapore': 'SG', 'Europe/Istanbul': 'TR', 'Europe/London': 'GB', 'Europe/Rome': 'IT' };
                return {
                    loading: false, error: '', success: '',
                    dial: '', localPhone: '',
                    minDateTime: new Date(Date.now() + 3600000).toISOString().slice(0, 16),
                    form: { enquiry_type: 'visit_request', buyer_name: '', buyer_country: '', buyer_timezone: tz, purpose: '', contact_channel: 'whatsapp', preferred_call_local: '', message: '' },
                    init() {
                        const iso = guessByTz[tz] || 'BD';
                        const option = Array.from(this.$el.querySelectorAll('select option')).find(o => o.value.startsWith(iso + '|'));
                        this.dial = option ? option.value : 'BD|+880|Bangladesh';
                        this.syncCountry();
                    },
                    syncCountry() { this.form.buyer_country = (this.dial.split('|')[2] || ''); },
                    get timeHint() {
                        const d = new Date(this.form.preferred_call_local);
                        if (isNaN(d)) return '';
                        const fmt = (zone) => new Intl.DateTimeFormat(config.isEn ? 'en-GB' : 'bn-BD', { timeZone: zone, weekday: 'short', hour: '2-digit', minute: '2-digit' }).format(d);
                        return (config.isEn ? 'Dhaka: ' : 'ঢাকা: ') + fmt('Asia/Dhaka') + ' · ' + config.marketName + ': ' + fmt(config.marketTz);
                    },
                    async submit() {
                        this.error = '';
                        const code = this.dial.split('|')[1] || '';
                        const digits = this.localPhone.replace(/[^0-9]/g, '').replace(/^0+/, '');
                        if (!this.form.buyer_name.trim() || digits.length < 6) {
                            this.error = config.isEn ? 'Please enter your name and a valid phone number.' : 'নাম ও সঠিক ফোন নম্বর লিখুন।';
                            return;
                        }
                        this.loading = true;
                        try {
                            const res = await fetch(config.action, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify(Object.assign({}, this.form, { buyer_phone: code + digits })),
                            });
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) {
                                this.error = data.message || (config.isEn ? 'Something went wrong. Please try WhatsApp.' : 'সমস্যা হয়েছে। অনুগ্রহ করে WhatsApp-এ যোগাযোগ করুন।');
                            } else {
                                this.success = data.message;
                                if (window.trackClarityEvent) { window.trackClarityEvent('intl_inquiry', { type: this.form.enquiry_type }); }
                            }
                        } catch (e) {
                            this.error = config.isEn ? 'Network error. Please try again.' : 'নেটওয়ার্ক সমস্যা। আবার চেষ্টা করুন।';
                        } finally {
                            this.loading = false;
                        }
                    },
                };
            }
        </script>
    @endpush
@endonce
