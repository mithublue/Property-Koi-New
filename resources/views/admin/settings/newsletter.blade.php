@php
    $nl = $newsletterSettings ?? [];
    $nlLists = $newsletterLists ?? collect();
@endphp

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- TAB 11: NEWSLETTER SETTINGS (Separate Form Outside #adm-settings-form) -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div x-show="activeTab === 'newsletter'" x-cloak class="space-y-6"
     x-data="{
        smtpMode: '{{ old('smtp_mode', $nl['smtp_mode'] ?? 'inherit') }}',
        testEmail: '{{ $nl['from_email'] ?? '' }}',
        testSending: false,
        testResult: null,
        sendTest() {
            if (!this.testEmail) return;
            this.testSending = true;
            this.testResult = null;
            fetch('{{ route('admin.newsletter.settings.test-email') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.admSettingsConfig.csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ test_email: this.testEmail })
            })
            .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
            .then(({ ok, data }) => {
                this.testResult = { ok: ok && data.success, text: data.message || 'সম্পন্ন হয়েছে।' };
            })
            .catch(() => {
                this.testResult = { ok: false, text: 'সার্ভারের সাথে সংযোগ ব্যর্থ হয়েছে।' };
            })
            .finally(() => { this.testSending = false; });
        }
     }">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900 flex items-center gap-2 m-0">
                <span>📨</span>
                <span>নিউজলেটার ও ইমেইল কনফিগারেশন</span>
            </h2>
            <p class="text-xs text-slate-500 mt-1 m-0">নিউজলেটারের জন্য আলাদা SMTP, প্রেরকের তথ্য, ব্লগ অটো-সেন্ড, ও ডেলিভারি লিমিট সেট করুন।</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold space-y-1">
            @foreach ($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="post" action="{{ route('admin.newsletter.settings.update') }}" class="space-y-6">
        @csrf

        <!-- 1. SMTP Server Configuration -->
        <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-800 m-0">১. SMTP সার্ভার কনফিগারেশন</h3>
                    <p class="text-xs text-slate-500 mt-0.5 m-0">ডিফল্টভাবে প্রজেক্টের বর্তমান ইমেইল SMTP ব্যবহার হবে; চাইলে আলাদা SMTP দিতে পারবেন।</p>
                </div>
                <div class="flex items-center gap-2 bg-white p-1 rounded-xl border border-slate-200">
                    <label class="cursor-pointer">
                        <input type="radio" name="smtp_mode" value="inherit" x-model="smtpMode" class="sr-only">
                        <span class="px-3 py-1.5 rounded-lg text-xs font-bold block transition"
                              :class="smtpMode === 'inherit' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100'">
                            বর্তমান SMTP ব্যবহার করো
                        </span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="smtp_mode" value="custom" x-model="smtpMode" class="sr-only">
                        <span class="px-3 py-1.5 rounded-lg text-xs font-bold block transition"
                              :class="smtpMode === 'custom' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100'">
                            আলাদা SMTP ব্যবহার করো
                        </span>
                    </label>
                </div>
            </div>

            <!-- Inherited Preview -->
            <div x-show="smtpMode === 'inherit'" class="p-4 bg-white rounded-xl border border-emerald-200 text-xs space-y-2">
                <div class="font-bold text-emerald-700 flex items-center gap-1.5">
                    <span>✓</span>
                    <span>প্রজেক্টের মূল SMTP কনফিগারেশন স্বয়ংক্রিয়ভাবে ব্যবহৃত হচ্ছে:</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-slate-600 pt-1">
                    <div><span class="text-slate-400 block text-[11px]">SMTP Host</span><strong>{{ $nl['inherited_smtp']['host'] ?: 'সেট করা নেই' }}</strong></div>
                    <div><span class="text-slate-400 block text-[11px]">Port & Encryption</span><strong>{{ $nl['inherited_smtp']['port'] ?? 587 }} ({{ strtoupper($nl['inherited_smtp']['encryption'] ?? 'tls') }})</strong></div>
                    <div><span class="text-slate-400 block text-[11px]">Username</span><strong>{{ $nl['inherited_smtp']['username'] ?: 'সেট করা নেই' }}</strong></div>
                    <div><span class="text-slate-400 block text-[11px]">Password</span><strong>{{ !empty($nl['inherited_smtp']['has_password']) ? '•••••••• (সংরক্ষিত)' : 'সেট করা নেই' }}</strong></div>
                </div>
            </div>

            <!-- Custom SMTP Fields -->
            <div x-show="smtpMode === 'custom'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SMTP Host</label>
                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $nl['smtp_host'] ?? '') }}"
                           placeholder="smtp.gmail.com"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Port</label>
                        <input type="number" name="smtp_port" value="{{ old('smtp_port', $nl['smtp_port'] ?? 587) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Encryption</label>
                        <select name="smtp_encryption" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                            @php $enc = old('smtp_encryption', $nl['smtp_encryption'] ?? 'tls'); @endphp
                            <option value="tls" {{ $enc === 'tls' ? 'selected' : '' }}>TLS (587)</option>
                            <option value="ssl" {{ $enc === 'ssl' ? 'selected' : '' }}>SSL (465)</option>
                            <option value="none" {{ $enc === 'none' ? 'selected' : '' }}>None</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SMTP Username</label>
                    <input type="text" name="smtp_username" value="{{ old('smtp_username', $nl['smtp_username'] ?? '') }}"
                           autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        SMTP Password / App Password
                        @if (!empty($nl['has_custom_password']))
                            <span class="text-emerald-600 font-normal">(আগে থেকেই সংরক্ষিত — বদলাতে না চাইলে খালি রাখুন)</span>
                        @endif
                    </label>
                    <input type="password" name="smtp_password" value="" autocomplete="new-password"
                           placeholder="নতুন পাসওয়ার্ড লিখুন অথবা খালি রাখুন"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
            </div>
        </div>

        <!-- 2. Sender Identity & Test Email -->
        <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 space-y-4">
            <h3 class="text-sm font-extrabold text-slate-800 m-0">২. প্রেরকের তথ্য (Sender Details) ও টেস্ট ইমেইল</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">From Email Address *</label>
                    <input type="email" name="from_email" required value="{{ old('from_email', $nl['from_email'] ?? '') }}"
                           placeholder="newsletter@propertykoi.com"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">From Name *</label>
                    <input type="text" name="from_name" required value="{{ old('from_name', $nl['from_name'] ?? '') }}"
                           placeholder="PropertyKoi নিউজলেটার"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reply-To Email *</label>
                    <input type="email" name="reply_to" required value="{{ old('reply_to', $nl['reply_to'] ?? '') }}"
                           placeholder="support@propertykoi.com"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <input type="email" x-model="testEmail" placeholder="টেস্ট ইমেইল পাঠানোর ঠিকানা লিখুন"
                       class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                <button type="button" @click="sendTest()" :disabled="testSending"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold cursor-pointer disabled:opacity-50">
                    <span x-text="testSending ? 'পাঠানো হচ্ছে...' : '✉️ টেস্ট ইমেইল পাঠান'"></span>
                </button>
            </div>
            <div x-show="testResult" x-cloak class="p-3 rounded-xl text-xs font-bold"
                 :class="testResult && testResult.ok ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                 x-text="testResult ? testResult.text : ''"></div>
        </div>

        <!-- 3. Blog Auto-Newsletter & Delivery Rate Limits -->
        <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 space-y-4">
            <h3 class="text-sm font-extrabold text-slate-800 m-0">৩. ব্লগ পাবলিশ অটো-নিউজলেটার ও গতি</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-start gap-3 p-3 bg-white rounded-xl border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="blog_enabled" value="1" {{ old('blog_enabled', !empty($nl['blog_enabled'])) ? 'checked' : '' }} class="mt-0.5 rounded">
                    <div>
                        <span class="text-xs font-bold text-slate-800 block">নতুন গাইড/ব্লগ পাবলিশ হলেই অটো নিউজলেটার পাঠাও</span>
                        <span class="text-[11px] text-slate-500">চালু করলে নতুন ব্লগ পাবলিশ হওয়ার সাথে সাথে বাছাই করা লিস্টে ইমেইল যাবে।</span>
                    </div>
                </label>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ব্লগ ইমেইলের ধরন</label>
                    <select name="blog_content" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                        @php $bc = old('blog_content', $nl['blog_content'] ?? 'full'); @endphp
                        <option value="full" {{ $bc === 'full' ? 'selected' : '' }}>সম্পূর্ণ গাইড কন্টেন্ট (Full HTML)</option>
                        <option value="excerpt" {{ $bc === 'excerpt' ? 'selected' : '' }}>সারাংশ + "পুরো গাইড পড়ুন" বাটন</option>
                    </select>
                </div>
            </div>

            @if ($nlLists->isNotEmpty())
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ব্লগ অটো-নিউজলেটারের টার্গেট লিস্ট</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($nlLists as $list)
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs cursor-pointer">
                                <input type="checkbox" name="blog_lists[]" value="{{ $list->id }}"
                                       {{ in_array($list->id, old('blog_lists', $nl['blog_lists'] ?? []), true) ? 'checked' : '' }}>
                                <span>{{ $list->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">প্রতি মিনিটে সর্বোচ্চ ইমেইল</label>
                    <input type="number" name="per_minute" min="1" max="500" value="{{ old('per_minute', $nl['per_minute'] ?? 20) }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">প্রতিদিন সর্বোচ্চ ইমেইল</label>
                    <input type="number" name="per_day" min="1" max="100000" value="{{ old('per_day', $nl['per_day'] ?? 400) }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
            </div>
        </div>

        <!-- 4. Appearance, Messages, reCAPTCHA & Slack -->
        <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 space-y-4">
            <h3 class="text-sm font-extrabold text-slate-800 m-0">৪. অ্যাপিয়ারেন্স, মেসেজ, reCAPTCHA ও Slack</h3>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email Confirmation রিডাইরেক্ট পেজ URL (ঐচ্ছিক)</label>
                <input type="text" name="confirmation_page" value="{{ old('confirmation_page', $nl['confirmation_page'] ?? '') }}"
                       placeholder="খালি রাখলে নিজস্ব ধন্যবাদ পেজ দেখাবে"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">সাবস্ক্রাইব সফল মেসেজ</label>
                    <input type="text" name="msg_subscribed" value="{{ old('msg_subscribed', $nl['msg_subscribed'] ?? '') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ভেরিফিকেশন ইমেইল চেক মেসেজ</label>
                    <input type="text" name="msg_check_email" value="{{ old('msg_check_email', $nl['msg_check_email'] ?? '') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইতিমধ্যে সাবস্ক্রাইবড মেসেজ</label>
                    <input type="text" name="msg_already_subscribed" value="{{ old('msg_already_subscribed', $nl['msg_already_subscribed'] ?? '') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">কনফার্মেশন সম্পন্ন মেসেজ</label>
                    <input type="text" name="msg_confirmed" value="{{ old('msg_confirmed', $nl['msg_confirmed'] ?? '') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-200">
                <div class="space-y-2 p-3 bg-white rounded-xl border border-slate-200">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="recaptcha_enabled" value="1" {{ old('recaptcha_enabled', !empty($nl['recaptcha_enabled'])) ? 'checked' : '' }}>
                        <span>Google reCAPTCHA v3 চালু করুন</span>
                    </label>
                    <input type="text" name="recaptcha_site_key" value="{{ old('recaptcha_site_key', $nl['recaptcha_site_key'] ?? '') }}"
                           placeholder="Site Key" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="password" name="recaptcha_secret" value="" autocomplete="new-password"
                           placeholder="{{ !empty($nl['has_recaptcha_secret']) ? 'Secret সংরক্ষিত — বদলাতে চাইলে লিখুন' : 'Secret Key' }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="number" step="0.1" min="0" max="1" name="recaptcha_min_score"
                           value="{{ old('recaptcha_min_score', $nl['recaptcha_min_score'] ?? '0.5') }}"
                           placeholder="Min Score (0.5)" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                </div>

                <div class="space-y-2 p-3 bg-white rounded-xl border border-slate-200">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="slack_enabled" value="1" {{ old('slack_enabled', !empty($nl['slack_enabled'])) ? 'checked' : '' }}>
                        <span>Slack নোটিফিকেশন চালু করুন</span>
                    </label>
                    <input type="url" name="slack_webhook_url" value="{{ old('slack_webhook_url', $nl['slack_webhook_url'] ?? '') }}"
                           placeholder="https://hooks.slack.com/services/..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="slack_notify_subscribe" value="1" {{ old('slack_notify_subscribe', !empty($nl['slack_notify_subscribe'])) ? 'checked' : '' }}>
                        <span>নতুন সাবস্ক্রাইবার হলে জানাও</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="slack_notify_campaign" value="1" {{ old('slack_notify_campaign', !empty($nl['slack_notify_campaign'])) ? 'checked' : '' }}>
                        <span>ক্যাম্পেইন শেষ হলে জানাও</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow-lg cursor-pointer transition">
                💾 নিউজলেটার সেটিংস সেভ করুন
            </button>
        </div>
    </form>
</div>
