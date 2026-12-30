<?php

namespace App\Http\Controllers;

use App\Models\SecurityWarning;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use App\Mail\LoginOtpMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    public function showLogin()
    {
        return view('auth.login');
    }

   public function login(Request $request)
    {
        $credentials = $request->validate([

            'email' => ['required','email'],

            'password' => ['required'],

        ]);

        if (! Auth::attempt($credentials)) {

            $key = 'failed_login:' . Str::lower($request->email) . '|' . $request->ip();

            Cache::add($key, 0, now()->addMinutes(10));

            $attempts = Cache::increment($key);

            if ($attempts >= 5) {

                SecurityWarning::report(
                    'failed_login_brute_force',
                    null,
                    $request->email,
                    "5 failed login attempts within 10 minutes for {$request->email}."
                );

                Cache::forget($key);

            }

            return back()->withErrors([

                'email' => 'Email or password is incorrect.'

            ]);

        }

        Cache::forget('failed_login:' . Str::lower($request->email) . '|' . $request->ip());

        $user = Auth::user();

        Auth::logout();

        $otp = random_int(100000,999999);

        $user->update([

            'otp_code' => Hash::make($otp),

            'otp_expires_at' => now()->addMinutes(5),

            'otp_attempts' => 0,

        ]);

        Mail::to($user->email)
            ->send(new LoginOtpMail($otp));

        session([
            'otp_user' => $user->id,

            'otp_type' => 'login',
        ]);

        return redirect()->route('verify.otp');
    }

     /*
    |--------------------------------------------------------------------------
    | REGISTER
    |--------------------------------------------------------------------------
    */

    public function showRegister(Request $request)
    {
        $a = rand(1,9);
        $b = rand(1,9);

        session([
            'captcha_answer' => $a + $b
        ]);

        return view('auth.register', compact(
            'a',
            'b'
        ));
    }

    public function register(Request $request)
    {
        $request->validate([

            'name' => 'required|max:255',

            'email' => 'required|email|unique:users,email',

            'password' => 'required|min:8|confirmed',

            'captcha' => 'required|numeric',

        ]);

        if ((int) $request->captcha !== session('captcha_answer')) {

            return back()
                ->withInput()
                ->withErrors([
                    'captcha' => 'Captcha is incorrect.'
                ]);

        }

        $otp = random_int(100000, 999999);

        session([

            'otp_type' => 'register',

            'register_otp' => Hash::make($otp),

            'register_otp_expires_at' => now()->addMinutes(5),

            'register_otp_attempts' => 0,

            'pending_register' => [

                'name' => $request->name,

                'email' => $request->email,

                'password' => Hash::make($request->password),

            ],

        ]);

        Mail::to($request->email)
            ->send(new LoginOtpMail($otp));

        return redirect()
            ->route('verify.otp');
    }

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showVerifyOtp()
    {
        if (
            ! session()->has('otp_user') &&
            ! session()->has('pending_register') &&
            ! session()->has('password_reset_email')
        ) {
            return redirect()->route('login');
        }

        return view('auth.verify-otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required',
        ], [], [
            'otp' => 'OTP',
        ]);

        if (session('otp_type') === 'password_reset') {

            $resetOtp = session('password_reset_otp');
            $resetExpiresAt = session('password_reset_otp_expires_at');
            $attempts = (int) session('password_reset_otp_attempts', 0);

            if (
                ! $resetOtp ||
                ! $resetExpiresAt ||
                ! Hash::check((string) $request->otp, $resetOtp) ||
                now()->greaterThan($resetExpiresAt)
            ) {

                $attempts++;

                if ($attempts >= 5) {

                    $resetEmail = session('password_reset_email');
                    $resetUser = session('password_reset_user')
                        ? User::find(session('password_reset_user'))
                        : null;

                    SecurityWarning::report(
                        'password_reset_otp_brute_force',
                        $resetUser,
                        $resetEmail,
                        "5 incorrect password reset OTP attempts for {$resetEmail}. OTP code cleared."
                    );

                    session()->forget([
                        'otp_type',
                        'password_reset_user',
                        'password_reset_email',
                        'password_reset_otp',
                        'password_reset_otp_expires_at',
                        'password_reset_otp_attempts',
                    ]);

                    return redirect()
                        ->route('password.request')
                        ->withErrors([
                            'otp' => 'Too many incorrect attempts. Please request a new code.',
                        ]);

                }

                session(['password_reset_otp_attempts' => $attempts]);

                return back()->withErrors([
                    'otp' => 'Verification code is wrong or expired.',
                ]);

            }

            $user = session('password_reset_user')
                ? User::find(session('password_reset_user'))
                : null;

            session()->forget([
                'otp_type',
                'password_reset_user',
                'password_reset_email',
                'password_reset_otp',
                'password_reset_otp_expires_at',
                'password_reset_otp_attempts',
            ]);

            if (! $user) {

                return redirect()
                    ->route('password.request')
                    ->withErrors([
                        'email' => 'We could not find an account for that email.',
                    ]);

            }

            session(['password_reset_verified_user' => $user->id]);

            return redirect()->route('password.reset');

        }

        /*
        |--------------------------------------------------------------------------
        | REGISTER OTP
        |--------------------------------------------------------------------------
        */

        if (session('otp_type') === 'register') {

            $registerOtp = session('register_otp');
            $registerExpiresAt = session('register_otp_expires_at');
            $attempts = (int) session('register_otp_attempts', 0);

            if (
                ! $registerOtp ||
                ! $registerExpiresAt ||
                ! Hash::check((string) $request->otp, $registerOtp) ||
                now()->greaterThan($registerExpiresAt)
            ) {

                $attempts++;

                if ($attempts >= 5) {

                    $pendingEmail = session('pending_register.email');

                    SecurityWarning::report(
                        'register_otp_brute_force',
                        null,
                        $pendingEmail,
                        "5 incorrect registration OTP attempts for {$pendingEmail}. OTP code cleared."
                    );

                    session()->forget([
                        'otp_type',
                        'register_otp',
                        'register_otp_expires_at',
                        'register_otp_attempts',
                        'pending_register',
                        'captcha_answer',
                    ]);

                    return redirect()
                        ->route('register')
                        ->withErrors([
                            'otp' => 'Too many incorrect attempts. Please register again.',
                        ]);

                }

                session(['register_otp_attempts' => $attempts]);

                return back()->withErrors([
                    'otp' => 'Verification code is wrong or expired.',
                ]);

            }

            $data = session('pending_register');

            $user = User::create([

                'name' => $data['name'],

                'email' => $data['email'],

                'password' => $data['password'],

                'email_verified_at' => now(),

            ]);

            $user->assignRole('user');

            Auth::login($user);

            $request->session()->regenerate();

            session()->forget([

                'otp_type',

                'otp_user',

                'register_otp',

                'register_otp_expires_at',

                'register_otp_attempts',

                'pending_register',

                'captcha_answer',

            ]);

            return redirect('/')
                ->with('success', 'Welcome to GenesysMeta !');
        }

        /*
        |--------------------------------------------------------------------------
        | LOGIN OTP
        |--------------------------------------------------------------------------
        */

        $user = User::find(session('otp_user'));

        if (! $user) {

            return redirect()->route('login');

        }

        if (

            ! $user->otp_code ||

            ! $user->otp_expires_at ||

            ! Hash::check((string) $request->otp, $user->otp_code) ||

            now()->greaterThan($user->otp_expires_at)

        ) {

            $attempts = (int) $user->otp_attempts + 1;

            if ($attempts >= 5) {

                SecurityWarning::report(
                    'login_otp_brute_force',
                    $user,
                    $user->email,
                    "5 incorrect login OTP attempts for {$user->email}. OTP code cleared."
                );

                $user->update([

                    'otp_code' => null,

                    'otp_expires_at' => null,

                    'otp_attempts' => 0,

                ]);

                session()->forget([

                    'otp_user',

                    'otp_type',

                ]);

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'otp' => 'Too many incorrect attempts. Please log in again.',
                    ]);

            }

            $user->update(['otp_attempts' => $attempts]);

            return back()->withErrors([

                'otp' => 'Verification code is wrong or expired.'

            ]);

        }

        $user->update([

            'otp_code' => null,

            'otp_expires_at' => null,

            'otp_attempts' => 0,

            'email_verified_at' => now(),

        ]);

        Auth::login($user);

        $request->session()->regenerate();

        session()->forget([

            'otp_user',

            'otp_type',

        ]);

        return redirect('/');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->email)->first();

        $otp = random_int(100000, 999999);

        if ($user) {

            Mail::to($user->email)
                ->send(new LoginOtpMail($otp));

            $storedOtp = Hash::make($otp);

        } else {

            $storedOtp = Hash::make((string) random_int(100000, 999999));

        }

        session()->forget('password_reset_verified_user');

        session([
            'otp_type' => 'password_reset',
            'password_reset_user' => $user?->id,
            'password_reset_email' => $request->email,
            'password_reset_otp' => $storedOtp,
            'password_reset_otp_expires_at' => now()->addMinutes(5),
            'password_reset_otp_attempts' => 0,
        ]);

        return redirect()->route('verify.otp');
    }

    public function showResetPassword()
    {
        $user = session('password_reset_verified_user')
            ? User::find(session('password_reset_verified_user'))
            : null;

        if (! $user) {

            session()->forget('password_reset_verified_user');

            return redirect()->route('password.request');

        }

        return view('auth.reset-password');
    }

    public function resetPassword(Request $request)
    {
        $user = session('password_reset_verified_user')
            ? User::find(session('password_reset_verified_user'))
            : null;

        if (! $user) {

            session()->forget('password_reset_verified_user');

            return redirect()->route('password.request');

        }

        $request->validate([
            'password' => 'required|min:8|confirmed',
        ]);

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        session()->forget([
            'password_reset_verified_user',
            'password_reset_user',
            'password_reset_email',
            'otp_user',
            'otp_type',
        ]);

        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Password has been reset. Please log in.');
    }
}