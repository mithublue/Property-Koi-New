@extends('layouts.admin')

@section('title', $campaign->exists ? 'ক্যাম্পেইন: ' . $campaign->title : 'নতুন ক্যাম্পেইন')
@section('page_title', $campaign->exists ? 'ক্যাম্পেইন: ' . $campaign->title : 'নতুন নিউজলেটার লিখুন')

@section('content')
@php
    $locked = $campaign->exists && !in_array($campaign->status, ['draft', 'scheduled'], true);
    $scheduledDhaka = old('scheduled_at_dhaka', $campaign->scheduled_at ? $campaign->scheduled_at->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') : '');
    $initialHtml = old('body_html', $campaign->body_html ?? '');
@endphp
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6"
     x-data="nlCampaignEditor({
        campaignId: {{ $campaign->id ?? 'null' }},
        testUrl: '{{ $campaign->exists ? route('admin.newsletter.campaigns.test', $campaign) : '' }}',
        refreshUrl: '{{ $campaign->exists ? route('admin.newsletter.campaigns.update-recipients', $campaign) : '' }}',
        recipientsUrl: '{{ $campaign->exists ? route('admin.newsletter.campaigns.recipients', $campaign) : '' }}',
        opensUrl: '{{ $campaign->exists ? route('admin.newsletter.campaigns.opens', $campaign) : '' }}',
        csrfToken: '{{ csrf_token() }}'
     })">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.newsletter.campaigns.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">&larr; সব ক্যাম্পেইনে ফিরুন</a>
        @if ($campaign->exists)
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-3 py-1 bg-slate-100 rounded-full font-bold">ধরন: {{ $campaign->type === 'blog' ? 'Blog Auto' : 'Manual' }}</span>
                <span class="px-3 py-1 bg-slate-100 rounded-full font-bold">স্ট্যাটাস: {{ strtoupper($campaign->status) }}</span>
                <form method="post" action="{{ route('admin.newsletter.campaigns.duplicate', $campaign) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 bg-slate-200 hover:bg-slate-300 rounded-xl font-bold cursor-pointer">কপি করুন</button>
                </form>
            </div>
        @endif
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
        <!-- Main Editor -->
        <form id="nl-campaign-form" method="post"
              action="{{ $campaign->exists ? route('admin.newsletter.campaigns.update', $campaign) : route('admin.newsletter.campaigns.store') }}"
              class="lg:col-span-2 space-y-5">
            @csrf
            @if ($campaign->exists) @method('PUT') @endif

            <!-- Title / Subject / Preheader -->
            <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">ক্যাম্পেইনের শিরোনাম (Title) *</label>
                    <input type="text" name="title" required {{ $locked ? 'readonly' : '' }}
                           value="{{ old('title', $campaign->title) }}"
                           placeholder="এখানে নিউজলেটারের শিরোনাম লিখুন..."
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-lg font-extrabold text-slate-900 focus:outline-none focus:border-emerald-500">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ইমেইল Subject (খালি থাকলে Title হবে)</label>
                        <input type="text" name="subject" {{ $locked ? 'readonly' : '' }}
                               value="{{ old('subject', $campaign->subject) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Preheader</label>
                        <input type="text" name="preheader" {{ $locked ? 'readonly' : '' }}
                               value="{{ old('preheader', $campaign->preheader) }}"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
            </div>

            <!-- Medium.com / Gutenberg-style Block Editor -->
            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden"
                 x-data="nlBlockEditor({
                    initialHtml: @js($initialHtml),
                    locked: @js($locked),
                    campaignType: @js($campaign->type ?? 'manual'),
                    appUrl: @js(rtrim((string) config('app.url'), '/')),
                    recentGuides: @js($recentGuides ?? [])
                 })">

                <!-- Editor Mode Tabs -->
                <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 text-xs">
                        <button type="button" @click="switchMode('visual')"
                                :class="mode === 'visual' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer transition">
                            ✍️ ব্লক এডিটর (Medium / Gutenberg)
                        </button>
                        <button type="button" @click="switchMode('preview')"
                                :class="mode === 'preview' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer transition">
                            👁️ লাইভ প্রিভিউ
                        </button>
                        <button type="button" @click="switchMode('html')"
                                :class="mode === 'html' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-xl font-bold cursor-pointer transition">
                            &lt;/&gt; HTML সোর্স
                        </button>
                    </div>
                    <div class="text-[11px] text-slate-500">
                        নতুন ব্লক যোগ করতে <code>/</code> চাপুন অথবা <strong>+</strong> বাটনে ক্লিক করুন
                    </div>
                </div>

                <!-- Visual Block Editor Canvas -->
                <div id="nl-editor-canvas" x-show="mode === 'visual'" @mouseup="checkSelection()" @keyup="checkSelection()"
                     class="relative p-6 sm:p-10 min-h-[420px] space-y-3 bg-white">

                    <!-- Medium-style Floating Inline Formatting Toolbar -->
                    <div x-show="toolbarVisible && !locked" x-cloak
                         :style="'top:' + toolbarTop + 'px;left:' + toolbarLeft + 'px;'"
                         @mousedown.prevent
                         class="absolute z-30 bg-slate-900 text-white rounded-xl shadow-xl px-2 py-1 flex items-center gap-1 text-xs">
                        <button type="button" @click="formatSelection('bold')" class="px-2 py-1 hover:bg-slate-700 rounded font-bold cursor-pointer">B</button>
                        <button type="button" @click="formatSelection('italic')" class="px-2 py-1 hover:bg-slate-700 rounded italic cursor-pointer">I</button>
                        <button type="button" @click="formatSelection('underline')" class="px-2 py-1 hover:bg-slate-700 rounded underline cursor-pointer">U</button>
                        <button type="button" @click="formatSelection('createLink')" class="px-2 py-1 hover:bg-slate-700 rounded cursor-pointer">🔗 Link</button>
                        <button type="button" @click="formatSelection('mergeName')" class="px-2 py-1 hover:bg-slate-700 rounded text-emerald-300 cursor-pointer">%name%</button>
                    </div>

                    <!-- Blocks List -->
                    <template x-for="(block, idx) in blocks" :key="block.id">
                        <div class="group relative pl-9 pr-2 py-1 rounded-xl transition hover:bg-slate-50/70"
                             :draggable="!locked"
                             @dragstart="dragIdx = idx"
                             @dragover.prevent
                             @drop="dropAt(idx)">

                            <!-- Left + Inserter & Drag Handle -->
                            <div x-show="!locked" class="absolute left-0 top-1.5 flex items-center gap-0.5 opacity-40 group-hover:opacity-100 transition">
                                <button type="button" @click="openInserter(idx)" title="নতুন ব্লক যোগ করুন"
                                        class="w-6 h-6 rounded-full border border-slate-300 bg-white hover:bg-emerald-600 hover:text-white hover:border-emerald-600 text-slate-600 text-xs font-bold flex items-center justify-center cursor-pointer">
                                    +
                                </button>
                            </div>

                            <!-- Right Block Controls -->
                            <div x-show="!locked" class="absolute right-1 top-1 hidden group-hover:flex items-center gap-1 bg-white/95 border border-slate-200 rounded-lg px-1.5 py-0.5 shadow-xs z-10 text-[11px]">
                                <span class="cursor-move text-slate-400 px-0.5" title="টেনে সরান">⠿</span>
                                <button type="button" @click="moveUp(idx)" class="px-1 hover:bg-slate-100 rounded cursor-pointer">↑</button>
                                <button type="button" @click="moveDown(idx)" class="px-1 hover:bg-slate-100 rounded cursor-pointer">↓</button>
                                <button type="button" @click="duplicateBlock(idx)" class="px-1 hover:bg-slate-100 rounded cursor-pointer" title="কপি">⧉</button>
                                <button type="button" @click="removeBlock(idx)" class="px-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer" title="মুছুন">✕</button>
                            </div>

                            <!-- Paragraph -->
                            <template x-if="block.type === 'paragraph'">
                                <div :data-block-editable="idx" :contenteditable="!locked"
                                     x-init="$el.innerHTML = block.html || ''"
                                     @input="onEditableInput(idx, $event)"
                                     @keydown="onEditableKeydown(idx, $event)"
                                     data-placeholder="আপনার গল্প বা বার্তা লিখুন... (ব্লক যোগ করতে '/' চাপুন)"
                                     class="nl-editable min-h-[28px] text-[16px] leading-relaxed text-slate-800 focus:outline-none"></div>
                            </template>

                            <!-- Heading 1 -->
                            <template x-if="block.type === 'heading1'">
                                <div :data-block-editable="idx" :contenteditable="!locked"
                                     x-init="$el.innerHTML = block.html || ''"
                                     @input="onEditableInput(idx, $event)"
                                     @keydown="onEditableKeydown(idx, $event)"
                                     data-placeholder="বড় শিরোনাম (H1)..."
                                     class="nl-editable min-h-[36px] text-2xl font-extrabold text-slate-900 focus:outline-none"></div>
                            </template>

                            <!-- Heading 2 -->
                            <template x-if="block.type === 'heading2'">
                                <div :data-block-editable="idx" :contenteditable="!locked"
                                     x-init="$el.innerHTML = block.html || ''"
                                     @input="onEditableInput(idx, $event)"
                                     @keydown="onEditableKeydown(idx, $event)"
                                     data-placeholder="শিরোনাম (H2)..."
                                     class="nl-editable min-h-[32px] text-xl font-extrabold text-slate-900 focus:outline-none"></div>
                            </template>

                            <!-- Heading 3 -->
                            <template x-if="block.type === 'heading3'">
                                <div :data-block-editable="idx" :contenteditable="!locked"
                                     x-init="$el.innerHTML = block.html || ''"
                                     @input="onEditableInput(idx, $event)"
                                     @keydown="onEditableKeydown(idx, $event)"
                                     data-placeholder="উপ-শিরোনাম (H3)..."
                                     class="nl-editable min-h-[28px] text-lg font-bold text-slate-900 focus:outline-none"></div>
                            </template>

                            <!-- Quote -->
                            <template x-if="block.type === 'quote'">
                                <div :data-block-editable="idx" :contenteditable="!locked"
                                     x-init="$el.innerHTML = block.html || ''"
                                     @input="onEditableInput(idx, $event)"
                                     @keydown="onEditableKeydown(idx, $event)"
                                     data-placeholder="গুরুত্বপূর্ণ উদ্ধৃতি বা হাইলাইট নোট লিখুন..."
                                     class="nl-editable min-h-[32px] pl-4 py-2 border-l-4 border-emerald-600 bg-slate-50 rounded-r-xl text-[15px] italic text-slate-700 focus:outline-none"></div>
                            </template>

                            <!-- Bullet List -->
                            <template x-if="block.type === 'list'">
                                <div class="space-y-1.5 pl-2">
                                    <template x-for="(item, liIdx) in block.items" :key="liIdx">
                                        <div class="flex items-center gap-2">
                                            <span class="text-emerald-600 font-bold">•</span>
                                            <input type="text" x-model="block.items[liIdx]" :readonly="locked"
                                                   placeholder="তালিকার আইটেম লিখুন..."
                                                   class="flex-1 text-sm text-slate-800 bg-transparent border-b border-transparent focus:border-slate-300 focus:outline-none py-0.5">
                                            <button type="button" x-show="!locked && block.items.length > 1" @click="block.items.splice(liIdx, 1)" class="text-xs text-rose-500 cursor-pointer">✕</button>
                                        </div>
                                    </template>
                                    <button type="button" x-show="!locked" @click="block.items.push('')" class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">+ আরও আইটেম</button>
                                </div>
                            </template>

                            <!-- Image -->
                            <template x-if="block.type === 'image'">
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <input type="url" x-model="block.url" :readonly="locked" placeholder="ছবির URL (https://...)" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                                        <input type="text" x-model="block.caption" :readonly="locked" placeholder="ক্যাপশন (ঐচ্ছিক)" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                                    </div>
                                    <template x-if="block.url">
                                        <img :src="block.url" class="max-h-56 rounded-xl object-cover">
                                    </template>
                                </div>
                            </template>

                            <!-- Button -->
                            <template x-if="block.type === 'button'">
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <input type="text" x-model="block.text" :readonly="locked" placeholder="বাটনের লেখা" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                                        <input type="url" x-model="block.url" :readonly="locked" placeholder="লিংক URL" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                                        <input type="color" x-model="block.color" :disabled="locked" class="h-8 w-full rounded-lg border border-slate-300 bg-white">
                                    </div>
                                    <div>
                                        <span class="inline-block px-5 py-2 rounded-xl text-white text-xs font-bold" :style="'background:' + (block.color || '#059669')" x-text="block.text || 'বাটন'"></span>
                                    </div>
                                </div>
                            </template>

                            <!-- Divider -->
                            <template x-if="block.type === 'divider'">
                                <div class="py-3"><hr class="border-slate-300"></div>
                            </template>

                            <!-- Guide Card -->
                            <template x-if="block.type === 'guide_card'">
                                <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs space-y-2">
                                    <div class="text-[11px] font-bold text-emerald-700">📰 প্রপার্টি গাইড কার্ড</div>
                                    <input type="text" x-model="block.title" :readonly="locked" placeholder="গাইডের শিরোনাম" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold">
                                    <textarea x-model="block.excerpt" :readonly="locked" rows="2" placeholder="সংক্ষিপ্ত বিবরণ" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"></textarea>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <input type="url" x-model="block.url" :readonly="locked" placeholder="গাইড URL" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                                        <input type="url" x-model="block.image" :readonly="locked" placeholder="কভার ছবির URL (ঐচ্ছিক)" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                                    </div>
                                </div>
                            </template>

                            <!-- Property Card -->
                            <template x-if="block.type === 'property_card'">
                                <div class="p-4 bg-emerald-50/70 rounded-2xl border border-emerald-200 space-y-2">
                                    <div class="text-[11px] font-bold text-emerald-800">🏠 প্রপার্টি কার্ড</div>
                                    <input type="text" x-model="block.title" :readonly="locked" placeholder="প্রপার্টির শিরোনাম" class="w-full rounded-lg border border-emerald-300 px-3 py-1.5 text-xs font-bold bg-white">
                                    <textarea x-model="block.details" :readonly="locked" rows="2" placeholder="বিস্তারিত তথ্য..." class="w-full rounded-lg border border-emerald-300 px-3 py-1.5 text-xs bg-white"></textarea>
                                    <input type="url" x-model="block.url" :readonly="locked" placeholder="প্রপার্টি URL" class="w-full rounded-lg border border-emerald-300 px-3 py-1.5 text-xs bg-white">
                                </div>
                            </template>

                            <!-- Two Columns -->
                            <template x-if="block.type === 'two_col'">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-slate-50 rounded-2xl border border-slate-200">
                                    <textarea x-model="block.left" :readonly="locked" rows="3" placeholder="বাম কলাম..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white"></textarea>
                                    <textarea x-model="block.right" :readonly="locked" rows="3" placeholder="ডান কলাম..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white"></textarea>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Bottom Add Block Button -->
                    <div x-show="!locked" class="pt-4 pl-9">
                        <button type="button" @click="openInserter(blocks.length - 1)"
                                class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                            + নতুন ব্লক যোগ করুন
                        </button>
                    </div>

                    <!-- Gutenberg Slash / + Block Picker Popover -->
                    <div x-show="slashMenuOpen && !locked" x-cloak @click.outside="slashMenuOpen = false"
                         class="mt-3 ml-9 max-w-md bg-white rounded-2xl border border-slate-200 shadow-2xl p-3 space-y-2 z-40">
                        <div class="flex items-center justify-between px-1">
                            <span class="text-[11px] font-extrabold text-slate-500">ব্লক বাছাই করুন</span>
                            <button type="button" @click="slashMenuOpen = false" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 max-h-64 overflow-y-auto">
                            <template x-for="bt in filteredBlockTypes" :key="bt.type">
                                <button type="button" @click="insertBlockAfter(bt.type, slashIndex)"
                                        class="text-left p-2 rounded-xl hover:bg-emerald-50 border border-transparent hover:border-emerald-200 flex items-start gap-2 cursor-pointer transition">
                                    <span class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-xs font-bold shrink-0" x-text="bt.icon"></span>
                                    <div>
                                        <div class="text-xs font-bold text-slate-800" x-text="bt.label"></div>
                                        <div class="text-[10px] text-slate-500" x-text="bt.desc"></div>
                                    </div>
                                </button>
                            </template>
                        </div>
                        <template x-if="recentGuides.length > 0">
                            <div class="pt-2 border-t border-slate-100 space-y-1">
                                <div class="text-[11px] font-extrabold text-emerald-700 px-1">অথবা প্রকাশিত প্রপার্টি গাইড বসান:</div>
                                <div class="max-h-32 overflow-y-auto space-y-1">
                                    <template x-for="g in recentGuides" :key="g.id">
                                        <button type="button" @click="insertGuideFromDb(g)"
                                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-slate-100 text-xs text-slate-700 truncate cursor-pointer">
                                            📰 <span x-text="g.title"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Live Email Preview -->
                <div x-show="mode === 'preview'" x-cloak class="p-6 bg-slate-100 min-h-[420px]">
                    <div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-sm border border-slate-200 p-6" x-html="rawHtml"></div>
                </div>

                <!-- Raw HTML Source -->
                <div x-show="mode === 'html'" x-cloak class="p-5">
                    <textarea id="nl-body-editor" name="body_html" x-model="rawHtml" rows="16" {{ $locked ? 'readonly' : '' }}
                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono bg-slate-50"></textarea>
                </div>
            </div>

            <!-- Lists, Sender & Schedule -->
            <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">প্রাপক লিস্ট, সময়সূচি ও প্রেরকের তথ্য</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Select Contact Lists</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($lists as $l)
                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs cursor-pointer">
                                <input type="checkbox" name="list_ids[]" value="{{ $l->id }}" {{ $locked ? 'disabled' : '' }}
                                       {{ in_array($l->id, old('list_ids', $selectedLists), true) ? 'checked' : '' }}>
                                <span>{{ $l->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Sender Email *</label>
                        <input type="email" name="from_email" required {{ $locked ? 'readonly' : '' }}
                               value="{{ old('from_email', $campaign->from_email) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Sender Name *</label>
                        <input type="text" name="from_name" required {{ $locked ? 'readonly' : '' }}
                               value="{{ old('from_name', $campaign->from_name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Reply-To Email *</label>
                        <input type="email" name="reply_to" required {{ $locked ? 'readonly' : '' }}
                               value="{{ old('reply_to', $campaign->reply_to) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Schedule Date & Time (ঢাকার সময়)</label>
                    <input type="datetime-local" name="scheduled_at_dhaka" {{ $locked ? 'readonly' : '' }}
                           value="{{ $scheduledDhaka }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>

                @if (!$locked)
                    <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl cursor-pointer">
                        💾 ক্যাম্পেইন সেভ করুন
                    </button>
                @endif
            </div>
        </form>

        <!-- Sidebar Actions -->
        <div class="space-y-5">
            @if ($campaign->exists)
                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900 m-0">ডেলিভারি কন্ট্রোল</h3>
                    @if (in_array($campaign->status, ['draft', 'scheduled'], true))
                        <form method="post" action="{{ route('admin.newsletter.campaigns.send-now', $campaign) }}">
                            @csrf
                            <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl cursor-pointer">
                                🚀 এখনই পাঠান (Send Now)
                            </button>
                        </form>
                    @endif
                    @if ($campaign->status === 'running')
                        <form method="post" action="{{ route('admin.newsletter.campaigns.pause', $campaign) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 bg-amber-500 text-white font-bold text-xs rounded-xl cursor-pointer">⏸ Pause</button>
                        </form>
                    @endif
                    @if ($campaign->status === 'paused')
                        <form method="post" action="{{ route('admin.newsletter.campaigns.resume', $campaign) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 bg-emerald-600 text-white font-bold text-xs rounded-xl cursor-pointer">▶ Resume</button>
                        </form>
                    @endif
                    @if (!in_array($campaign->status, ['completed', 'cancelled'], true))
                        <form method="post" action="{{ route('admin.newsletter.campaigns.cancel', $campaign) }}" onsubmit="return confirm('বাতিল করতে চান?');">
                            @csrf
                            <button type="submit" class="w-full py-2 bg-rose-50 text-rose-700 font-bold text-xs rounded-xl cursor-pointer">✕ Cancel Campaign</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('admin.newsletter.campaigns.retry-failed', $campaign) }}">
                        @csrf
                        <button type="submit" class="w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs rounded-xl cursor-pointer">
                            ↻ Retry Failed
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900 m-0">টেস্ট ইমেইল</h3>
                    <input type="text" x-model="testEmails" placeholder="email1@test.com, email2@test.com"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <button type="button" @click="sendTest()" class="w-full py-2 bg-slate-800 text-white font-bold text-xs rounded-xl cursor-pointer">
                        Send Test Email
                    </button>
                    <div x-show="actionMsg" x-cloak class="text-xs font-bold text-emerald-700" x-text="actionMsg"></div>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200 p-5 space-y-2.5">
                    <h3 class="text-sm font-extrabold text-slate-900 m-0">প্রাপক ও ওপেন ট্র্যাকিং</h3>
                    <button type="button" @click="refreshRecipients()" class="w-full py-2 bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl cursor-pointer">
                        Update Recipients
                    </button>
                    <button type="button" @click="openRecipientsModal(1)" class="w-full py-2 bg-slate-100 text-slate-800 font-bold text-xs rounded-xl cursor-pointer">
                        View Recipients
                    </button>
                    <button type="button" @click="openTrackingModal(1)" class="w-full py-2 bg-emerald-50 text-emerald-700 font-bold text-xs rounded-xl cursor-pointer">
                        Open Tracking Log
                    </button>
                    <a href="{{ route('admin.newsletter.campaigns.report', $campaign) }}"
                       class="block w-full text-center py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl">
                        📊 বিস্তারিত ভিজ্যুয়াল রিপোর্ট
                    </a>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal for Recipients / Open Tracking -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900 m-0" x-text="modalTitle"></h3>
                <button type="button" @click="modalOpen = false" class="px-3 py-1 bg-slate-100 rounded-lg text-xs font-bold cursor-pointer">Close</button>
            </div>
            <div class="space-y-2 text-xs">
                <template x-for="row in modalRows" :key="row.id">
                    <div class="p-3 bg-slate-50 rounded-xl flex items-center justify-between gap-2">
                        <div>
                            <strong x-text="row.name || row.email"></strong>
                            <span class="text-slate-500" x-text="' (' + row.email + ')'"></span>
                        </div>
                        <span class="px-2 py-0.5 bg-white border rounded font-bold"
                              x-text="modalMode === 'opens' ? ('Opens: ' + row.open_count) : row.status"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<style>
    .nl-editable:empty:before {
        content: attr(data-placeholder);
        color: #94a3b8;
        pointer-events: none;
    }
</style>

<script src="{{ asset('assets/js/newsletter-block-editor.js') }}"></script>
<script>
function nlCampaignEditor(cfg) {
    return {
        testEmails: '',
        actionMsg: '',
        modalOpen: false,
        modalTitle: '',
        modalMode: 'recipients',
        modalRows: [],
        async sendTest() {
            const res = await fetch(cfg.testUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' },
                body: JSON.stringify({ emails: this.testEmails })
            });
            const data = await res.json();
            this.actionMsg = data.message || '';
        },
        async refreshRecipients() {
            const res = await fetch(cfg.refreshUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            this.actionMsg = data.message || '';
        },
        async openRecipientsModal(page) {
            this.modalMode = 'recipients';
            this.modalTitle = 'Recipient List';
            const res = await fetch(cfg.recipientsUrl + '?page=' + page);
            const data = await res.json();
            this.modalRows = data.data || [];
            this.modalOpen = true;
        },
        async openTrackingModal(page) {
            this.modalMode = 'opens';
            this.modalTitle = 'Open Tracking Log';
            const res = await fetch(cfg.opensUrl + '?page=' + page);
            const data = await res.json();
            this.modalRows = data.data || [];
            this.modalOpen = true;
        }
    };
}
</script>
@endsection
