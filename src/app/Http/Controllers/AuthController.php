<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\LoginOtpMail;
use Illuminate\Support\Facades\Hash;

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

            return back()->withErrors([

                'email' => 'Email or password is incorrect.'

            ]);

        }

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
            ! session()->has('pending_register')
        ) {
            return redirect()->route('login');
        }

        return view('auth.verify-otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required',
        ]);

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
                ->with('success', 'Welcome to GenesysMeta!');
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
}