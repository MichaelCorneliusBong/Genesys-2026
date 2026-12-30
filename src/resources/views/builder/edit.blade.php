@extends('layouts.app')
@section('title', $deck ? 'Edit Deck' : 'Build a New Deck')

@section('content')

@php
    $inputClass = 'w-full rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-3 text-sm text-zinc-900 dark:text-white placeholder:text-zinc-500 outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 transition-all';
    $labelClass = 'block text-[10px] font-black text-zinc-500 uppercase tracking-widest mb-2';
    $copySource = $copySource ?? null;
    $currentArchetype = old('archetype_id', $deck->archetype_id ?? $copySource?->archetype_id ?? '');
    $currentDifficulty = old('difficulty', $deck->difficulty ?? $copySource?->difficulty ?? 'beginner');
    $archetypeOptions = $archetypes->map(fn ($archetype) => ['value' => (string) $archetype->id, 'label' => $archetype->name])->values()->all();
    $difficultyOptions = [
        ['value' => 'beginner', 'label' => 'Beginner'],
        ['value' => 'intermediate', 'label' => 'Intermediate'],
        ['value' => 'advanced', 'label' => 'Advanced'],
    ];
@endphp

<script>
    window.deckBuilderConfig = {
        cards: @js($initialCards),
        cardsUrl: @js(route('builder.cards')),
        importUrl: @js(route('builder.import')),
        csrfToken: @js(csrf_token()),
        ydke: @js($ydke),
    };
</script>

<div
    x-data="deckBuilder(window.deckBuilderConfig)"
    class="max-w-7xl mx-auto px-4 sm:px-6 py-12"
