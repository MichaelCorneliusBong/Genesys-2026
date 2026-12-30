<?php

use App\Filament\Admin\Resources\ApprovalResource;
use App\Filament\Admin\Resources\ApprovalResource\Pages\ViewApproval;
use App\Models\Archetype;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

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
        ->assertDontSee('Copy Into Deck Builder')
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
        ->assertSeeInOrder(['Bookmark Deck', 'Copy Into Deck Builder', 'Download .YDK', 'Copy YDKE'])
        ->assertSee('ydke://', false);
});

test('saved user decks stay private until published and approved', function () {
    $user = makeBuilderUser();
    $other = makeBuilderUser('other-viewer@example.com');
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
    expect($deck->approval_status)->toBe(Deck::STATUS_PRIVATE);
    expect($deck->cards->sum('pivot.quantity'))->toBe(40);

    $this->actingAs($user)
        ->get(route('builder.edit', $deck))
        ->assertOk()
        ->assertSee('Private')
        ->assertSee('Publish Deck')
        ->assertDontSee('Share Link')
        ->assertSee('Download .YDK')
        ->assertSee('Copy YDKE');

    $this->actingAs($user)
        ->get(route('decks.show', $deck))
        ->assertOk()
        ->assertSee('Private - Not Bookmarkable')
        ->assertDontSee('Bookmark Deck')
        ->assertSee('Download .YDK')
        ->assertSee('Copy YDKE');

    $this->actingAs($other)
        ->get(route('decks.show', $deck))
        ->assertNotFound();

    $this->actingAs($other)
        ->get(route('decks.ydk', $deck))
        ->assertNotFound();

    $this->get(route('decks.show', $deck))->assertNotFound();

    $this->get(route('decks.list', $archetype->slug))
        ->assertOk()
        ->assertDontSee('My First Deck');

    $this->actingAs($user)
        ->post(route('bookmark.store', $deck))
        ->assertForbidden();

    expect($user->bookmarks()->count())->toBe(0);

    $this->actingAs($user)
        ->post(route('builder.publish', $deck))
        ->assertRedirect();

    expect($deck->fresh()->approval_status)->toBe(Deck::STATUS_PENDING);

    $this->actingAs($other)
        ->get(route('decks.show', $deck))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('decks.ydk', $deck))
        ->assertOk()
        ->assertDownload($deck->slug . '.ydk');
});

