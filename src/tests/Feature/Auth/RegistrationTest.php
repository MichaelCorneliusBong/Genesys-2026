<?php

use App\Mail\LoginOtpMail;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('register page can be viewed', function () {
    $this->get(route('register'))->assertOk();
});

test('a new user can register and verify the otp', function () {
    Mail::fake();

    $this->withSession(['captcha_answer' => 7])
        ->post(route('register'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'captcha' => 7,
        ])
        ->assertRedirect(route('verify.otp'));

    Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail) => $mail->hasTo('new@example.com'));

    $otp = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$otp) {
        $otp = $mail->otp;

        return true;
    });

    expect($otp)->not->toBeNull();
    expect(session('register_otp'))->not->toBe($otp);
    expect(Hash::check($otp, session('register_otp')))->toBeTrue();

    $this->get(route('verify.otp'))->assertOk();

    $this->post(route('verify.otp.post'), ['otp' => $otp])
        ->assertRedirect('/');

    $this->assertAuthenticated();

    $user = User::where('email', 'new@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->hasRole('user'))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
});

test('registration rejects a wrong captcha', function () {
    Mail::fake();

    $this->withSession(['captcha_answer' => 7])
        ->post(route('register'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'captcha' => 3,
        ])
        ->assertSessionHasErrors('captcha');

    Mail::assertNothingSent();
    expect(User::count())->toBe(0);
});

test('registration otp expires after five wrong attempts', function () {
    $this->withSession([
        'otp_type' => 'register',
        'register_otp' => Hash::make('123456'),
        'register_otp_expires_at' => now()->addMinutes(5),
        'register_otp_attempts' => 0,
        'pending_register' => [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => Hash::make('password123'),
        ],
    ]);

    for ($i = 0; $i < 4; $i++) {
        $this->post(route('verify.otp.post'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
    }

    $this->post(route('verify.otp.post'), ['otp' => '000000'])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('otp');

    expect(session('pending_register'))->toBeNull();
    expect(User::count())->toBe(0);
});
