<?php

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function makeResetUser(string $email = 'reset@example.com'): User
{
    return User::create([
        'name' => 'Reset User',
        'email' => $email,
        'password' => Hash::make('oldpassword123'),
        'email_verified_at' => now(),
    ]);
}

test('forgot password page can be viewed from the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Forgot Password ?');

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Forgot Password');
});

test('user can reset password with a valid otp', function () {
    Mail::fake();

    $user = makeResetUser();

    $this->post(route('password.email'), [
        'email' => $user->email,
    ])->assertRedirect(route('verify.otp'));

    Mail::assertSent(LoginOtpMail::class, fn (LoginOtpMail $mail) => $mail->hasTo($user->email));

    $otp = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$otp) {
        $otp = $mail->otp;

        return true;
    });

    expect($otp)->not->toBeNull();
    expect(session('password_reset_otp'))->not->toBe($otp);
    expect(Hash::check($otp, session('password_reset_otp')))->toBeTrue();

    $this->get(route('verify.otp'))->assertOk();

    $this->post(route('verify.otp.post'), ['otp' => '000000'])
        ->assertSessionHasErrors('otp');

    $this->post(route('verify.otp.post'), ['otp' => $otp])
        ->assertRedirect(route('password.reset'));

    $this->get(route('password.reset'))
        ->assertOk()
        ->assertSee('Reset Password');

    $this->post(route('password.update'), [
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertRedirect(route('login'));

    $this->assertGuest();

    expect(Hash::check('newpassword123', $user->fresh()->password))->toBeTrue();
    expect(Hash::check('oldpassword123', $user->fresh()->password))->toBeFalse();
    expect($user->fresh()->remember_token)->not->toBeNull();

    $this->get(route('password.reset'))
        ->assertRedirect(route('password.request'));
});

test('unknown email gets the same flow without sending mail', function () {
    Mail::fake();

    $this->post(route('password.email'), [
        'email' => 'unknown@example.com',
    ])->assertRedirect(route('verify.otp'));

    Mail::assertNothingSent();
    expect(session('password_reset_user'))->toBeNull();
    expect(session('password_reset_email'))->toBe('unknown@example.com');

    $this->post(route('verify.otp.post'), ['otp' => '123456'])
        ->assertSessionHasErrors('otp');
});

test('reset password page requires a verified otp session', function () {
    $this->get(route('password.reset'))
        ->assertRedirect(route('password.request'));

    $this->post(route('password.update'), [
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertRedirect(route('password.request'));
});

test('reset password requires a matching confirmation', function () {
    Mail::fake();

    $user = makeResetUser();

    $this->post(route('password.email'), ['email' => $user->email]);

    $otp = null;
    Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$otp) {
        $otp = $mail->otp;

        return true;
    });

    $this->post(route('verify.otp.post'), ['otp' => $otp]);

    $this->post(route('password.update'), [
        'password' => 'newpassword123',
        'password_confirmation' => 'different123',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('oldpassword123', $user->fresh()->password))->toBeTrue();
});

test('reset otp is rejected after five wrong attempts', function () {
    $user = makeResetUser();

    $this->withSession([
        'otp_type' => 'password_reset',
        'password_reset_user' => $user->id,
        'password_reset_email' => $user->email,
        'password_reset_otp' => Hash::make('123456'),
        'password_reset_otp_expires_at' => now()->addMinutes(5),
        'password_reset_otp_attempts' => 0,
    ]);

    for ($i = 0; $i < 4; $i++) {
        $this->post(route('verify.otp.post'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
    }

    $this->post(route('verify.otp.post'), ['otp' => '000000'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors('otp');

    expect(session('password_reset_otp'))->toBeNull();
    expect(session('password_reset_verified_user'))->toBeNull();
});

test('expired reset otp is rejected', function () {
    $user = makeResetUser();

    $this->withSession([
        'otp_type' => 'password_reset',
        'password_reset_user' => $user->id,
        'password_reset_email' => $user->email,
        'password_reset_otp' => Hash::make('123456'),
        'password_reset_otp_expires_at' => now()->subMinute(),
        'password_reset_otp_attempts' => 0,
    ]);

    $this->post(route('verify.otp.post'), ['otp' => '123456'])
        ->assertSessionHasErrors('otp');

    expect(session('password_reset_verified_user'))->toBeNull();
});
