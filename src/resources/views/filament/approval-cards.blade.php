@php
    $deck = $getRecord()->loadMissing(['cards', 'user', 'archetype']);
    $groups = [
        'Main Deck' => $deck->cards->where('pivot.card_role', 'main'),
        'Extra Deck' => $deck->cards->where('pivot.card_role', 'extra'),
        'Side Deck' => $deck->cards->where('pivot.card_role', 'side'),
    ];
@endphp

<div class="space-y-5">
    @foreach($groups as $label => $cards)
        <div>
            <div class="mb-2 flex items-center justify-between gap-3 border-b border-gray-200 pb-2 dark:border-white/10">
                <h3 class="text-sm font-bold text-gray-950 dark:text-white">{{ $label }}</h3>
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400">{{ $cards->sum('pivot.quantity') }} cards</span>
            </div>

            @if($cards->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No cards in this section.</p>
            @else
                <div class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach($cards->sortBy('name') as $card)
                        <div class="flex items-center justify-between gap-3 py-2">
                            <div class="flex min-w-0 items-center gap-3">
                                <img src="{{ $card->image_path }}" alt="{{ $card->name }}" loading="lazy" decoding="async" class="h-12 w-9 shrink-0 rounded object-cover">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $card->name }}</p>
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ $card->type ?: 'Unknown Type' }} - {{ $card->genesys_points }} GP each
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded bg-gray-100 px-2.5 py-1 text-xs font-bold text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                {{ $card->pivot->quantity }}x
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>