test('admin approves or rejects pending decks from the approval menu', function () {
    $owner = makeBuilderUser('owner-publish@example.com');
    $admin = makeBuilderUser('admin-approval@example.com');
    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $admin->assignRole($role);

    $archetype = makeBuilderArchetype();
    $card = makeBuilderCard('Blue-Eyes White Dragon', 0);
    $deck = Deck::create([
        'user_id' => $owner->id,
        'name' => 'Pending Deck',
        'slug' => 'pending-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'is_active' => true,
        'approval_status' => Deck::STATUS_PENDING,
        'submitted_at' => now(),
    ]);
    $deck->cards()->attach($card->id, ['quantity' => 2, 'card_role' => 'main']);

    expect(ApprovalResource::getEloquentQuery()->pluck('name')->all())
        ->toContain('Pending Deck');

    $this->actingAs($admin)
        ->get(ApprovalResource::getUrl('view', ['record' => $deck]))
        ->assertOk()
        ->assertSee('Blue-Eyes White Dragon')
        ->assertSee('2x')
        ->assertSee('Approve')
        ->assertSee('Reject');

    Livewire::actingAs($admin)
        ->test(ViewApproval::class, ['record' => $deck->getRouteKey()])
        ->callAction('approve')
        ->assertRedirect(ApprovalResource::getUrl('index'));

    expect($deck->fresh()->approval_status)->toBe(Deck::STATUS_APPROVED);
    expect($deck->fresh()->reviewed_at)->not->toBeNull();

    $this->actingAs($owner)
        ->get(route('builder.edit', $deck))
        ->assertOk()
        ->assertSee('Share Link')
        ->assertSee(route('decks.show', $deck));

    $this->actingAs($owner)
        ->post(route('bookmark.store', $deck))
        ->assertRedirect();

    expect($owner->bookmarks()->where('deck_id', $deck->id)->exists())->toBeTrue();

    $other = makeBuilderUser('reject-check@example.com');
    $rejected = Deck::create([
        'user_id' => $other->id,
        'name' => 'Rejected Deck',
        'slug' => 'rejected-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'is_active' => true,
        'approval_status' => Deck::STATUS_PENDING,
        'submitted_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(ApprovalResource::getUrl('view', ['record' => $rejected]))
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(ViewApproval::class, ['record' => $rejected->getRouteKey()])
        ->callAction('reject')
        ->assertRedirect(ApprovalResource::getUrl('index'));

    expect($rejected->fresh()->approval_status)->toBe(Deck::STATUS_REJECTED);
    expect($rejected->fresh()->reviewed_at)->not->toBeNull();

    expect(ApprovalResource::getEloquentQuery()->pluck('name')->all())
        ->not->toContain('Rejected Deck');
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

test('builder imports ydk and ydke data without saving a deck yet', function () {
    $user = makeBuilderUser('import-builder@example.com');
    $main = makeBuilderCard('Import Main Card', 5);
    $extra = makeBuilderCard('Import Extra Card', 10, 'Fusion Monster');
    $side = makeBuilderCard('Import Side Card', 0, 'Trap Card');

    $this->actingAs($user)
        ->postJson(route('builder.import'), [
            'payload' => "#created by GenesysMeta\n#main\n{$main->ygoprodeck_id}\n{$main->ygoprodeck_id}\n#extra\n{$extra->ygoprodeck_id}\n!side\n{$side->ygoprodeck_id}\n",
        ])
        ->assertOk()
        ->assertJsonCount(3, 'entries')
        ->assertJsonPath('entries.0.card_id', $main->id)
        ->assertJsonPath('entries.0.card_role', 'main')
        ->assertJsonPath('entries.0.quantity', 2)
        ->assertJsonPath('entries.1.card_role', 'extra')
        ->assertJsonPath('entries.2.card_role', 'side')
        ->assertJsonPath('message', 'Imported 4 cards into the builder.');

    $ydke = 'ydke://'
        . base64_encode(pack('V', $main->ygoprodeck_id))
        . '!'
        . base64_encode(pack('V', $extra->ygoprodeck_id))
        . '!'
        . base64_encode(pack('V', $side->ygoprodeck_id));

    $this->actingAs($user)
        ->postJson(route('builder.import'), ['payload' => $ydke])
        ->assertOk()
        ->assertJsonCount(3, 'entries')
        ->assertJsonPath('entries.0.card_role', 'main')
        ->assertJsonPath('entries.1.card_role', 'extra')
        ->assertJsonPath('entries.2.card_role', 'side');

    $this->actingAs($user)
        ->postJson(route('builder.import'), ['payload' => 'ydke://not-valid'])
        ->assertStatus(422);

    expect(Deck::query()->where('user_id', $user->id)->count())->toBe(0);
});

test('logged in users can copy a public deck into their deck builder', function () {
    $owner = makeBuilderUser('copy-owner@example.com');
    $user = makeBuilderUser('copy-user@example.com');
    $archetype = makeBuilderArchetype('Copy Archetype');
    $main = makeBuilderCard('Copy Main Card', 5);
    $extra = makeBuilderCard('Copy Extra Card', 10, 'Fusion Monster');
    $deck = Deck::create([
        'user_id' => $owner->id,
        'name' => 'Public Copy Deck',
        'slug' => 'public-copy-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'advanced',
        'description' => 'Copied description',
        'is_active' => true,
        'approval_status' => Deck::STATUS_APPROVED,
    ]);
    $deck->cards()->attach($main->id, ['quantity' => 2, 'card_role' => 'main']);
    $deck->cards()->attach($extra->id, ['quantity' => 1, 'card_role' => 'extra']);

    $this->get(route('builder.copy', $deck))->assertRedirect(route('login'));

    $this->actingAs($user)
        ->get(route('decks.show', $deck))
        ->assertOk()
        ->assertSee('Copy Into Deck Builder')
        ->assertSee(route('builder.copy', $deck));

    $response = $this->actingAs($user)->get(route('builder.copy', $deck));

    $response->assertOk()
        ->assertSee('Copied from')
        ->assertSee('Public Copy Deck (Copy)')
        ->assertSee('Copy Main Card')
        ->assertViewHas('copySource', fn (Deck $source) => $source->is($deck))
        ->assertViewHas('initialCards', function (array $cards) use ($main, $extra) {
            return count($cards) === 2
                && $cards[0]['card_id'] === $main->id
                && $cards[0]['card_role'] === 'main'
                && $cards[0]['quantity'] === 2
                && $cards[1]['card_id'] === $extra->id
                && $cards[1]['card_role'] === 'extra';
        });

    expect(Deck::query()->where('user_id', $user->id)->count())->toBe(0);

    $private = Deck::create([
        'user_id' => $owner->id,
        'name' => 'Private Copy Deck',
        'slug' => 'private-copy-deck',
        'archetype_id' => $archetype->id,
        'difficulty' => 'beginner',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('builder.copy', $private))
        ->assertNotFound();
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
