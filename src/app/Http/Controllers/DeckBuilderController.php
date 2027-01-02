<?php

namespace App\Http\Controllers;

use App\Genesys\CardPool;
use App\Models\Archetype;
use App\Models\Card;
use App\Models\Deck;
use App\Services\DeckValidator;
use App\Services\YdkDeckExporter;
use App\Services\YdkDeckImporter;
use InvalidArgumentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeckBuilderController extends Controller
{
    public function index(Request $request): View
    {
        $decks = $request->user()
            ->decks()
            ->with(['archetype', 'cards'])
            ->latest()
            ->get();

        return view('builder.index', compact('decks'));
    }

    public function create(Request $request): View
    {
        return view('builder.edit', [
            'deck' => null,
            'archetypes' => Archetype::orderBy('name')->get(),
            'initialCards' => $this->initialCards(null),
            'ydke' => null,
            'copySource' => null,
        ]);
    }

    public function edit(Request $request, Deck $deck, YdkDeckExporter $exporter): View
    {
        $this->ensureOwner($request, $deck);

        $deck->load(['archetype', 'cards']);

        return view('builder.edit', [
            'deck' => $deck,
            'archetypes' => Archetype::orderBy('name')->get(),
            'initialCards' => $this->initialCards($deck),
            'ydke' => $exporter->toYdke($deck),
            'copySource' => null,
        ]);
    }

    public function copy(Request $request, Deck $deck): View
    {
        abort_unless($deck->canBeViewedBy($request->user()), 404);

        $deck->load(['archetype', 'cards']);

        return view('builder.edit', [
            'deck' => null,
            'archetypes' => Archetype::orderBy('name')->get(),
            'initialCards' => $this->initialCards(null, $deck),
            'ydke' => null,
            'copySource' => $deck,
        ]);
    }

    public function import(Request $request, YdkDeckImporter $importer): JsonResponse
    {
        $validated = $request->validate([
            'payload' => ['required', 'string', 'max:500000'],
        ]);

        try {
            $result = $importer->resolveEntries($validated['payload']);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        if (count($result['entries']) === 0) {
            return response()->json([
                'message' => 'No cards could be imported. Check the .YDK content or ydke:// link.',
                'missing_ids' => $result['missing_ids'],
            ], 422);
        }

        $cardCount = collect($result['entries'])->sum('quantity');
        $message = "Imported {$cardCount} cards into the builder.";

        if (count($result['missing_ids']) > 0) {
            $message .= ' Missing card IDs: ' . implode(', ', $result['missing_ids']) . '.';
        }

        return response()->json([
            'message' => $message,
            'entries' => $result['entries'],
            'missing_ids' => $result['missing_ids'],
        ]);
    }

    public function store(Request $request, DeckValidator $validator): RedirectResponse
    {
        $data = $this->validatedPayload($request, $validator);

        $deck = $this->persist(new Deck(), $request, $data);

        return redirect()
            ->route('builder.edit', $deck)
            ->with('success', 'Deck saved successfully.');
    }

    public function update(Request $request, Deck $deck, DeckValidator $validator): RedirectResponse
    {
        $this->ensureOwner($request, $deck);

        $data = $this->validatedPayload($request, $validator);

        $this->persist($deck, $request, $data);

        return redirect()
            ->route('builder.edit', $deck)
            ->with('success', 'Deck updated successfully.');
    }

    public function publish(Request $request, Deck $deck): RedirectResponse
    {
        $this->ensureOwner($request, $deck);

        abort_unless(
            in_array($deck->approval_status, [Deck::STATUS_PRIVATE, Deck::STATUS_REJECTED], true),
            403
        );

        $deck->update([
            'approval_status' => Deck::STATUS_PENDING,
            'submitted_at' => now(),
            'reviewed_at' => null,
        ]);

        return back()->with('success', 'Deck submitted for admin approval.');
    }

    public function destroy(Request $request, Deck $deck): RedirectResponse
    {
        $this->ensureOwner($request, $deck);

        $deck->delete();

        return redirect()
            ->route('builder.index')
            ->with('success', 'Deck deleted successfully.');
    }

    public function cards(Request $request): JsonResponse
    {
        $poolNames = array_map(
            fn (string $name) => mb_strtolower($name),
            CardPool::cards()
        );

        $query = Card::query()
            ->select([
                'id',
                'ygoprodeck_id',
                'name',
                'type',
                'attribute',
                'genesys_points',
                'local_image',
            ])
            ->whereRaw(
                'LOWER(name) IN (' . implode(',', array_fill(0, count($poolNames), '?')) . ')',
                $poolNames
            );

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . trim((string) $request->q) . '%');
        }

        $cards = $query
            ->orderBy('name')
            ->limit(24)
            ->get()
            ->map(fn (Card $card) => [
                'id' => $card->id,
                'ygoprodeck_id' => $card->ygoprodeck_id,
                'name' => $card->name,
                'type' => $card->type,
                'attribute' => $card->attribute,
                'genesys_points' => (int) $card->genesys_points,
                'image_path' => $card->image_path,
            ])
            ->values();

        return response()->json(['data' => $cards]);
    }

    protected function ensureOwner(Request $request, Deck $deck): void
    {
        abort_unless($deck->user_id !== null && $deck->user_id === $request->user()->id, 403);
    }

    protected function validatedPayload(Request $request, DeckValidator $validator): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'archetype_id' => ['required', 'integer', 'exists:archetypes,id'],
            'difficulty' => ['required', 'in:beginner,intermediate,advanced'],
            'description' => ['nullable', 'string'],
            'cards' => ['required', 'array', 'min:1'],
            'cards.*.card_id' => ['required', 'integer', 'exists:cards,id'],
            'cards.*.card_role' => ['required', 'in:main,extra,side'],
            'cards.*.quantity' => ['required', 'integer', 'min:1', 'max:3'],
        ]);

        $entries = $this->normalizeCards($validated['cards']);
        $cards = Card::query()
            ->whereIn('id', collect($entries)->pluck('card_id')->all())
            ->get()
            ->keyBy('id');

        $errors = $validator->errors($entries, $cards);

        if (count($errors) > 0) {
            throw ValidationException::withMessages(['cards' => $errors]);
        }

        $validated['cards'] = $entries;

        return $validated;
    }

    protected function normalizeCards(array $cards): array
    {
        $normalized = [];

        foreach ($cards as $row) {
            $cardId = (int) $row['card_id'];
            $role = (string) $row['card_role'];
            $key = $cardId . '|' . $role;

            if (! isset($normalized[$key])) {
                $normalized[$key] = [
                    'card_id' => $cardId,
                    'card_role' => $role,
                    'quantity' => 0,
                ];
            }

            $normalized[$key]['quantity'] += (int) $row['quantity'];
        }

        return array_values($normalized);
    }

    protected function persist(Deck $deck, Request $request, array $data): Deck
    {
        $wasPublic = $deck->exists && $deck->isPubliclyVisible();

        $deck = DB::transaction(function () use ($deck, $request, $data) {
            $creating = ! $deck->exists;

            $attributes = [
                'name' => $data['name'],
                'archetype_id' => $data['archetype_id'],
                'difficulty' => $data['difficulty'],
                'description' => $data['description'] ?? null,
                'author' => $request->user()->name,
                'user_id' => $request->user()->id,
                'approval_status' => Deck::STATUS_PRIVATE,
                'submitted_at' => null,
                'reviewed_at' => null,
            ];

            if ($creating) {
                $attributes['slug'] = $this->uniqueSlug($data['name']);
                $attributes['is_active'] = true;
            }

            $deck->fill($attributes);
            $deck->save();

            $deck->cards()->detach();

            foreach ($data['cards'] as $entry) {
                $deck->cards()->attach($entry['card_id'], [
                    'quantity' => $entry['quantity'],
                    'card_role' => $entry['card_role'],
                ]);
            }

            return $deck;
        });

        if ($wasPublic) {
            $deck->bookmarks()->delete();
        }

        return $deck;
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'deck';
        $slug = $base;
        $counter = 2;

        while (Deck::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    protected function initialCards(?Deck $deck, ?Deck $source = null): array
    {
        $oldCards = old('cards');

        if (is_array($oldCards)) {
            return $this->hydrateEntries($oldCards);
        }

        $source ??= $deck;

        if (! $source) {
            return [];
        }

        return $source->cards
            ->map(fn (Card $card) => [
                'card_id' => $card->id,
                'card_role' => $card->pivot->card_role,
                'quantity' => (int) $card->pivot->quantity,
                'name' => $card->name,
                'type' => $card->type,
                'genesys_points' => (int) $card->genesys_points,
                'image_path' => $card->image_path,
            ])
            ->values()
            ->all();
    }

    protected function hydrateEntries(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($row) => is_array($row)
            && isset($row['card_id'], $row['card_role'], $row['quantity'])));

        $cards = Card::query()
            ->whereIn('id', collect($rows)->pluck('card_id')->map(fn ($id) => (int) $id)->all())
            ->get()
            ->keyBy('id');

        return collect($rows)
            ->map(function (array $row) use ($cards) {
                $card = $cards->get((int) $row['card_id']);

                if (! $card) {
                    return null;
                }

                return [
                    'card_id' => $card->id,
                    'card_role' => in_array($row['card_role'], ['main', 'extra', 'side'], true)
                        ? $row['card_role']
                        : 'main',
                    'quantity' => max(1, (int) $row['quantity']),
                    'name' => $card->name,
                    'type' => $card->type,
                    'genesys_points' => (int) $card->genesys_points,
                    'image_path' => $card->image_path,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
