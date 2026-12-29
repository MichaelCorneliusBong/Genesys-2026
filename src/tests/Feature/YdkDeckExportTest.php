<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\YdkDeckExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function makeExportDeck(): Deck
{
    $deck = Deck::create([
        'name' => 'Export Deck',
        'slug' => 'export-deck',
        'difficulty' => 'beginner',
        'is_active' => true,
    ]);

    $main = Card::create([
        'ygoprodeck_id' => 123,
        'name' => 'Main Card',
        'genesys_points' => 5,
    ]);

    $extra = Card::create([
        'ygoprodeck_id' => 456,
        'name' => 'Extra Card',
        'genesys_points' => 10,
    ]);

    $side = Card::create([
        'ygoprodeck_id' => 789,
        'name' => 'Side Card',
        'genesys_points' => 15,
    ]);

    $deck->cards()->attach($main->id, ['quantity' => 2, 'card_role' => 'main']);
    $deck->cards()->attach($extra->id, ['quantity' => 1, 'card_role' => 'extra']);
    $deck->cards()->attach($side->id, ['quantity' => 1, 'card_role' => 'side']);

    return $deck;
}

test('ydk exporter writes main extra and side sections', function () {
    $deck = makeExportDeck();

    $ydk = app(YdkDeckExporter::class)->toYdk($deck->fresh());

    expect($ydk)->toBe(
        "#created by GenesysMeta\n#main\n123\n123\n#extra\n456\n!side\n789\n"
    );
});

test('ydke exporter encodes each section as card ids', function () {
    $deck = makeExportDeck();

    $ydke = app(YdkDeckExporter::class)->toYdke($deck->fresh());

    expect($ydke)->toStartWith('ydke://');

    $parts = explode('!', substr($ydke, 7));

    expect($parts)->toHaveCount(3);
    expect(unpack('V*', base64_decode($parts[0])))->toBe([1 => 123, 2 => 123]);
    expect(unpack('V*', base64_decode($parts[1])))->toBe([1 => 456]);
    expect(unpack('V*', base64_decode($parts[2])))->toBe([1 => 789]);
});

test('deck ydk download route requires login', function () {
    $deck = makeExportDeck();

    $this->get(route('decks.ydk', $deck))
        ->assertRedirect(route('login'));
});

test('deck ydk download route returns a ydk file for logged in users', function () {
    $deck = makeExportDeck();

    $user = User::create([
        'name' => 'Export User',
        'email' => 'export@example.com',
        'password' => Hash::make('password123'),
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)->get(route('decks.ydk', $deck))
        ->assertOk()
        ->assertDownload($deck->slug . '.ydk');
});
