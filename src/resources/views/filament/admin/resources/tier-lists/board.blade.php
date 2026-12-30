<x-filament-panels::page>
    <div
        x-data="{
            dragging: null,
            drop(tier, event) {
                if (! this.dragging) {
                    return;
                }

                const itemId = this.dragging;
                this.dragging = null;

                const ids = Array.from(event.currentTarget.querySelectorAll('[data-item-id]'))
                    .map((el) => Number(el.dataset.itemId))
                    .filter((id) => id !== itemId);

                ids.push(itemId);

                $wire.moveItem(itemId, tier, ids);
            },
        }"
        class="grid grid-cols-1 gap-4 lg:grid-cols-4"
    >
        @php
            $tiers = [
                'S' => ['label' => 'S Tier', 'color' => 'border-rose-500', 'badge' => 'bg-rose-500/15 text-rose-400'],
                'A' => ['label' => 'A Tier', 'color' => 'border-amber-500', 'badge' => 'bg-amber-500/15 text-amber-400'],
                'B' => ['label' => 'B Tier', 'color' => 'border-emerald-500', 'badge' => 'bg-emerald-500/15 text-emerald-400'],
                'C' => ['label' => 'C Tier', 'color' => 'border-gray-500', 'badge' => 'bg-gray-500/15 text-gray-400'],
            ];
        @endphp

        @foreach ($tiers as $tier => $meta)
            <div
                class="flex min-h-64 flex-col gap-3 rounded-xl border-t-4 bg-gray-50 p-4 dark:bg-gray-900 {{ $meta['color'] }}"
                x-on:dragover.prevent
                x-on:drop.prevent="drop('{{ $tier }}', $event)"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $meta['label'] }}</h3>
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $meta['badge'] }}">
                        {{ $record->items->where('tier', $tier)->count() }}
                    </span>
                </div>

                <div class="flex flex-1 flex-col gap-2">
                    @forelse ($record->items->where('tier', $tier)->sortBy('position') as $item)
                        <div
                            wire:key="tier-item-{{ $item->id }}"
                            data-item-id="{{ $item->id }}"
                            draggable="true"
                            x-on:dragstart="dragging = {{ $item->id }}"
                            x-on:dragend="dragging = null"
                            class="flex cursor-move items-center gap-3 rounded-lg border border-gray-200 bg-white p-2 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                        >
                            @if ($item->featuredCard)
                                <img
                                    src="{{ $item->featuredCard->image_path }}"
                                    alt="{{ $item->featuredCard->name }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-10 w-10 rounded object-cover"
                                >
                            @else
                                <div class="flex h-10 w-10 items-center justify-center rounded bg-gray-100 text-xs text-gray-400 dark:bg-gray-700">
                                    N / A
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $item->archetype?->name ?? 'Unknown' }}
                                </p>
                                <p class="text-xs text-gray-500">Position #{{ $item->position }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-xs text-gray-400 dark:border-gray-700">
                            Drop an item here
                        </p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
