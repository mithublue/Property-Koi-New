@extends('layouts.admin')

@section('title', $form->exists ? 'ফর্ম এডিট: ' . $form->name : 'নতুন নিউজলেটার ফর্ম')
@section('page_title', $form->exists ? 'ফর্ম এডিট: ' . $form->name : 'নতুন নিউজলেটার ফর্ম')

@section('content')
@php
    $initialFields = old('fields_json')
        ? (json_decode(old('fields_json'), true) ?: [])
        : ($form->fields ?? []);
@endphp
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6"
     x-data="nlFormBuilder({
        initialFields: @js($initialFields),
        availableFields: @js($availableFields),
        buttonText: @js(old('button_text', $form->button_text ?? 'সাবস্ক্রাইব করুন')),
        formType: @js(old('type', $form->type ?? 'standalone'))
     })">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.newsletter.forms.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">&larr; সব ফর্মে ফিরুন</a>
    </div>

    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold">
            @foreach ($errors->all() as $e) <div>• {{ $e }}</div> @endforeach
        </div>
    @endif

    <form method="post" action="{{ $form->exists ? route('admin.newsletter.forms.update', $form) : route('admin.newsletter.forms.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        @if ($form->exists) @method('PUT') @endif
        <input type="hidden" name="fields_json" :value="JSON.stringify(fields)">

        <!-- Left: Settings & Available Fields -->
        <div class="space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">ফর্ম সেটিংস</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ফর্মের নাম *</label>
                    <input type="text" name="name" required value="{{ old('name', $form->name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">টার্গেট কন্টাক্ট লিস্ট *</label>
                    <select name="list_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="">-- লিস্ট বাছাই করুন --</option>
                        @foreach ($lists as $l)
                            <option value="{{ $l->id }}" {{ (string) old('list_id', $form->list_id) === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Form Type</label>
                        <select name="type" x-model="formType" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <option value="standalone">Standalone</option>
                            <option value="inline">Inline</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <option value="published" {{ old('status', $form->status) === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status', $form->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                </div>
                <label class="flex items-start gap-2 text-xs font-bold text-slate-700 cursor-pointer pt-1">
                    <input type="checkbox" name="double_opt_in" value="1" {{ old('double_opt_in', $form->double_opt_in) ? 'checked' : '' }} class="mt-0.5">
                    <span>Send email verification mail (Double Opt-in)</span>
                </label>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">বাটনের লেখা</label>
                    <input type="text" name="button_text" x-model="buttonText" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">সফল বার্তা (ঐচ্ছিক)</label>
                    <textarea name="success_message" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">{{ old('success_message', $form->success_message) }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl cursor-pointer">
                    💾 ফর্ম সেভ করুন
                </button>
            </div>

            <!-- 17 Available Fields -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">ফিল্ড যোগ করুন (১৭টি)</h3>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($availableFields as $key => $label)
                        <button type="button" @click="toggleField('{{ $key }}')"
                                :disabled="'{{ $key }}' === 'email'"
                                :class="hasField('{{ $key }}') ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer disabled:opacity-60">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($form->exists)
                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-2 text-xs">
                    <h3 class="text-sm font-extrabold text-slate-900 m-0">এম্বেড কোড</h3>
                    <div>
                        <span class="text-[11px] text-slate-500 block">ব্লগ/গাইড Shortcode:</span>
                        <code class="block p-2 bg-slate-100 rounded-lg text-[11px] select-all">[newsletter_form key="{{ $form->public_key }}"]</code>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-500 block">Blade Component:</span>
                        <code class="block p-2 bg-slate-100 rounded-lg text-[11px] select-all">&lt;x-newsletter-form key="{{ $form->public_key }}" /&gt;</code>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-500 block">Iframe:</span>
                        <code class="block p-2 bg-slate-100 rounded-lg text-[11px] select-all">&lt;iframe src="{{ url('/newsletter/form/' . $form->public_key) }}" style="width:100%;border:0;min-height:260px;"&gt;&lt;/iframe&gt;</code>
                    </div>
                </div>
            @endif
        </div>

        <!-- Middle: Drag & Drop Builder + Live Preview -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">ফর্ম ফিল্ড অর্ডার (Drag & Drop / ↑ ↓)</h3>
                <div class="space-y-2">
                    <template x-for="(field, idx) in fields" :key="field.key">
                        <div draggable="true"
                             @dragstart="dragIdx = idx"
                             @dragover.prevent
                             @drop="dropAt(idx)"
                             class="p-3 bg-slate-50 rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center gap-2">
                            <span class="text-slate-400 cursor-move font-bold text-xs">⠿</span>
                            <span class="text-xs font-extrabold text-slate-700 w-24 shrink-0" x-text="availableFields[field.key] || field.key"></span>
                            <input type="text" x-model="field.label" placeholder="Label" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                            <input type="text" x-model="field.placeholder" placeholder="Placeholder" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-white">
                            <label class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-600 shrink-0">
                                <input type="checkbox" x-model="field.required" :disabled="field.key === 'email'">
                                <span>Req</span>
                            </label>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" @click="moveUp(idx)" class="px-2 py-1 bg-white border rounded text-[11px] cursor-pointer">↑</button>
                                <button type="button" @click="moveDown(idx)" class="px-2 py-1 bg-white border rounded text-[11px] cursor-pointer">↓</button>
                                <button type="button" x-show="field.key !== 'email'" @click="removeAt(idx)" class="px-2 py-1 bg-rose-50 text-rose-700 rounded text-[11px] font-bold cursor-pointer">✕</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Live Preview -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">লাইভ প্রিভিউ</h3>
                <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200">
                    <div :class="formType === 'inline' ? 'flex flex-wrap items-end gap-3' : 'space-y-3 max-w-md'">
                        <template x-for="field in fields" :key="'prev-' + field.key">
                            <div :class="formType === 'inline' ? 'flex-1 min-w-[160px]' : ''">
                                <label class="block text-xs font-bold text-slate-700 mb-1" x-text="field.label + (field.required ? ' *' : '')"></label>
                                <input type="text" disabled :placeholder="field.placeholder" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                            </div>
                        </template>
                        <button type="button" disabled class="px-5 py-2.5 bg-emerald-600 text-white font-bold text-xs rounded-xl" x-text="buttonText || 'সাবস্ক্রাইব করুন'"></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function nlFormBuilder(cfg) {
    return {
        fields: cfg.initialFields || [],
        availableFields: cfg.availableFields || {},
        buttonText: cfg.buttonText || 'সাবস্ক্রাইব করুন',
        formType: cfg.formType || 'standalone',
        dragIdx: null,
        hasField(key) {
            return this.fields.some(f => f.key === key);
        },
        toggleField(key) {
            if (key === 'email') return;
            const idx = this.fields.findIndex(f => f.key === key);
            if (idx !== -1) {
                this.fields.splice(idx, 1);
            } else {
                this.fields.push({ key, label: this.availableFields[key] || key, placeholder: '', required: false });
            }
        },
        removeAt(idx) {
            if (this.fields[idx]?.key === 'email') return;
            this.fields.splice(idx, 1);
        },
        moveUp(idx) {
            if (idx <= 0) return;
            const item = this.fields.splice(idx, 1)[0];
            this.fields.splice(idx - 1, 0, item);
        },
        moveDown(idx) {
            if (idx >= this.fields.length - 1) return;
            const item = this.fields.splice(idx, 1)[0];
            this.fields.splice(idx + 1, 0, item);
        },
        dropAt(targetIdx) {
            if (this.dragIdx === null || this.dragIdx === targetIdx) return;
            const item = this.fields.splice(this.dragIdx, 1)[0];
            this.fields.splice(targetIdx, 0, item);
            this.dragIdx = null;
        }
    };
}
</script>
@endsection
