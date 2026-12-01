@extends('layouts.admin')

@section('title', 'ভয়েস সেলার ইনবক্স')
@section('page_title', '🎙️ ভয়েস সেলার ইনবক্স (Voice-First Seller Leads)')

@section('content')
<div class="space-y-6">

    @isset($focusedSubmission)
        <div class="flex flex-wrap items-center justify-between gap-3 bg-emerald-50 border border-emerald-200 px-4 py-3 rounded-2xl text-xs sm:text-sm">
            <div class="flex items-center gap-2 font-bold text-emerald-900">
                <span>📌</span>
                <span>সরাসরি সেলার প্রপার্টি রিকোয়েস্ট <span class="font-mono bg-emerald-900 text-emerald-100 px-2 py-0.5 rounded-md">{{ $focusedSubmission->reference_code }}</span> দেখছেন</span>
            </div>
            <a href="{{ route('admin.voice-submissions.index') }}"
               class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-emerald-100 text-emerald-900 border border-emerald-300 font-bold text-xs transition">
                ← সকল রিকোয়েস্ট দেখুন ({{ $counts['all'] }})
            </a>
        </div>
    @endisset

    <!-- Filter & Search Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ route('admin.voice-submissions.index', ['status' => 'all']) }}"
               class="px-3.5 py-2 rounded-xl border {{ $status === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                সকল: {{ $counts['all'] }}
            </a>
            <a href="{{ route('admin.voice-submissions.index', ['status' => 'new']) }}"
               class="px-3.5 py-2 rounded-xl border {{ $status === 'new' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100' }}">
                🆕 নতুন: {{ $counts['new'] }}
            </a>
            <a href="{{ route('admin.voice-submissions.index', ['status' => 'reviewing']) }}"
               class="px-3.5 py-2 rounded-xl border {{ $status === 'reviewing' ? 'bg-amber-600 text-white border-amber-600' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
                🔍 পর্যালোচনা চলছে: {{ $counts['reviewing'] }}
            </a>
            <a href="{{ route('admin.voice-submissions.index', ['status' => 'converted']) }}"
               class="px-3.5 py-2 rounded-xl border {{ $status === 'converted' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' }}">
                🚀 কনভার্টেড: {{ $counts['converted'] }}
            </a>
            <a href="{{ route('admin.voice-submissions.index', ['status' => 'archived']) }}"
               class="px-3.5 py-2 rounded-xl border {{ $status === 'archived' ? 'bg-slate-700 text-white border-slate-700' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                📦 আর্কাইভড: {{ $counts['archived'] }}
            </a>
        </div>

        <form method="GET" action="{{ route('admin.voice-submissions.index') }}" class="flex items-center gap-2 text-xs">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="কোড, নাম, WhatsApp বা নোট..."
                   class="px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none w-56 sm:w-64">
            <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold cursor-pointer">
                খুঁজুন
            </button>
            <a href="{{ route('voice-sell.index') }}" target="_blank"
               class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-xl font-bold transition">
                পাবলিক পেজ ↗
            </a>
        </form>
    </div>

    <!-- Submissions List -->
    @if($submissions->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-2">
            <div class="text-4xl">🎙️</div>
            <h3 class="text-base font-bold text-slate-800">কোনো ভয়েস প্রপার্টি রিকোয়েস্ট পাওয়া যায়নি</h3>
            <p class="text-xs text-slate-500">সেলাররা <a href="{{ route('voice-sell.index') }}" target="_blank" class="text-emerald-600 font-bold underline">/sell-by-voice</a> থেকে ভয়েস পাঠালে এখানে দেখাবে।</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($submissions as $sub)
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md transition space-y-4">
                    <!-- Row Top Meta -->
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-900 text-emerald-300 font-mono text-xs font-bold">
                                    {{ $sub->reference_code }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold border
                                    @if($sub->status === 'new') bg-rose-50 text-rose-800 border-rose-200
                                    @elseif($sub->status === 'reviewing') bg-amber-50 text-amber-800 border-amber-200
                                    @elseif($sub->status === 'converted') bg-emerald-50 text-emerald-800 border-emerald-200
                                    @else bg-slate-100 text-slate-600 border-slate-200 @endif">
                                    {{ $sub->status_label }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-bold">
                                    {{ $sub->property_type_label }}
                                </span>
                                <span class="text-[11px] text-slate-500 font-medium">
                                    🕒 {{ $sub->created_at->format('d M Y, h:i A') }} ({{ $sub->created_at->diffForHumans() }})
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 pt-1 text-sm">
                                <span class="font-black text-slate-900">{{ $sub->seller_name }}</span>
                                <span class="font-mono text-slate-700 font-semibold">{{ $sub->whatsapp_number }}</span>
                                @if($sub->email)
                                    <span class="text-xs text-slate-500">✉️ {{ $sub->email }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ $sub->whatsapp_url }}" target="_blank" rel="noopener"
                               class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                                <span>💬</span>
                                <span>WhatsApp</span>
                            </a>

                            @if($sub->convertedProperty)
                                <a href="{{ route('property.show', $sub->convertedProperty->slug) }}" target="_blank"
                                   class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs">
                                    🏢 {{ $sub->convertedProperty->property_code }} দেখুন ↗
                                </a>
                            @else
                                <a href="{{ route('admin.voice-submissions.convert', $sub->id) }}"
                                   class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                                    <span>🚀</span>
                                    <span>প্রপার্টি ফর্মে কনভার্ট করুন</span>
                                </a>
                            @endif

                            <form action="{{ route('admin.voice-submissions.destroy', $sub->id) }}" method="POST"
                                  onsubmit="return confirm('এই ভয়েস রিকোয়েস্ট ও সংযুক্ত ফাইল ডিলিট করতে চান?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                    🗑️
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Audio & Notes Body -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                        <div class="lg:col-span-7 space-y-3">
                            @php
                                $allMedia = is_array($sub->media_files) ? $sub->media_files : [];
                                $extraAudios = collect($allMedia)->filter(fn($m) => ($m['kind'] ?? '') === 'audio');
                                $otherMedia  = collect($allMedia)->filter(fn($m) => ($m['kind'] ?? '') !== 'audio');
                            @endphp

                            @if($sub->voice_audio_path)
                                <div class="bg-slate-950 rounded-2xl p-3.5 text-white space-y-2">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-emerald-300">🎙️ ভয়েস রেকর্ডিং {{ $extraAudios->count() > 0 ? '#১ ' : '' }}({{ $sub->formatted_duration }})</span>
                                        <a href="{{ route('admin.voice-submissions.stream', ['submission' => $sub->id, 'type' => 'audio', 'download' => 1]) }}"
                                           class="text-slate-300 hover:text-white underline text-[11px]">ডাউনলোড ⬇</a>
                                    </div>
                                    <audio controls preload="none" class="w-full h-9">
                                        <source src="{{ route('admin.voice-submissions.stream', ['submission' => $sub->id, 'type' => 'audio']) }}">
                                    </audio>
                                </div>
                            @endif

                            @foreach($extraAudios as $idx => $ea)
                                @php
                                    $eaDur = max(0, (int) ($ea['duration'] ?? 0));
                                    $eaFormatted = sprintf('%02d:%02d', intdiv($eaDur, 60), $eaDur % 60);
                                @endphp
                                <div class="bg-slate-900 rounded-2xl p-3.5 text-white space-y-2">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-emerald-300">🎙️ ভয়েস রেকর্ডিং #{{ $loop->iteration + ($sub->voice_audio_path ? 1 : 0) }} ({{ $eaFormatted }})</span>
                                        <a href="{{ route('admin.voice-submissions.stream', ['submission' => $sub->id, 'type' => 'media', 'index' => $idx, 'download' => 1]) }}"
                                           class="text-slate-300 hover:text-white underline text-[11px]">ডাউনলোড ⬇</a>
                                    </div>
                                    <audio controls preload="none" class="w-full h-9">
                                        <source src="{{ route('admin.voice-submissions.stream', ['submission' => $sub->id, 'type' => 'media', 'index' => $idx]) }}">
                                    </audio>
                                </div>
                            @endforeach

                            @if($sub->text_note)
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-700 leading-relaxed">
                                    <span class="font-bold text-slate-900 block mb-1">📝 সেলারের নোট:</span>
                                    {!! nl2br(e($sub->text_note)) !!}
                                </div>
                            @endif

                            @if($sub->ai_summary)
                                <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs sm:text-sm text-emerald-950 leading-relaxed">
                                    <span class="font-bold text-emerald-900 block mb-1">🤖 এআই বিশ্লেষণ ও সারাংশ:</span>
                                    {!! nl2br(e($sub->ai_summary)) !!}
                                </div>
                            @endif

                            @if($otherMedia->count() > 0)
                                <div class="space-y-1.5">
                                    <span class="text-xs font-bold text-slate-800 block">📎 সংযুক্ত ছবি, দলিল ও ভিডিও ({{ $otherMedia->count() }}টি):</span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($otherMedia as $idx => $mf)
                                            <a href="{{ route('admin.voice-submissions.stream', ['submission' => $sub->id, 'type' => 'media', 'index' => $idx]) }}"
                                               target="_blank"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-emerald-50 border border-slate-200 text-xs font-semibold text-slate-700 transition">
                                                <span>{{ ($mf['kind'] ?? 'photo') === 'video' ? '🎬' : '🖼️' }}</span>
                                                <span class="max-w-[160px] truncate">{{ $mf['name'] ?? ('File ' . ($idx + 1)) }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Right: Status & Admin Internal Notes -->
                        <div class="lg:col-span-5 bg-slate-50 rounded-2xl p-4 border border-slate-200/80">
                            <form action="{{ route('admin.voice-submissions.status', $sub->id) }}" method="POST" class="space-y-2.5">
                                @csrf
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-xs font-bold text-slate-700">স্ট্যাটাস আপডেট:</label>
                                    <select name="status" class="px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                                        <option value="new" @selected($sub->status === 'new')>🆕 নতুন (New)</option>
                                        <option value="reviewing" @selected($sub->status === 'reviewing')>🔍 পর্যালোচনা (Reviewing)</option>
                                        <option value="converted" @selected($sub->status === 'converted')>🚀 কনভার্ট হয়েছে (Converted)</option>
                                        <option value="archived" @selected($sub->status === 'archived')>📦 আর্কাইভড (Archived)</option>
                                    </select>
                                </div>
                                <textarea name="admin_notes" rows="2" placeholder="ইন্টারনাল অ্যাডমিন নোট (কথা বলে কী জানা গেল)..."
                                          class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-800 focus:outline-none focus:border-emerald-500">{{ $sub->admin_notes }}</textarea>
                                <button type="submit" class="w-full py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer">
                                    সেভ করুন
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $submissions->links() }}
        </div>
    @endif
</div>
@endsection
