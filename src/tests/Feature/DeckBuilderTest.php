<?php

use App\Models\Archetype;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function makeBuilderUser(string $email = 'builder@example.com'): User
{
    return User::create([
        'name' => 'Builder User',
        'email' => $email,
        'password' => Hash::make('password123'),
        'email_verified_at' => now(),
    ]);
}

function makeBuilderArchetype(string $name = 'Blue-Eyes'): Archetype
{
    return Archetype::create([
        'name' => $name,
        'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
    ]);
}

function makeBuilderCard(string $name, int $points = 0, string $type = 'Effect Monster'): Card
{
    return Card::create([
        'ygoprodeck_id' => random_int(1000000, 999999999),
        'name' => $name,
        'type' => $type,
        'genesys_points' => $points,
    ]);
}

function makeBuilderCards(int $count, int $points = 0, string $type = 'Effect Monster', string $prefix = 'Builder Card'): array
{
    $cards = [];

    for ($i = 1; $i <= $count; $i++) {
        $cards[] = makeBuilderCard("{$prefix} {$i}", $points, $type);
    }

    return $cards;
}

function builderMainPayload(array $cards, int $quantity = 2): array
{
    return collect($cards)
        ->map(fn (Card $card) => [
            'card_id' => $card->id,
            'card_role' => 'main',
            'quantity' => $quantity,
        ])
        ->all();
}

test('guests cannot use deck builder or deck export', function () {
    $archetype = makeBuilderArchetype();
    $deck = Deck::create([
        'name' => 'Admin Deck',
        'slug' => 'admin-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'is_active' => true,
    ]);

    $this->get(route('builder.index'))->assertRedirect(route('login'));
    $this->get(route('builder.create'))->assertRedirect(route('login'));
    $this->get(route('decks.ydk', $deck))->assertRedirect(route('login'));

    $this->get(route('decks.show', $deck))
        ->assertOk()
        ->assertDontSee('Download .YDK')
        ->assertDontSee('Copy YDKE')
        ->assertDontSee('ydke://', false);
});

test('logged in users see download and copy buttons next to bookmark', function () {
    $user = makeBuilderUser();
    $archetype = makeBuilderArchetype();
    $card = makeBuilderCard('Blue-Eyes White Dragon', 0);
    $deck = Deck::create([
        'name' => 'Admin Deck',
        'slug' => 'admin-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'is_active' => true,
    ]);
    $deck->cards()->attach($card->id, ['quantity' => 3, 'card_role' => 'main']);

    $this->actingAs($user)
        ->get(route('decks.show', $deck))
        ->assertOk()
        ->assertSeeInOrder(['Bookmark Deck', 'Download .YDK', 'Copy YDKE'])
        ->assertSee('ydke://', false);
});

test('logged in user can save a valid deck and get share and export links', function () {
    $user = makeBuilderUser();
    $archetype = makeBuilderArchetype();
    $cards = makeBuilderCards(20, 0);
    $payload = builderMainPayload($cards, 2);

    $response = $this->actingAs($user)->post(route('builder.store'), [
        'name' => 'My First Deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'description' => 'Test deck',
        'cards' => $payload,
    ]);

    $deck = Deck::query()->where('user_id', $user->id)->first();

    expect($deck)->not->toBeNull();
    $response->assertRedirect(route('builder.edit', $deck));
    $response->assertSessionHasNoErrors();

    expect($deck->name)->toBe('My First Deck');
    expect($deck->user_id)->toBe($user->id);
    expect($deck->cards->sum('pivot.quantity'))->toBe(40);

    $this->actingAs($user)
        ->get(route('builder.edit', $deck))
        ->assertOk()
        ->assertSee('Share Link')
        ->assertSee(route('decks.show', $deck))
        ->assertSee('Download .YDK')
        ->assertSee('Copy YDKE');

    $this->actingAs($user)
        ->get(route('decks.show', $deck))
        ->assertOk()
        ->assertSee('Download .YDK')
        ->assertSee('Copy YDKE');

    $this->actingAs($user)
        ->get(route('decks.ydk', $deck))
        ->assertOk()
        ->assertDownload($deck->slug . '.ydk');
});

test('deck builder rejects decks that break genesys limits', function () {
    $user = makeBuilderUser();
    $archetype = makeBuilderArchetype();
    $mainCards = makeBuilderCards(13, 0, 'Effect Monster', 'Short Main');
    $payload = [];

    foreach ($mainCards as $card) {
        $payload[] = [
            'card_id' => $card->id,
            'card_role' => 'main',
            'quantity' => 3,
        ];
    }

    $this->actingAs($user)->post(route('builder.store'), [
        'name' => 'Invalid Deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'cards' => $payload,
    ])->assertSessionHasErrors('cards');

    expect(Deck::query()->where('user_id', $user->id)->count())->toBe(0);
});

test('deck builder rejects extra side copies and points limit violations', function () {
    $user = makeBuilderUser('limits@example.com');
    $archetype = makeBuilderArchetype();
    $mainCards = makeBuilderCards(20, 10, 'Effect Monster', 'Points Main');
    $extraCards = makeBuilderCards(16, 0, 'Fusion Monster', 'Extra Card');
    $sideCards = makeBuilderCards(16, 0, 'Trap Card', 'Side Card');
    $duplicate = makeBuilderCard('Duplicate Card', 0);
    $payload = builderMainPayload($mainCards, 2);

    foreach ($extraCards as $card) {
        $payload[] = [
            'card_id' => $card->id,
            'card_role' => 'extra',
            'quantity' => 1,
        ];
    }

    foreach ($sideCards as $card) {
        $payload[] = [
            'card_id' => $card->id,
            'card_role' => 'side',
            'quantity' => 1,
        ];
    }

    $payload[] = ['card_id' => $duplicate->id, 'card_role' => 'side', 'quantity' => 2];
    $payload[] = ['card_id' => $duplicate->id, 'card_role' => 'side', 'quantity' => 2];

    $response = $this->actingAs($user)->post(route('builder.store'), [
        'name' => 'Invalid Limits Deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'cards' => $payload,
    ]);

    $response->assertSessionHasErrors('cards');

    $errors = session('errors')->get('cards');

    expect(implode(' ', $errors))->toContain('Extra Deck can contain at most 15 cards');
    expect(implode(' ', $errors))->toContain('Side Deck can contain at most 15 cards');
    expect(implode(' ', $errors))->toContain('Total Genesys Points cannot exceed 100');
    expect(implode(' ', $errors))->toContain('Duplicate Card has 4 copies');
    expect(Deck::query()->where('user_id', $user->id)->count())->toBe(0);
});

test('users cannot edit update or delete decks owned by other users', function () {
    $owner = makeBuilderUser('owner@example.com');
    $other = makeBuilderUser('other@example.com');
    $archetype = makeBuilderArchetype();
    $deck = Deck::create([
        'user_id' => $owner->id,
        'name' => 'Owned Deck',
        'slug' => 'owned-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'is_active' => true,
    ]);

    $this->actingAs($other)
        ->get(route('builder.edit', $deck))
        ->assertForbidden();

    $this->actingAs($other)
        ->put(route('builder.update', $deck), [
            'name' => 'Hijacked Deck',
            'archetype_id' => $archetype->id,
            'difficulty' => 'beginner',
            'cards' => [
                ['card_id' => makeBuilderCard('Temporary Card')->id, 'card_role' => 'main', 'quantity' => 1],
            ],
        ])
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('builder.destroy', $deck))
        ->assertForbidden();

    expect(Deck::query()->whereKey($deck->id)->exists())->toBeTrue();
});
