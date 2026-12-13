<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DownloadController extends Controller
{
    /**
     * Show every active Android build, newest first.
     */
    public function index(): View
    {
        $releases = AppRelease::query()
            ->where('is_active', true)
            ->where('platform', 'android')
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->get();

        $latest = $releases
            ->firstWhere('is_latest', true)
            ?? $releases->first();

        $history = $latest
            ? $releases->reject(fn (AppRelease $release) => $release->is($latest))
            : $releases;

        return view('downloads.index', [
            'releases' => $releases,
            'latest' => $latest,
            'history' => $history,
        ]);
    }

    /**
     * Count one download. The APK is served by Nginx from the public
     * disk, so this call stays small.
     */
    public function track(AppRelease $release): JsonResponse
    {
        abort_unless(
            $release->is_active && $release->platform === 'android',
            404
        );

        $release->increment('download_count');

        return response()->json([
            'downloads' => $release->download_count,
        ]);
    }
}
