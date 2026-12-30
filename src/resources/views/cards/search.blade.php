@extends('layouts.app')
@section('title', 'Search Cards')

@section('content')

@php
    $selectClass = 'w-full rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2.5 text-sm font-bold text-zinc-800 dark:text-zinc-200 outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 transition-all';

    $filterKeys = ['q', 'type', 'attribute', 'level', 'gp_min', 'gp_max', 'sort'];
    $activeFilters = collect($filterKeys)->filter(fn ($key) => request()->filled($key));

    $typeOptions = collect([['value' => '', 'label' => 'All Types']])
        ->merge(collect($types)->map(fn ($type) => ['value' => (string) $type, 'label' => (string) $type]))
        ->values()->all();
    $attributeOptions = collect([['value' => '', 'label' => 'All Attributes']])
        ->merge(collect($attributes)->map(fn ($attribute) => ['value' => (string) $attribute, 'label' => (string) $attribute]))
        ->values()->all();
    $levelOptions = collect([['value' => '', 'label' => 'Any Level / Rank']])
        ->merge(collect($levels)->map(fn ($level) => ['value' => (string) $level, 'label' => 'Level / Rank ' . $level]))
        ->values()->all();
    $sortOptions = [
        ['value' => '', 'label' => 'Sort : Type'],
        ['value' => 'name_asc', 'label' => 'Sort : Name A-Z'],
        ['value' => 'name_desc', 'label' => 'Sort : Name Z-A'],
        ['value' => 'gp_desc', 'label' => 'Sort : Highest GP'],
        ['value' => 'gp_asc', 'label' => 'Sort : Lowest GP'],
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">

    {{-- Header --}}
    <div class="mb-10 border-l-4 border-red-600 pl-4">
        <span class="text-xs font-black text-red-600 dark:text-red-500 uppercase tracking-widest block mb-2">
            Card Database
        </span>
        <h1 class="text-4xl md:text-5xl font-black text-zinc-900 dark:text-white tracking-tight">
            Search Cards
        </h1>
        <p class="mt-4 text-zinc-700 dark:text-zinc-300 text-base">
            Browse every available card in the Genesys format database.
        </p>
    </div>

    {{-- Search & Filters --}}
    <form method="GET" action="{{ route('cards.search') }}" class="mb-8 space-y-3">

        <div class="relative max-w-2xl">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Search by card name..."
                class="w-full rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-3 text-zinc-900 dark:text-white placeholder:text-zinc-500 outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 transition-all">

            <button class="absolute right-1 top-1 bottom-1 rounded bg-red-600 hover:bg-red-500 px-4 text-white text-sm font-bold transition-all">
                Search
            </button>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">

            <x-ui-select name="type" :options="$typeOptions" :value="request('type', '')" :auto-submit="true" />

            <x-ui-select name="attribute" :options="$attributeOptions" :value="request('attribute', '')" :auto-submit="true" />

            <x-ui-select name="level" :options="$levelOptions" :value="request('level', '')" :auto-submit="true" />

            <input
                type="number"
                name="gp_min"
                min="0"
                value="{{ request('gp_min') }}"
                placeholder="Min GP"
                class="{{ $selectClass }}">

            <input
                type="number"
                name="gp_max"
                min="0"
                value="{{ request('gp_max') }}"
                placeholder="Max GP"
                class="{{ $selectClass }}">

            <x-ui-select name="sort" :options="$sortOptions" :value="request('sort', '')" :auto-submit="true" />

        </div>

        <div class="flex items-center gap-3">
            <button class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 px-4 py-2 text-xs font-black uppercase tracking-widest text-zinc-700 dark:text-zinc-300 hover:border-red-500 hover:text-red-600 dark:hover:text-red-400 transition-all">
                Apply Filters
            </button>

            @if($activeFilters->isNotEmpty())
                <a href="{{ route('cards.search') }}" class="text-xs font-black uppercase tracking-widest text-zinc-500 hover:text-red-600 dark:hover:text-red-400 transition-colors">
                    Reset
                </a>
            @endif
        </div>

    </form>

    {{-- Results Info --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6 text-xs uppercase tracking-widest font-bold">
        <p class="text-zinc-600 dark:text-zinc-400">
            Showing <span class="text-zinc-900 dark:text-white">{{ $cards->total() }}</span> results
        </p>
        @if($activeFilters->isNotEmpty())
            <span class="text-zinc-500">
                FILTERS : <span class="text-zinc-800 dark:text-zinc-200">{{ $activeFilters->count() }}</span> active
            </span>
        @endif
    </div>

    {{-- Card Grid (Tight Layout) --}}
    @if($cards->isEmpty())

        <div class="rounded-md border border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-900/40 p-12 text-center">
            <p class="text-sm font-bold text-zinc-700 dark:text-zinc-300">No cards match your filters.</p>
            <a href="{{ route('cards.search') }}" class="inline-block mt-3 text-xs font-black uppercase tracking-widest text-red-600 dark:text-red-400 hover:underline">
                Clear all filters
            </a>
        </div>

    @else

        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10 gap-2">
            @foreach($cards as $card)
                <div class="group relative">

                    {{-- Only GP Badge on Border --}}
                    <div class="absolute right-1 top-1 z-20">
                        <span class="rounded-sm bg-red-600/90 border border-red-700 px-1.5 py-0.5 text-[10px] font-black text-white shadow-md backdrop-blur-sm">
                            {{ $card->genesys_points }} GP
                        </span>
                    </div>

                    {{-- Card Image --}}
                    <a href="{{ route('cards.show', $card) }}">

                    <img
                        src="{{ $card->image_path }}"
                        title="{{ $card->name }}"
                        loading="lazy"
                        decoding="async"
                        class="w-full rounded border border-zinc-300 dark:border-zinc-700 group-hover:border-red-500 transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-red-900/20 dark:hover:shadow-red-950/50 cursor-pointer">
                    </a>
                </div>
            @endforeach
        </div>

    @endif

    {{-- Pagination --}}
    <div class="mt-12">
        {{ $cards->withQueryString()->links() }}
    </div>

</div>

@endsection