>

    <div class="mb-8">
        <a href="{{ route('builder.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white transition-colors mb-6 uppercase tracking-widest">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16l-4-4m0 0l4-4m-4 4h18"/></svg>
            Back to My Decks
        </a>

        <div class="border-l-4 border-red-600 pl-4">
            <span class="text-xs font-black text-red-600 dark:text-red-500 uppercase tracking-widest block mb-2">
                Deck Builder
            </span>
            <h1 class="text-4xl md:text-5xl font-black text-zinc-900 dark:text-white tracking-tight">
                {{ $deck ? 'Edit Deck' : 'Build a New Deck' }}
            </h1>
            <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">
                Add cards, track Genesys Points, and check the Main, Extra, and Side Deck limits before saving.
            </p>
        </div>
    </div>

    @if($copySource)
        <div class="mb-6 rounded-md border border-emerald-300 dark:border-emerald-700/50 bg-emerald-50 dark:bg-emerald-950/30 px-5 py-4 shadow-md">
            <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300">
                Copied from <span class="font-black">{{ $copySource->name }}</span>. Review the deck below, then save it to your account.
            </p>
        </div>
    @endif

    @if($deck)
        @php
            $statusClass = match ($deck->approval_status) {
                'approved' => 'bg-green-50 dark:bg-green-950/30 border-green-300 dark:border-green-700/50 text-green-700 dark:text-green-400',
                'pending' => 'bg-amber-50 dark:bg-amber-950/30 border-amber-300 dark:border-amber-700/50 text-amber-700 dark:text-amber-400',
                'rejected' => 'bg-red-50 dark:bg-red-950/30 border-red-300 dark:border-red-700/50 text-red-600 dark:text-red-400',
                default => 'bg-zinc-100 dark:bg-zinc-800 border-zinc-300 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400',
            };
        @endphp
        <div class="mb-6 rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-5 shadow-md">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <label class="{{ $labelClass }}">Deck Status</label>
                    <span class="inline-flex rounded border px-2.5 py-1 text-xs font-bold uppercase tracking-widest {{ $statusClass }}">
                        {{ $deck->status_label }}
                    </span>
                    <p class="mt-2 text-xs font-bold text-zinc-500">
                        @if($deck->approval_status === 'approved')
                            This deck is public and can be viewed, shared, and bookmarked.
                        @elseif($deck->approval_status === 'pending')
                            This deck is waiting for admin approval. Editing it will make it private again.
                        @elseif($deck->approval_status === 'rejected')
                            This deck was rejected by an admin. Update it, then publish it again.
                        @else
                            This deck is private. Only you can see it until you publish it and an admin approves it.
                        @endif
                    </p>
                </div>

                @if(in_array($deck->approval_status, ['private', 'rejected'], true))
                    <form method="POST" action="{{ route('builder.publish', $deck) }}">
                        @csrf
                        <button type="submit" class="rounded-md bg-green-600 hover:bg-green-500 px-6 py-3 text-sm font-black text-white shadow-lg shadow-green-900/15 dark:shadow-green-950/30 transition-colors">
                            {{ $deck->approval_status === 'rejected' ? 'Publish Again' : 'Publish Deck' }}
                        </button>
                    </form>
                @endif
            </div>

            @if($deck->approval_status === 'approved')
                <div class="mt-5">
                    <label class="{{ $labelClass }}">Share Link</label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input
                            id="share-link"
                            type="text"
                            readonly
                            value="{{ route('decks.show', $deck) }}"
                            class="{{ $inputClass }} sm:flex-1"
                        >
                        <button
                            type="button"
                            x-on:click="copyShare"
                            class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-5 py-3 text-sm font-bold text-zinc-900 dark:text-white transition-colors"
                        >
                            <span x-text="shareCopied ? 'Copied !' : 'Copy Link'">Copy Link</span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <a href="{{ route('decks.show', $deck) }}" class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-5 py-3 text-center text-sm font-bold text-zinc-900 dark:text-white transition-colors">
                    View Deck
                </a>
                <a href="{{ route('decks.ydk', $deck) }}" class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-5 py-3 text-center text-sm font-bold text-zinc-900 dark:text-white transition-colors">
                    Download .YDK
                </a>
                <button
                    type="button"
                    x-on:click="copyYdke"
                    class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-5 py-3 text-sm font-bold text-zinc-900 dark:text-white transition-colors"
                >
                    <span x-text="ydkeCopied ? 'Copied !' : 'Copy YDKE'">Copy YDKE</span>
                </button>
            </div>
        </div>
    @endif

    <div class="mb-6 rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-5 shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-black text-zinc-900 dark:text-white uppercase tracking-tight">Import .YDK/YDKE</h2>
            </div>
            <label class="inline-flex cursor-pointer items-center justify-center rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-4 py-2 text-xs font-bold text-zinc-900 dark:text-white transition-colors">
                Load .YDK File
                <input type="file" accept=".ydk,text/plain" class="hidden" x-on:change="loadYdkFile($event)">
            </label>
        </div>
        <textarea
            x-model="importPayload"
            x-init="$nextTick(() => autoGrow($el)); $watch('importPayload', () => $nextTick(() => autoGrow($el)))"
            x-on:input="autoGrow($el)"
            rows="3"
            class="{{ $inputClass }} mt-4 font-mono text-xs resize-none overflow-hidden"
        ></textarea>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <button
                type="button"
                x-on:click="importDeck()"
                :disabled="importing"
                class="rounded-md bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 hover:bg-zinc-700 dark:hover:bg-zinc-200 disabled:opacity-40 disabled:cursor-not-allowed px-5 py-2.5 text-xs font-black transition-colors"
            >
                <span x-text="importing ? 'Importing...' : 'Import Into Builder'">Import Into Builder</span>
            </button>
            <span
                x-show="importMessage"
                x-cloak
                class="text-xs font-bold"
                :class="importError ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400'"
                x-text="importMessage"
            ></span>
        </div>
    </div>

    <form
        method="POST"
        action="{{ $deck ? route('builder.update', $deck) : route('builder.store') }}"
        class="space-y-6"
    >
        @csrf
        @if($deck)
            @method('PUT')
        @endif

        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-6 shadow-md">
            <div class="grid md:grid-cols-3 gap-5">
                <div>
                    <label class="{{ $labelClass }}">Deck Name</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $deck->name ?? ($copySource ? $copySource->name . ' (Copy)' : '')) }}"
                        placeholder="Enter deck name..."
                        required
                        class="{{ $inputClass }}"
                    >
                </div>

                <div>
                    <label class="{{ $labelClass }}">Archetype</label>
                    <div
                        class="relative"
                        x-data="uiSelect({ value: @js((string) $currentArchetype), options: @js($archetypeOptions), placeholder: 'Select Archetype' })"
                        x-on:click.outside="open = false"
                        x-on:keydown.escape="open = false"
                    >
                        <input type="hidden" name="archetype_id" :value="value">
                        <button
                            type="button"
                            x-on:click="open = !open"
                            class="{{ $inputClass }} flex cursor-pointer items-center justify-between gap-3 text-left"
                            :class="open ? 'border-red-500 ring-1 ring-red-500' : ''"
                        >
                            <span x-text="label" :class="value ? '' : 'text-zinc-500'"></span>
                            <svg class="h-4 w-4 shrink-0 text-zinc-500 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak class="absolute z-30 mt-2 max-h-60 w-full overflow-y-auto rounded-md border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-1 shadow-lg">
                            <template x-for="option in options" :key="option.value">
                                <button
                                    type="button"
                                    x-on:click="choose(option.value)"
                                    class="block w-full rounded px-3 py-2 text-left text-sm font-bold transition-colors"
                                    :class="option.value === value ? 'bg-red-600 text-white' : 'text-zinc-800 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    x-text="option.label"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Difficulty</label>
                    <div
                        class="relative"
                        x-data="uiSelect({ value: @js((string) $currentDifficulty), options: @js($difficultyOptions), placeholder: 'Select Difficulty' })"
                        x-on:click.outside="open = false"
                        x-on:keydown.escape="open = false"
                    >
                        <input type="hidden" name="difficulty" :value="value">
                        <button
                            type="button"
                            x-on:click="open = !open"
                            class="{{ $inputClass }} flex cursor-pointer items-center justify-between gap-3 text-left"
                            :class="open ? 'border-red-500 ring-1 ring-red-500' : ''"
                        >
                            <span x-text="label" :class="value ? '' : 'text-zinc-500'"></span>
                            <svg class="h-4 w-4 shrink-0 text-zinc-500 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak class="absolute z-30 mt-2 w-full overflow-hidden rounded-md border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-1 shadow-lg">
                            <template x-for="option in options" :key="option.value">
                                <button
                                    type="button"
                                    x-on:click="choose(option.value)"
                                    class="block w-full rounded px-3 py-2 text-left text-sm font-bold transition-colors"
                                    :class="option.value === value ? 'bg-red-600 text-white' : 'text-zinc-800 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    x-text="option.label"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-3">
                    <label class="{{ $labelClass }}">Description</label>
                    <textarea
                        name="description"
                        x-init="$nextTick(() => autoGrow($el))"
                        x-on:input="autoGrow($el)"
                        rows="3"
                        class="{{ $inputClass }} resize-none overflow-hidden"
                    >{{ old('description', $deck->description ?? $copySource?->description ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <template x-for="(entry, index) in entries" :key="`input-${entry.key}`">
            <div class="hidden">
                <input type="hidden" :name="`cards[${index}][card_id]`" :value="entry.card_id">
                <input type="hidden" :name="`cards[${index}][card_role]`" :value="entry.card_role">
                <input type="hidden" :name="`cards[${index}][quantity]`" :value="entry.quantity">
            </div>
        </template>

        <div class="grid lg:grid-cols-12 gap-6 items-start">

            <div class="lg:col-span-4">
                <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-5 shadow-md lg:sticky lg:top-24">
                    <h2 class="text-lg font-black text-zinc-900 dark:text-white uppercase tracking-tight mb-4">
                        Card Search
                    </h2>

                    <div class="relative">
                        <input
                            type="text"
                            x-model="search"
                            x-on:input.debounce.300ms="searchCards"
                            x-on:keydown.enter.prevent="searchCards"
                            placeholder="Search by card name..."
                            class="{{ $inputClass }} pr-12"
                        >
                        <svg class="absolute right-4 top-1/2 -translate-y-1/2 w-4 h-4 text-zinc-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </div>

                    <div x-show="notice" x-cloak class="mt-3 rounded border border-red-300 dark:border-red-700/50 bg-red-50 dark:bg-red-950/30 px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400" x-text="notice"></div>

                    <div class="mt-4 space-y-2 max-h-[560px] overflow-y-auto pr-1">
                        <template x-if="loading">
                            <p class="text-sm font-bold text-zinc-500">Searching...</p>
                        </template>

                        <template x-if="!loading && results.length === 0">
                            <p class="text-sm font-bold text-zinc-500">No cards found.</p>
                        </template>

                        <template x-for="card in results" :key="card.id">
                            <div class="flex items-center gap-3 rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2">
                                <img :src="card.image_path" :alt="card.name" class="w-10 h-14 object-cover rounded shrink-0" loading="lazy">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-zinc-900 dark:text-white truncate" x-text="card.name"></p>
                                    <p class="text-[10px] font-bold text-zinc-500 truncate" x-text="card.type || 'Unknown Type'"></p>
                                    <p class="text-[10px] font-black text-red-600 dark:text-red-400" x-text="`${card.genesys_points} GP`"></p>
                                </div>
                                <button
                                    type="button"
                                    x-on:click="addCard(card)"
                                    :disabled="copies(card.id) >= 3"
                                    class="rounded bg-red-600 hover:bg-red-500 disabled:opacity-40 disabled:cursor-not-allowed px-2.5 py-1.5 text-xs font-black text-white transition-colors shrink-0"
                                >
                                    Add
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-8 space-y-5">

                <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-5 shadow-md">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-3">
                            <p class="text-[10px] font-black text-zinc-500 uppercase tracking-widest mb-1">Main Deck</p>
                            <p class="text-xl font-black text-zinc-900 dark:text-white">
                                <span x-text="mainCount">0</span>
                                <span class="text-xs font-bold text-zinc-500"> / 40-60</span>
                            </p>
                        </div>
                        <div class="rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-3">
                            <p class="text-[10px] font-black text-zinc-500 uppercase tracking-widest mb-1">Extra Deck</p>
                            <p class="text-xl font-black text-zinc-900 dark:text-white">
                                <span x-text="extraCount">0</span>
                                <span class="text-xs font-bold text-zinc-500"> / 15</span>
                            </p>
                        </div>
                        <div class="rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-3">
                            <p class="text-[10px] font-black text-zinc-500 uppercase tracking-widest mb-1">Side Deck</p>
                            <p class="text-xl font-black text-zinc-900 dark:text-white">
                                <span x-text="sideCount">0</span>
                                <span class="text-xs font-bold text-zinc-500"> / 15</span>
                            </p>
                        </div>
                        <div class="rounded border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-950/20 p-3">
                            <p class="text-[10px] font-black text-red-600/70 dark:text-red-500/70 uppercase tracking-widest mb-1">Total GP</p>
                            <p class="text-xl font-black text-red-600 dark:text-red-400">
                                <span x-text="totalGp">0</span>
                                <span class="text-xs font-bold text-red-600/60 dark:text-red-500/50"> / 100</span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div x-show="isValid" x-cloak class="flex items-center gap-2 rounded border border-green-300 dark:border-green-700/50 bg-green-50 dark:bg-green-950/30 px-3 py-2 text-sm font-bold text-green-700 dark:text-green-400">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Deck is valid and meets the Genesys deck limits.
                        </div>

                        <div x-show="!isValid" x-cloak class="rounded border border-amber-300 dark:border-amber-700/50 bg-amber-50 dark:bg-amber-950/30 px-3 py-2 text-sm text-amber-800 dark:text-amber-300">
                            <p class="font-black uppercase tracking-widest text-[10px] mb-1">Deck Validation</p>
                            <ul class="space-y-1 list-disc list-inside font-medium">
                                <template x-for="issue in issues" :key="issue">
                                    <li x-text="issue"></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>

                <template x-for="section in sections" :key="section.key">
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-5 shadow-md">
                        <div class="flex items-center justify-between gap-3 border-b border-zinc-200 dark:border-zinc-800 pb-3 mb-4">
                            <h2 class="text-xl font-black text-zinc-900 dark:text-white uppercase tracking-tight" x-text="section.label"></h2>
                            <span class="rounded bg-zinc-100 dark:bg-zinc-800 px-2.5 py-1 text-xs font-bold text-zinc-600 dark:text-zinc-400">
                                <span x-text="countRole(section.key)"></span>
                                <span x-text="section.limit"></span>
                            </span>
                        </div>

                        <template x-if="entriesFor(section.key).length === 0">
                            <p class="text-sm font-bold text-zinc-500">No cards in this section.</p>
                        </template>

                        <div class="space-y-2">
                            <template x-for="entry in entriesFor(section.key)" :key="entry.key">
                                <div class="flex flex-wrap items-center gap-3 rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-3">
                                    <img :src="entry.image_path" :alt="entry.name" class="w-10 h-14 object-cover rounded shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-zinc-900 dark:text-white truncate" x-text="entry.name"></p>
                                        <p class="text-[10px] font-bold text-zinc-500">
                                            <span x-text="`${entry.genesys_points} GP each`"></span>
                                            <span> - </span>
                                            <span class="text-red-600 dark:text-red-400" x-text="`${entry.genesys_points * entry.quantity} GP total`"></span>
                                        </p>
                                    </div>

                                    <select
                                        x-on:change="changeRole(entry, $event.target.value)"
                                        class="rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-2 py-1.5 text-xs font-bold text-zinc-800 dark:text-zinc-200 outline-none focus:border-red-500"
                                    >
                                        <option value="main" :selected="entry.card_role === 'main'">Main</option>
                                        <option value="extra" :selected="entry.card_role === 'extra'">Extra</option>
                                        <option value="side" :selected="entry.card_role === 'side'">Side</option>
                                    </select>

                                    <div class="flex items-center gap-1">
                                        <button type="button" x-on:click="decrement(entry)" class="w-7 h-7 rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm font-black text-zinc-900 dark:text-white hover:border-red-500 hover:text-red-600 transition-colors">
                                            -
                                        </button>
                                        <span class="w-7 text-center text-sm font-black text-zinc-900 dark:text-white" x-text="entry.quantity"></span>
                                        <button type="button" x-on:click="increment(entry)" class="w-7 h-7 rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm font-black text-zinc-900 dark:text-white hover:border-red-500 hover:text-red-600 transition-colors">
                                            +
                                        </button>
                                    </div>

                                    <button type="button" x-on:click="remove(entry)" title="Remove card" class="rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-1.5 text-zinc-500 hover:text-red-600 hover:border-red-500 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs font-bold text-zinc-500">
                        Max 3 copies per card across all sections. Total GP includes Main, Extra, and Side Deck.
                    </p>
                    <button
                        type="submit"
                        :disabled="!isValid"
                        class="rounded-md bg-red-600 hover:bg-red-500 disabled:opacity-40 disabled:cursor-not-allowed px-8 py-3 text-sm font-black text-white shadow-lg shadow-red-900/15 dark:shadow-red-950/30 transition-colors"
                    >
                        {{ $deck ? 'Update Deck' : 'Save Deck' }}
                    </button>
                </div>

            </div>

        </div>
    </form>

</div>

@endsection
