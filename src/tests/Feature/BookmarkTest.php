<?php

use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeBookmarkUser(): User
{
    return User::create([
        'name' => 'Bookmark User',
        'email' => 'bookmark@example.com',
        'password' => 'password123',
        'email_verified_at' => now(),
    ]);
}

function makeBookmarkDeck(): Deck
{
    return Deck::create([
        'name' => 'Test Deck',
        'slug' => 'test-deck',
        'difficulty' => 'beginner',
        'is_active' => true,
    ]);
}

test('a user can add and remove a bookmark', function () {
    $user = makeBookmarkUser();
    $deck = makeBookmarkDeck();

    $this->actingAs($user)
        ->post(route('bookmark.store', $deck))
        ->assertRedirect();

    $this->assertDatabaseHas('bookmarks', [
        'user_id' => $user->id,
        'deck_id' => $deck->id,
    ]);

    $this->actingAs($user)
        ->post(route('bookmark.store', $deck))
        ->assertRedirect();

    $this->assertDatabaseMissing('bookmarks', [
        'user_id' => $user->id,
        'deck_id' => $deck->id,
    ]);
});

test('guests cannot bookmark decks', function () {
    $deck = makeBookmarkDeck();

    $this->post(route('bookmark.store', $deck))
        ->assertRedirect(route('login'));

    $this->assertDatabaseCount('bookmarks', 0);
});

test('a user can view the bookmarks page', function () {
    $user = makeBookmarkUser();
    $deck = makeBookmarkDeck();

    $this->actingAs($user)
        ->get(route('bookmarks.index'))
        ->assertOk();

    $this->assertDatabaseCount('bookmarks', 0);
});
