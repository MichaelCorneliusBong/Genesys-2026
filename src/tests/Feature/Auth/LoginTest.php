<?php

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function makeLoginUser(string $email = 'user@example.com'): User
{
    return User::create([
        'name' => 'Test User',
        'email' => $email,
        'password' => Hash::make('password123'),
        'email_verified_at' => now(),
    ]);
}

test('login page can be viewed', function () {
    $this->get(route('login'))->assertOk();
});

test('login sends a hashed otp and verifies it', function () {
    Mail::fake();

    $user = makeLoginUser();

    $this->post(route('login'), [
        'email' => 'user@example.com',
        'password' => 'password123',
    ])->assertRedirect(route('verify.otp'));

    $this->assertGuest();

    Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail) => $mail->hasTo('user@example.com'));

    $otp = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$otp) {
        $otp = $mail->otp;

        return true;
    });

    $fresh = $user->fresh();

    expect($fresh->otp_code)->not->toBe($otp);
    expect(Hash::check($otp, $fresh->otp_code))->toBeTrue();

    $this->post(route('verify.otp.post'), ['otp' => '000000'])
        ->assertSessionHasErrors('otp');

    $this->assertGuest();

    $this->post(route('verify.otp.post'), ['otp' => $otp])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);

    expect($user->fresh()->otp_code)->toBeNull();
    expect($user->fresh()->otp_attempts)->toBe(0);
    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('login rejects wrong credentials', function () {
    Mail::fake();

    makeLoginUser();

    $this->post(route('login'), [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    Mail::assertNothingSent();
});

test('login is rate limited after five attempts', function () {
    makeLoginUser();

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login'), [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post(route('login'), [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

test('login otp is invalid after five wrong attempts', function () {
    $user = makeLoginUser();

    $user->update([
        'otp_code' => Hash::make('123456'),
        'otp_expires_at' => now()->addMinutes(5),
        'otp_attempts' => 0,
    ]);

    $this->withSession([
        'otp_user' => $user->id,
        'otp_type' => 'login',
    ]);

    for ($i = 0; $i < 4; $i++) {
        $this->post(route('verify.otp.post'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
    }

    $this->post(route('verify.otp.post'), ['otp' => '000000'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('otp');

    $this->assertGuest();
    expect($user->fresh()->otp_code)->toBeNull();
    expect($user->fresh()->otp_attempts)->toBe(0);
});

test('expired login otp is rejected', function () {
    $user = makeLoginUser();

    $user->update([
        'otp_code' => Hash::make('123456'),
        'otp_expires_at' => now()->subMinute(),
        'otp_attempts' => 0,
    ]);

    $this->withSession([
        'otp_user' => $user->id,
        'otp_type' => 'login',
    ]);

    $this->post(route('verify.otp.post'), ['otp' => '123456'])
        ->assertSessionHasErrors('otp');

    $this->assertGuest();
});
