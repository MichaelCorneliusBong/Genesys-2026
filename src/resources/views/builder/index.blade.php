@extends('layouts.app')
@section('title', 'My Decks')

@section('content')

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
        <div class="border-l-4 border-red-600 pl-4">
            <span class="text-xs font-black text-red-600 dark:text-red-500 uppercase tracking-widest block mb-2">
                Deck Builder
            </span>
            <h1 class="text-4xl md:text-5xl font-black text-zinc-900 dark:text-white tracking-tight">
                My Decks
            </h1>
            <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">
                Build, save, and share your own Genesys decks.
            </p>
        </div>

        <a href="{{ route('builder.create') }}" class="inline-flex items-center justify-center gap-2 rounded-md bg-red-600 hover:bg-red-500 px-6 py-3 text-sm font-black text-white shadow-lg shadow-red-900/15 dark:shadow-red-950/30 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New Deck
        </a>
    </div>

    @if($decks->isEmpty())
        <div class="rounded-md border border-dashed border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900/50 p-12 text-center shadow-md">
            <h2 class="text-xl font-black text-zinc-900 dark:text-white mb-2">No Decks Yet</h2>
            <p class="text-sm font-bold text-zinc-500 mb-6">Create your first deck to get started.</p>
            <a href="{{ route('builder.create') }}" class="inline-flex items-center gap-2 rounded-md bg-red-600 hover:bg-red-500 px-6 py-3 text-sm font-black text-white transition-colors">
                Build a Deck
            </a>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach($decks as $deck)
                @php
                    $mainCount = $deck->cards->where('pivot.card_role', 'main')->sum('pivot.quantity');
                    $extraCount = $deck->cards->where('pivot.card_role', 'extra')->sum('pivot.quantity');
                    $sideCount = $deck->cards->where('pivot.card_role', 'side')->sum('pivot.quantity');
                    $statusClass = match ($deck->approval_status) {
                        'approved' => 'bg-green-50 dark:bg-green-950/30 border-green-300 dark:border-green-700/50 text-green-700 dark:text-green-400',
                        'pending' => 'bg-amber-50 dark:bg-amber-950/30 border-amber-300 dark:border-amber-700/50 text-amber-700 dark:text-amber-400',
                        'rejected' => 'bg-red-50 dark:bg-red-950/30 border-red-300 dark:border-red-700/50 text-red-600 dark:text-red-400',
                        default => 'bg-zinc-100 dark:bg-zinc-800 border-zinc-300 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400',
                    };
                @endphp
                <div class="flex flex-col rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-5 shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-zinc-100 dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 px-2 py-0.5 text-[10px] font-bold text-zinc-700 dark:text-zinc-300 uppercase tracking-widest">
                                    {{ $deck->archetype?->name ?? 'No Archetype' }}
                                </span>
                                <span class="rounded border px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest {{ $statusClass }}">
                                    {{ $deck->status_label }}
                                </span>
                            </div>
                            <h2 class="mt-3 text-xl font-black text-zinc-900 dark:text-white truncate">{{ $deck->name }}</h2>
                            <p class="mt-1 text-xs font-bold text-zinc-500">By {{ $deck->author ?: auth()->user()->name }}</p>
                        </div>
                        <span class="rounded bg-zinc-100 dark:bg-zinc-800 px-2 py-1 text-[10px] font-bold text-zinc-600 dark:text-zinc-400 uppercase tracking-widest">
                            {{ ucfirst($deck->difficulty) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-4 gap-2 mt-5">
                        <div class="rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2.5">
                            <p class="text-[9px] font-black text-zinc-500 uppercase tracking-widest">Main</p>
                            <p class="text-lg font-black text-zinc-900 dark:text-white">{{ $mainCount }}</p>
                        </div>
                        <div class="rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2.5">
                            <p class="text-[9px] font-black text-zinc-500 uppercase tracking-widest">Extra</p>
                            <p class="text-lg font-black text-zinc-900 dark:text-white">{{ $extraCount }}</p>
                        </div>
                        <div class="rounded border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2.5">
                            <p class="text-[9px] font-black text-zinc-500 uppercase tracking-widest">Side</p>
                            <p class="text-lg font-black text-zinc-900 dark:text-white">{{ $sideCount }}</p>
                        </div>
                        <div class="rounded border border-red-200 dark:border-red-900/30 bg-red-50 dark:bg-red-950/20 p-2.5">
                            <p class="text-[9px] font-black text-red-600/70 dark:text-red-500/70 uppercase tracking-widest">GP</p>
                            <p class="text-lg font-black text-red-600 dark:text-red-400">{{ $deck->total_genesys_points }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <a href="{{ route('builder.edit', $deck) }}" class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-3 py-2 text-xs font-bold text-zinc-900 dark:text-white transition-colors">
                            Edit
                        </a>
                        <a href="{{ route('decks.show', $deck) }}" class="rounded border border-zinc-300 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 px-3 py-2 text-xs font-bold text-zinc-900 dark:text-white transition-colors">
                            View Deck
                        </a>
                        @if(in_array($deck->approval_status, ['private', 'rejected'], true))
                            <form method="POST" action="{{ route('builder.publish', $deck) }}">
                                @csrf
                                <button type="submit" class="rounded border border-green-300 dark:border-green-800 bg-green-50 dark:bg-green-950/30 hover:bg-green-100 dark:hover:bg-green-950/50 px-3 py-2 text-xs font-bold text-green-700 dark:text-green-400 transition-colors">
                                    {{ $deck->approval_status === 'rejected' ? 'Publish Again' : 'Publish' }}
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('builder.destroy', $deck) }}" class="ml-auto" onsubmit="return confirm('Delete this deck ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/30 hover:bg-red-100 dark:hover:bg-red-950/50 px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400 transition-colors">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>

@endsection
