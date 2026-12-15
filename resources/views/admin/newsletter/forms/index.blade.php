@extends('layouts.admin')

@section('title', 'নিউজলেটার — ফর্ম বিল্ডার')
@section('page_title', 'নিউজলেটার ফর্মসমূহ')

@section('content')
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6">
    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('admin.newsletter.forms.index', ['status' => 'all']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $status === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">All</a>
                <a href="{{ route('admin.newsletter.forms.index', ['status' => 'published']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $status === 'published' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' }}">Published</a>
                <a href="{{ route('admin.newsletter.forms.index', ['status' => 'draft']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $status === 'draft' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-700' }}">Draft</a>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="get" class="flex flex-wrap gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="ফর্ম খুঁজুন..." class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">খুঁজুন</button>
                </form>
                <a href="{{ route('admin.newsletter.forms.create') }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shrink-0">
                    + নতুন ফর্ম
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="py-2.5 px-3 font-bold">নাম</th>
                        <th class="py-2.5 px-3 font-bold">লিস্ট</th>
                        <th class="py-2.5 px-3 font-bold">Double Opt-in</th>
                        <th class="py-2.5 px-3 font-bold">Shortcode</th>
                        <th class="py-2.5 px-3 font-bold">স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 font-bold text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($forms as $form)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-3 font-bold text-slate-800">
                                <a href="{{ route('admin.newsletter.forms.edit', $form) }}" class="hover:text-emerald-600">{{ $form->name }}</a>
                            </td>
                            <td class="py-3 px-3 text-slate-600">{{ $form->list?->name ?? '-' }}</td>
                            <td class="py-3 px-3">{{ $form->double_opt_in ? 'হ্যাঁ' : 'না' }}</td>
                            <td class="py-3 px-3">
                                <code class="px-2 py-1 bg-slate-100 rounded text-[11px]">[newsletter_form key="{{ $form->public_key }}"]</code>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $form->status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $form->status }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right space-x-2">
                                <a href="{{ route('admin.newsletter.forms.edit', $form) }}" class="px-3 py-1 bg-slate-100 rounded-lg font-bold text-slate-700">এডিট</a>
                                <form method="post" action="{{ route('admin.newsletter.forms.destroy', $form) }}" class="inline" onsubmit="return confirm('ফর্মটি মুছতে চান?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-lg font-bold cursor-pointer">মুছুন</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">কোনো ফর্ম তৈরি হয়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $forms->links() }}
    </div>
</div>
@endsection
