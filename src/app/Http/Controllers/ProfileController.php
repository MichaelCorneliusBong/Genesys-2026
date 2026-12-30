<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $highestScore = $user->quizHistories()
            ->max('score');

        $totalQuiz = $user->quizHistories()
            ->count();

        $lastQuiz = $user->quizHistories()
            ->latest()
            ->first();

        return view(
            'profile.index',
            compact(
                'user',
                'highestScore',
                'totalQuiz',
                'lastQuiz'
            )
        );
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'password' => 'nullable|min:8|confirmed',
            'theme_preference' => 'nullable|in:system,light,dark',
        ],[
            'name.required' => 'Name is required to be fill.',
            'password.min' => 'Password need to be at least 8 characters.',
            'password.confirmed' => "Confirmation password doesn't match.",
            'theme_preference.in' => 'Theme preference is invalid.',
        ]);

        $user = Auth::user();

        $user->name = $request->name;

        if($request->filled('password')){
            $user->password = $request->password;
        }

        if($request->filled('theme_preference')){
            $user->theme_preference = $request->theme_preference;
        }

        $user->save();

        return back()->with('success','Profile successfully updated.');
    }

    public function updateTheme(Request $request)
    {
        $request->validate([
            'theme' => 'required|in:system,light,dark',
        ]);

        $user = Auth::user();
        $user->theme_preference = $request->theme;
        $user->save();

        if ($request->expectsJson()) {
            return response()->json(['theme_preference' => $user->theme_preference]);
        }

        return back();
    }
}