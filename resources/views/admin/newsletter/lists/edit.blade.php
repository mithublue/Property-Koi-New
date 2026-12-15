@extends('layouts.admin')

@section('title', 'নিউজলেটার — ' . $list->name)
@section('page_title', 'কন্টাক্ট লিস্ট: ' . $list->name)

@section('content')
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6"
     x-data="nlListManager({
        validateUrl: '{{ route('admin.newsletter.lists.validate', $list) }}',
        importUrl: '{{ route('admin.newsletter.lists.import', $list) }}',
        csrfToken: '{{ csrf_token() }}'
     })">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.newsletter.lists.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">
            &larr; সব লিস্টে ফিরুন
        </a>
        <div class="flex items-center gap-3 text-xs">
            <span class="px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full font-bold">Active Audience: {{ $audienceCount }}</span>
            <span class="px-3 py-1 bg-slate-100 text-slate-700 rounded-full font-bold">মোট: {{ $totalCount }}</span>
        </div>
    </div>

    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold">
            @foreach ($errors->all() as $e) <div>• {{ $e }}</div> @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- List Settings & Manual Add -->
        <div class="space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">লিস্টের তথ্য</h3>
                <form method="post" action="{{ route('admin.newsletter.lists.update', $list) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">লিস্টের নাম *</label>
                        <input type="text" name="name" required value="{{ old('name', $list->name) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Custom Subscription Message</label>
                        <textarea name="subscription_message" rows="3"
                                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">{{ old('subscription_message', $list->subscription_message) }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl cursor-pointer">
                        আপডেট করুন
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">একটি কন্টাক্ট যোগ করুন</h3>
                <form method="post" action="{{ route('admin.newsletter.contacts.store', $list) }}" class="space-y-3">
                    @csrf
                    <input type="email" name="email" required placeholder="ইমেইল *" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <input type="text" name="name" placeholder="নাম" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <input type="text" name="phone" placeholder="ফোন" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl cursor-pointer">
                        + যোগ করুন
                    </button>
                </form>
            </div>

            <!-- Validate Emails -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">ইমেইল ভ্যালিডেশন</h3>
                <p class="text-[11px] text-slate-500 m-0">ফরম্যাট, ডিসপোজেবল ডোমেইন ও MX/A DNS রেকর্ড যাচাই করবে। DNS সাড়া না দিলে `unknown` রাখবে।</p>
                <button type="button" @click="startValidation()" :disabled="validating"
                        class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl cursor-pointer disabled:opacity-50">
                    <span x-text="validating ? 'যাচাই হচ্ছে...' : 'Validate Emails'"></span>
                </button>
                <div x-show="valProgress > 0" x-cloak class="space-y-1.5 text-xs">
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-indigo-600 h-2 transition-all" :style="'width:' + valProgress + '%'"></div>
                    </div>
                    <div class="text-[11px] text-slate-600" x-text="valSummary"></div>
                </div>
                @if ($invalidCount > 0)
                    <form method="post" action="{{ route('admin.newsletter.lists.remove-invalid', $list) }}">
                        @csrf
                        <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl cursor-pointer">
                            অবৈধগুলো সরাও ({{ $invalidCount }})
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Subscribers & Bulk Import -->
        <div class="lg:col-span-2 space-y-6">
            <!-- SheetJS Bulk Import -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">Bulk Import (.csv, .xlsx, .xls)</h3>
                <input type="file" accept=".csv,.xlsx,.xls" @change="handleFile($event)"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-slate-100 file:font-bold">

                <div x-show="importHeaders.length > 0" x-cloak class="space-y-3 p-4 bg-slate-50 rounded-2xl border border-slate-200">
                    <div class="text-xs font-bold text-slate-700">কলাম মেলান (মোট <span x-text="rawRows.length"></span> সারি):</div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        @foreach (['email' => 'Email *', 'name' => 'Name', 'phone' => 'Phone', 'tags' => 'Tags'] as $field => $label)
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ $label }}</label>
                                <select x-model="colMap['{{ $field }}']" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                    <option value="">-- বাদ দিন --</option>
                                    <template x-for="h in importHeaders" :key="h">
                                        <option :value="h" x-text="h"></option>
                                    </template>
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="consentConfirmed">
                        <span>আমি নিশ্চিত করছি যে এরা ইমেইল পেতে সম্মতি দিয়েছে</span>
                    </label>

                    <button type="button" @click="runImport()" :disabled="importing || !consentConfirmed || !colMap.email"
                            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl cursor-pointer disabled:opacity-50">
                        <span x-text="importing ? 'ইমপোর্ট হচ্ছে...' : 'ইমপোর্ট শুরু করুন'"></span>
                    </button>

                    <div x-show="importReport" x-cloak class="p-3 bg-white rounded-xl border border-emerald-200 text-xs space-y-1">
                        <div class="font-bold text-emerald-700" x-text="importReport"></div>
                    </div>
                </div>
            </div>

            <!-- Subscribers Table -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h3 class="text-sm font-extrabold text-slate-900 m-0">সাবস্ক্রাইবার তালিকা</h3>
                    <form method="get" class="flex gap-2">
                        <input type="text" name="q" value="{{ $search }}" placeholder="ইমেইল বা নাম দিয়ে খুঁজুন..."
                               class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                        <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">খুঁজুন</button>
                    </form>
                </div>

                <form method="post" action="{{ route('admin.newsletter.contacts.bulk-destroy', $list) }}"
                      onsubmit="return confirm('নির্বাচিত সাবস্ক্রাইবারদের মুছতে চান?');">
                    @csrf
                    <div class="flex items-center gap-2 mb-3">
                        <select name="scope" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                            <option value="list">Delete from this contact list</option>
                            <option value="all">Delete from all contact lists</option>
                        </select>
                        <button type="submit" class="px-3 py-1.5 bg-rose-600 text-white rounded-xl text-xs font-bold cursor-pointer">Apply</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-500">
                                    <th class="py-2 px-2"><input type="checkbox" @change="toggleAll($event)"></th>
                                    <th class="py-2 px-2 font-bold">Email</th>
                                    <th class="py-2 px-2 font-bold">Name</th>
                                    <th class="py-2 px-2 font-bold">Status</th>
                                    <th class="py-2 px-2 font-bold">Check</th>
                                    <th class="py-2 px-2 font-bold text-right">Remove</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($contacts as $c)
                                    <tr>
                                        <td class="py-2.5 px-2">
                                            <input type="checkbox" name="contact_ids[]" value="{{ $c->id }}" class="nl-row-cb">
                                        </td>
                                        <td class="py-2.5 px-2 font-medium text-slate-800">
                                            {{ $c->email }}
                                            @if (isset($suppressedEmails[$c->email]))
                                                <span class="ml-1 px-1.5 py-0.5 bg-rose-100 text-rose-700 rounded text-[10px]">{{ $suppressedEmails[$c->email] }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-2 text-slate-600">{{ $c->name ?: '-' }}</td>
                                        <td class="py-2.5 px-2">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $c->pivot->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                {{ $c->pivot->status }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-2 text-[11px]">{{ $c->email_check }}</td>
                                        <td class="py-2.5 px-2 text-right">
                                            <button type="submit" form="remove-contact-{{ $c->id }}"
                                                    class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-bold cursor-pointer">
                                                Remove
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="py-8 text-center text-slate-400">কোনো সাবস্ক্রাইবার নেই।</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>

                @foreach ($contacts as $c)
                    <form id="remove-contact-{{ $c->id }}" method="post"
                          action="{{ route('admin.newsletter.contacts.remove', [$list, $c]) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach

                {{ $contacts->links() }}
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/vendor/sheetjs/xlsx.full.min.js') }}"></script>
<script>
function nlListManager(cfg) {
    return {
        validating: false,
        valProgress: 0,
        valSummary: '',
        importHeaders: [],
        rawRows: [],
        colMap: { email: '', name: '', phone: '', tags: '' },
        consentConfirmed: false,
        importing: false,
        importReport: '',
        toggleAll(e) {
            document.querySelectorAll('.nl-row-cb').forEach(cb => cb.checked = e.target.checked);
        },
        async startValidation() {
            this.validating = true;
            this.valProgress = 5;
            let offset = 0, totals = { valid: 0, invalid: 0, unknown: 0 };
            try {
                while (true) {
                    const res = await fetch(cfg.validateUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' },
                        body: JSON.stringify({ offset })
                    });
                    const data = await res.json();
                    totals.valid += data.counts.valid;
                    totals.invalid += data.counts.invalid;
                    totals.unknown += data.counts.unknown;
                    this.valProgress = data.total > 0 ? Math.min(100, Math.round((data.processed / data.total) * 100)) : 100;
                    this.valSummary = `Valid: ${totals.valid} | Invalid: ${totals.invalid} | Unknown: ${totals.unknown}`;
                    if (data.done) break;
                    offset = data.processed;
                }
            } finally {
                this.validating = false;
            }
        },
        async handleFile(e) {
            const file = e.target.files[0];
            if (!file) return;
            const buf = await file.arrayBuffer();
            const wb = XLSX.read(buf, { type: 'array', codepage: 65001, raw: true });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const json = XLSX.utils.sheet_to_json(ws, { defval: '', raw: false });
            this.rawRows = json;
            this.importHeaders = json.length ? Object.keys(json[0]) : [];
            for (const f of ['email', 'name', 'phone', 'tags']) {
                const match = this.importHeaders.find(h => h.toLowerCase().includes(f));
                if (match) this.colMap[f] = match;
            }
        },
        async runImport() {
            this.importing = true;
            const mapped = this.rawRows.map(r => ({
                email: this.colMap.email ? String(r[this.colMap.email] ?? '') : '',
                name: this.colMap.name ? String(r[this.colMap.name] ?? '') : '',
                phone: this.colMap.phone ? String(r[this.colMap.phone] ?? '') : '',
                tags: this.colMap.tags ? String(r[this.colMap.tags] ?? '') : '',
            }));
            let agg = { created: 0, updated: 0, skipped: 0, suppressed: 0 };
            try {
                for (let i = 0; i < mapped.length; i += 500) {
                    const chunk = mapped.slice(i, i + 500);
                    const res = await fetch(cfg.importUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' },
                        body: JSON.stringify({ consent_confirmed: this.consentConfirmed, rows: chunk })
                    });
                    const data = await res.json();
                    if (data.report) {
                        agg.created += data.report.created;
                        agg.updated += data.report.updated;
                        agg.skipped += data.report.skipped;
                        agg.suppressed += data.report.suppressed;
                    }
                }
                this.importReport = `সম্পন্ন! নতুন: ${agg.created}, আপডেট: ${agg.updated}, বাদ: ${agg.skipped} (Suppressed: ${agg.suppressed})`;
            } finally {
                this.importing = false;
            }
        }
    };
}
</script>
@endsection
