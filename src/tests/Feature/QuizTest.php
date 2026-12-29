<?php

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeQuizUser(): User
{
    return User::create([
        'name' => 'Quiz User',
        'email' => 'quiz@example.com',
        'password' => 'password123',
        'email_verified_at' => now(),
    ]);
}

function makeQuizCard(int $ygoprodeckId, string $name, int $genesysPoints): Card
{
    return Card::create([
        'ygoprodeck_id' => $ygoprodeckId,
        'name' => $name,
        'genesys_points' => $genesysPoints,
    ]);
}

test('guests are redirected from quiz pages', function () {
    $this->get(route('quiz.index'))->assertRedirect(route('login'));
    $this->get(route('quiz.play'))->assertRedirect(route('login'));
    $this->post(route('quiz.result'))->assertRedirect(route('login'));
});

test('a user can play the quiz and the score is saved', function () {
    $user = makeQuizUser();

    $cards = collect([
        makeQuizCard(101, 'Card One', 10),
        makeQuizCard(102, 'Card Two', 20),
        makeQuizCard(103, 'Card Three', 30),
    ]);

    $this->actingAs($user)
        ->get(route('quiz.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('quiz.play'))
        ->assertOk();

    expect(session('quiz_card_ids'))->toHaveCount(3);

    $answers = [];

    foreach ($cards as $index => $card) {
        $answers['answer_' . $card->id] = $index === 0
            ? $card->genesys_points + 1
            : $card->genesys_points;
    }

    $this->actingAs($user)
        ->post(route('quiz.result'), $answers)
        ->assertOk();

    $this->assertDatabaseHas('quiz_histories', [
        'user_id' => $user->id,
        'quiz_type' => 'genesys_point',
        'score' => 2,
        'total_question' => 3,
    ]);
});
