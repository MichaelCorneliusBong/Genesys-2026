@extends('layouts.app')
@section('title', 'Forgot Password')

@section('content')

<div class="min-h-[calc(100vh-180px)] flex items-center justify-center py-16 px-4">

    <div class="w-full max-w-md rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50 p-8 shadow-md">

        <div class="text-center mb-8">
            <div class="flex justify-center mb-4 text-zinc-500">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
            </div>
            <h1 class="text-2xl font-black text-zinc-900 dark:text-white uppercase tracking-tight">Forgot Password</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Enter your email and we'll send a verification code.</p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-[10px] font-black text-zinc-500 uppercase tracking-widest mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-md border border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 px-4 py-2.5 text-zinc-900 dark:text-white focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none transition" required autofocus>
            </div>

            <button class="w-full rounded-md bg-red-600 py-3 font-bold text-white transition hover:bg-red-500 shadow-lg shadow-red-900/15 dark:shadow-red-950/30">
                Send Verification Code
            </button>
        </form>

        <p class="mt-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
            Remember your password ?
            <a href="{{ route('login') }}" class="text-red-600 dark:text-red-500 font-bold hover:underline">Login</a>
        </p>

    </div>

</div>

@endsection
