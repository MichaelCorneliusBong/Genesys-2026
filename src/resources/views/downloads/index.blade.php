@extends('layouts.app')

@section('content')

@php
    $heroVersion = $latest?->version ? 'v' . $latest->version : null;
@endphp

{{-- ============================================================
| HERO
============================================================ --}}
<div class="bg-zinc-50 dark:bg-zinc-950">

<section class="relative overflow-hidden border-b border-zinc-200 dark:border-zinc-900">

    {{-- Grid background, matched to the homepage --}}
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#a1a1aa_1px,transparent_1px),linear-gradient(to_bottom,#a1a1aa_1px,transparent_1px)] dark:bg-[linear-gradient(to_right,#27272a_1px,transparent_1px),linear-gradient(to_bottom,#27272a_1px,transparent_1px)] bg-[size:3rem_3rem] [mask-image:radial-gradient(ellipse_80%_50%_at_50%_0%,#000_40%,transparent_100%)] opacity-40 dark:opacity-30"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-16 md:py-24">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">

            {{-- Copy --}}
            <div class="lg:col-span-7">

                <div class="inline-flex items-center border border-red-500/30 bg-red-50 dark:bg-red-950/30 px-3 py-1 mb-6">
                    <span class="text-xs font-black text-red-600 dark:text-red-500 uppercase tracking-widest">
                        Android Build · APK
                    </span>
                </div>

                <h1 class="text-5xl md:text-6xl font-black tracking-tighter text-zinc-900 dark:text-white leading-none">
                    GenesysMeta<br>
                    <span class="text-red-600 dark:text-red-500">In Your Pocket.</span>
                </h1>

                <p class="mt-6 max-w-2xl text-lg md:text-xl text-zinc-700 dark:text-zinc-300 leading-relaxed font-medium">
                    Check deck points, search the card pool, and read tier lists on your phone.
                    The Android app carries the full Genesys reference and stays in sync with your account.
                </p>

                {{-- Primary action --}}
                <div class="mt-10 flex flex-col sm:flex-row gap-3">

                    @if($latest && $latest->download_url)
                        <a href="{{ $latest->download_url }}"
                           onclick="trackDownload({{ $latest->id }})"
                           target="{{ $latest->usesExternalLink() ? '_blank' : '_self' }}"
                           rel="noopener"
                           @unless($latest->usesExternalLink()) download @endunless
                           class="inline-flex items-center justify-center gap-3 rounded-md bg-red-600 hover:bg-red-500 px-8 py-3.5 text-base font-bold text-white shadow-[0_0_20px_rgba(220,38,38,0.2)] hover:shadow-[0_0_25px_rgba(220,38,38,0.4)] transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                            Download APK
                            @if($heroVersion)
                                <span class="rounded bg-white/20 px-2 py-0.5 text-xs font-black">{{ $heroVersion }}</span>
                            @endif
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center gap-3 rounded-md border border-dashed border-zinc-400 dark:border-zinc-600 px-8 py-3.5 text-base font-bold text-zinc-500 dark:text-zinc-400">
                            No APK Uploaded Yet
                        </span>
                    @endif

                    <a href="#history"
                       class="inline-flex items-center justify-center gap-2 rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 hover:bg-zinc-100 dark:hover:bg-zinc-800 hover:border-zinc-400 dark:hover:border-zinc-500 px-8 py-3.5 text-base font-bold text-zinc-900 dark:text-white transition-all">
                        Version History
                    </a>
                </div>

                <p class="mt-5 text-xs font-bold uppercase tracking-widest text-zinc-500 dark:text-zinc-400">
                    @if($latest?->released_at)
                        Build released {{ $latest->released_at->format('d M Y') }} · Free for every member
                    @else
                        Free For Everyone
                    @endif
                </p>
            </div>

            {{-- Phone mockup --}}
            <div class="lg:col-span-5">
                <div class="relative mx-auto w-[16rem] sm:w-[17rem]">

                    <div class="absolute -inset-4 rounded-[3rem] bg-gradient-to-tr from-red-600/25 via-transparent to-red-600/10 blur-2xl"></div>

                    <div class="relative rounded-[2.5rem] border-[10px] border-zinc-900 dark:border-zinc-800 bg-zinc-900 dark:bg-zinc-800 shadow-2xl">

                        {{-- Notch --}}
                        <div class="absolute left-1/2 top-2 h-1.5 w-16 -translate-x-1/2 rounded-full bg-zinc-700 dark:bg-zinc-950"></div>

                        <div class="overflow-hidden rounded-[1.6rem] bg-white dark:bg-zinc-900">

                            {{-- App bar --}}
                            <div class="flex items-center gap-2 border-b border-zinc-200 dark:border-zinc-800 px-4 pb-3 pt-6">
                                <div class="flex h-7 w-7 items-center justify-center bg-transparent text-red-600">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-2.25-1.313M21 7.5v2.25m0-2.25-2.25 1.313M3 7.5l2.25-1.313M3 7.5l2.25 1.313M3 7.5v2.25m9 3 2.25-1.313M12 12.75l-2.25-1.313M12 12.75V15m0 6.75 2.25-1.313M12 21.75V19.5m0 2.25-2.25-1.313m0-16.875L12 2.25l2.25 1.313M21 14.25v2.25l-2.25 1.313m-13.5 0L3 16.5v-2.25"/></svg>
                                </div>
                                <div class="leading-tight">
                                    <p class="text-[11px] font-black text-zinc-900 dark:text-white">GenesysMeta</p>
                                    <p class="text-[9px] font-bold uppercase tracking-widest text-red-600 dark:text-red-500">{{ $heroVersion ?? 'Version pending' }}</p>
                                </div>
                            </div>

                            {{-- Screen list --}}
                            <div class="space-y-2 p-3">
                                @foreach([
                                    ['Blue-Eyes Deck', '10 pts', 'text-emerald-600'],
                                    ['Radiant Typhoon', '40 pts', 'text-amber-500'],
                                    ['Voiceless Voice', '50 pts', 'text-emerald-600'],
                                    ['Mimighoul', '70 pts', 'text-red-600'],
                                ] as $row)
                                    <div class="flex items-center justify-between rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950/60 px-2.5 py-2">
                                        <span class="text-[10px] font-bold text-zinc-700 dark:text-zinc-300">{{ $row[0] }}</span>
                                        <span class="text-[10px] font-black {{ $row[2] }}">{{ $row[1] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Bottom bar --}}
                            <div class="flex items-center justify-around border-t border-zinc-200 dark:border-zinc-800 px-3 py-2">
                                @for($i = 0; $i < 4; $i++)
                                    <span class="h-1.5 w-6 rounded-full {{ $i === 0 ? 'bg-red-600' : 'bg-zinc-300 dark:bg-zinc-700' }}"></span>
                                @endfor
                            </div>
                        </div>
                    </div>

                    <p class="mt-4 text-center text-[10px] font-black uppercase tracking-widest text-zinc-500 dark:text-zinc-400">
                        Deck points at a glance
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6">

    {{-- ============================================================
    | APP HIGHLIGHTS
    ============================================================ --}}
    <section class="pt-16">

        <div class="mb-10">
            <h2 class="text-2xl font-black text-zinc-900 dark:text-white tracking-tight uppercase border-l-4 border-red-600 pl-4">
                Inside the App
            </h2>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">

            @php
                $features = [
                    [
                        'title' => 'Point Counter',
                        'body' => 'Add a card and the deck total updates at once. No more manual math.',
                        'url' => route('decks.index'),
                        'icon' => 'M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008zm0 2.25h.008v.008H8.25V13.5zm0 2.25h.008v.008H8.25v-.008zm0 2.25h.008v.008H8.25V18zm0 2.25h.008v.008H8.25v-.008zM12 6.75h.008v.008H12V6.75zm0 2.25h.008v.008H12V9zm0 2.25h.008v.008H12v-.008zm0 2.25h.008v.008H12V13.5zm0 2.25h.008v.008H12v-.008zm0 2.25h.008v.008H12V18zm0 2.25h.008v.008H12v-.008zm2.25-15h.008v.008h-.008V6.75zm0 2.25h.008v.008h-.008V9zm0 2.25h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V13.5zm0 2.25h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V18zm0 2.25h.008v.008h-.008v-.008zm2.25-15h.008v.008h-.008V6.75zm0 2.25h.008v.008h-.008V9zm0 2.25h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V13.5zm0 2.25h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V18zm0 2.25h.008v.008h-.008v-.008zM4.125 3h15.75c.621 0 1.125.504 1.125 1.125v18.75c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 013 22.875V4.125C3 3.504 3.504 3 4.125 3z',
                    ],
                    [
                        'title' => 'Card Search',
                        'body' => 'Find any card by name, type, or attribute. Filters work with one thumb.',
                        'url' => route('cards.search'),
                        'icon' => 'm21 21-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z',
                    ],
                    [
                        'title' => 'Tier Board',
                        'body' => 'See where each archetype sits this format, from top tier to sleeper pick.',
                        'url' => route('tierlists.index'),
                        'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
                    ],
                    [
                        'title' => 'Quiz Mode',
                        'body' => 'Test your format knowledge in short rounds and keep your best score.',
                        'url' => route('quiz.index'),
                        'icon' => 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z',
                    ],
                ];
            @endphp

            @foreach($features as $feature)
                <a href="{{ $feature['url'] }}"
                   class="group block rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-6 hover:bg-zinc-100 dark:hover:bg-zinc-800 hover:border-zinc-400 dark:hover:border-zinc-600 transition-all duration-200">
                    <div class="w-12 h-12 rounded bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 flex items-center justify-center mb-5 group-hover:border-red-500/50 group-hover:text-red-600 dark:group-hover:text-red-400 text-zinc-700 dark:text-zinc-300 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-white group-hover:text-red-600 dark:group-hover:text-red-500 transition-colors">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $feature['body'] }}</p>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============================================================
    | LATEST BUILD
    ============================================================ --}}
    <section id="latest" class="pt-16 scroll-mt-24">

        <div class="mb-6 border-l-4 border-red-600 pl-4">
            <span class="block text-xs font-black uppercase tracking-widest text-red-600 dark:text-red-500">Current build</span>
            <h2 class="mt-1 text-2xl md:text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Latest APK</h2>
        </div>

        @if($latest)

            <article class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 shadow-md overflow-hidden">

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 px-6 py-5 border-b border-zinc-200 dark:border-zinc-800">

                    <div class="flex items-start gap-4">
                        <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded border border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 text-zinc-900 dark:text-white">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6.3 8h11.4a1 1 0 011 1v7a1 1 0 01-1 1h-1v3a1 1 0 11-2 0v-3h-5.4v3a1 1 0 11-2 0v-3h-1a1 1 0 01-1-1V9a1 1 0 011-1zM5 9.5a1 1 0 00-1 1v5a1 1 0 102 0v-5a1 1 0 00-1-1zm14 0a1 1 0 00-1 1v5a1 1 0 102 0v-5a1 1 0 00-1-1zM8.6 4.9l-.8-1.4a.3.3 0 01.5-.3l.8 1.4A5.7 5.7 0 0112 4c1 0 2 .2 2.9.6l.8-1.4a.3.3 0 01.5.3l-.8 1.4A5.5 5.5 0 0118 7H6a5.5 5.5 0 012.6-2.1z"/></svg>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-xl font-bold text-zinc-900 dark:text-white">
                                    Version {{ $latest->version }}
                                </h3>

                                <span class="rounded bg-red-600 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest text-white">Latest</span>

                                <span class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest text-zinc-700 dark:text-zinc-300">
                                    Android
                                </span>
                            </div>

                            <p class="mt-1 text-xs font-bold uppercase tracking-widest text-zinc-500 dark:text-zinc-400">
                                Released {{ $latest->released_at?->format('d M Y') ?? 'date not set' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 md:shrink-0">
                        @if($latest->download_url)
                            <a href="{{ $latest->download_url }}"
                               onclick="trackDownload({{ $latest->id }})"
                               target="{{ $latest->usesExternalLink() ? '_blank' : '_self' }}"
                               rel="noopener"
                               @unless($latest->usesExternalLink()) download @endunless
                               class="inline-flex items-center gap-2 rounded bg-red-600 hover:bg-red-500 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-red-900/25 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                Download APK
                            </a>
                        @else
                            <span class="rounded border border-dashed border-zinc-300 dark:border-zinc-700 px-4 py-2.5 text-sm font-bold text-zinc-400 dark:text-zinc-500">
                                No file
                            </span>
                        @endif
                    </div>
                </div>

                @if($latest->notes || $latest->requirements)
                    <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-zinc-200 dark:divide-zinc-800">

                        @if($latest->notes)
                            <div class="p-6">
                                <h4 class="text-[10px] font-black uppercase tracking-widest text-zinc-500 dark:text-zinc-400 mb-3">What changed</h4>
                                <div class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                                    {!! nl2br(e($latest->notes)) !!}
                                </div>
                            </div>
                        @endif

                        @if($latest->requirements)
                            <div class="p-6">
                                <h4 class="text-[10px] font-black uppercase tracking-widest text-zinc-500 dark:text-zinc-400 mb-3">Requirements</h4>
                                <div class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                                    {!! nl2br(e($latest->requirements)) !!}
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @if($latest->sha256)
                    <div class="border-t border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950/50 px-6 py-4"
                         x-data="{ copied: false }">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <span class="text-[10px] font-black uppercase tracking-widest text-zinc-500 dark:text-zinc-400 shrink-0">SHA-256</span>

                            <code class="flex-1 break-all rounded border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 px-3 py-2 text-[11px] font-mono text-zinc-700 dark:text-zinc-300">{{ $latest->sha256 }}</code>

                            <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $latest->sha256 }}'); copied = true; setTimeout(() => copied = false, 1800)"
                                    class="shrink-0 rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2 text-xs font-bold text-zinc-900 dark:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">
                                <span x-show="!copied">Copy</span>
                                <span x-show="copied" x-cloak class="text-red-600 dark:text-red-500">Copied</span>
                            </button>
                        </div>
                    </div>
                @endif
            </article>

        @else

            {{-- Empty state --}}
            <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-16 text-center shadow-md">
                <svg class="w-12 h-12 text-zinc-400 dark:text-zinc-600 mx-auto mb-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6.3 8h11.4a1 1 0 011 1v7a1 1 0 01-1 1h-1v3a1 1 0 11-2 0v-3h-5.4v3a1 1 0 11-2 0v-3h-1a1 1 0 01-1-1V9a1 1 0 011-1zM5 9.5a1 1 0 00-1 1v5a1 1 0 102 0v-5a1 1 0 00-1-1zm14 0a1 1 0 00-1 1v5a1 1 0 102 0v-5a1 1 0 00-1-1z"/></svg>
                <h2 class="text-xl font-bold text-zinc-900 dark:text-white mb-2">No APK Yet</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400 max-w-lg mx-auto leading-relaxed">
                    The Android build is still being prepared. An administrator can upload it from the
                    admin panel under <span class="font-bold text-zinc-900 dark:text-white">Releases</span>.
                </p>
            </div>

        @endif
    </section>

    {{-- ============================================================
    | VERSION HISTORY
    ============================================================ --}}
    @if($history->count())

        <section id="history" class="pt-16 scroll-mt-24">

            <div class="mb-6 border-l-4 border-red-600 pl-4">
                <span class="block text-xs font-black uppercase tracking-widest text-red-600 dark:text-red-500">Changelog</span>
                <h2 class="mt-1 text-2xl md:text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Version History</h2>
            </div>

            <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 shadow-md">

                @foreach($history as $release)
                    <div class="border-b border-zinc-200 dark:border-zinc-800 last:border-0 px-6 py-5 hover:bg-zinc-100/80 dark:hover:bg-zinc-800/50 transition-colors">

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">

                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-zinc-900 dark:text-white">Version {{ $release->version }}</h3>
                                    <span class="text-[10px] font-bold uppercase tracking-widest text-zinc-500 dark:text-zinc-400">
                                        Released {{ $release->released_at?->format('d M Y') ?? 'date not set' }}
                                    </span>
                                </div>

                                @if($release->notes)
                                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400 max-w-3xl">
                                        {{ \Illuminate\Support\Str::limit($release->notes, 160) }}
                                    </p>
                                @endif
                            </div>

                            @if($release->download_url)
                                <a href="{{ $release->download_url }}"
                                   onclick="trackDownload({{ $release->id }})"
                                   target="{{ $release->usesExternalLink() ? '_blank' : '_self' }}"
                                   rel="noopener"
                                   @unless($release->usesExternalLink()) download @endunless
                                   class="shrink-0 inline-flex items-center justify-center gap-2 rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 px-4 py-2 text-xs font-bold uppercase tracking-widest text-zinc-900 dark:text-white hover:bg-red-600 hover:border-red-500 hover:text-white transition">
                                    Get APK
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l4-4m-4 4l-4-4"/></svg>
                                </a>
                            @else
                                <span class="shrink-0 text-xs font-bold uppercase tracking-widest text-zinc-400 dark:text-zinc-500">No file</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

    @endif

    {{-- ============================================================
    | HOW TO INSTALL
    ============================================================ --}}
    <section class="pt-16">

        <div class="mb-6 border-l-4 border-red-600 pl-4">
            <span class="block text-xs font-black uppercase tracking-widest text-red-600 dark:text-red-500">Quick start</span>
            <h2 class="mt-1 text-2xl md:text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Install on Android</h2>
            <p class="mt-3 max-w-3xl text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                The app is not on the Play Store. The APK comes from our GitHub Releases page.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

            @php
                $steps = [
                    ['title' => 'Allow unknown apps', 'body' => 'Open Settings, then Apps, then Special access. Allow your browser to install unknown apps.'],
                    ['title' => 'Download the APK', 'body' => 'Tap Download APK above. Wait until the file finishes, then open it from your notifications.'],
                    ['title' => 'Confirm install', 'body' => 'Tap Install and wait a few seconds. Play Protect may ask for confirmation.'],
                    ['title' => 'Sign in once', 'body' => 'Log in to pull your bookmarks and quiz history from your account.'],
                ];
            @endphp

            @foreach($steps as $index => $step)
                <div class="relative rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-6 shadow-md">
                    <span class="absolute -top-4 left-6 flex h-8 w-8 items-center justify-center rounded bg-red-600 text-sm font-black text-white shadow-md shadow-red-900/30">
                        {{ $index + 1 }}
                    </span>
                    <h3 class="mt-3 text-base font-bold text-zinc-900 dark:text-white">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $step['body'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============================================================
    | FAQ
    ============================================================ --}}
    <section class="pt-16 pb-4" x-data="{ open: null }">

        <div class="mb-6 border-l-4 border-red-600 pl-4">
            <span class="block text-xs font-black uppercase tracking-widest text-red-600 dark:text-red-500">Help</span>
            <h2 class="mt-1 text-2xl md:text-3xl font-black tracking-tight text-zinc-900 dark:text-white">Common Questions</h2>
        </div>

        @php
            $faqs = [
                [
                    'q' => 'Why is there no Play Store link?',
                    'a' => 'This is a fan project. The APK is published directly from this page so updates arrive fast and no store review is needed.',
                ],
                [
                    'q' => 'Is the APK safe to install?',
                    'a' => 'Yes. Each build shows a SHA-256 value. Compare it with the file on your phone before you install. A mismatch means the file was changed or damaged.',
                ],
                [
                    'q' => 'Which Android version do I need?',
                    'a' => 'See the Requirements box on the latest build above. It lists the Android version and other needs for that build.',
                ],
                [
                    'q' => 'How do I update the app?',
                    'a' => 'Download the newest APK and install it over the old version. Your bookmarks and quiz history come back when you sign in.',
                ],
            ];
        @endphp

        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 shadow-md divide-y divide-zinc-200 dark:divide-zinc-800">
            @foreach($faqs as $index => $faq)
                <div>
                    <button type="button"
                            @click="open = open === {{ $index }} ? null : {{ $index }}"
                            class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left hover:bg-zinc-100/80 dark:hover:bg-zinc-800/60 transition-colors">
                        <span class="text-base font-bold text-zinc-900 dark:text-white">{{ $faq['q'] }}</span>
                        <svg class="w-5 h-5 shrink-0 text-red-600 dark:text-red-500 transition-transform duration-200"
                             :class="open === {{ $index }} ? 'rotate-180' : ''"
                             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </button>
                    <div x-show="open === {{ $index }}" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="px-6 pb-5">
                        <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $faq['a'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

</div>

</div>

{{-- Download counter. The APK is served by Nginx, so this call stays small. --}}
<script>
    function trackDownload(id) {
        try {
            fetch('/downloads/' + id + '/track', {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            }).catch(function () {});
        } catch (error) {}
    }
</script>

@endsection
