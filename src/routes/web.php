<?php

use Illuminate\Support\Facades\Route;
use App\Models\Archetype;
use App\Models\Deck;
use App\Models\Card;
use App\Models\Guide;
use App\Models\Article;
use App\Models\TierList;
use App\Models\Bookmark;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeckBuilderController;
use App\Services\YdkDeckExporter;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Mail;
use App\Mail\LoginOtpMail;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/decks', function () {

    $archetypes = Archetype::withCount([
        'decks' => fn ($query) => $query->publiclyVisible(),
    ])
        ->orderBy('name')
        ->get();

    return view('decks.archetypes', compact('archetypes'));

})->name('decks.index');

Route::get('/deck/{deck:slug}', function (Deck $deck) {

    abort_unless($deck->canBeViewedBy(auth()->user()), 404);

    $deck->load([
        'archetype',
        'cards',
    ]);

    $ydke = auth()->check() && $deck->canBeViewedBy(auth()->user())
        ? app(YdkDeckExporter::class)->toYdke($deck)
        : null;

    return view('decks.show', compact('deck', 'ydke'));

})->name('decks.show');

Route::get('/deck/{deck:slug}/download-ydk', function (Deck $deck, YdkDeckExporter $exporter) {

    abort_unless($deck->canBeViewedBy(auth()->user()), 404);

    $deck->load('cards');

    $content = $exporter->toYdk($deck);

    return response()->streamDownload(
        fn () => print ($content),
        $deck->slug . '.ydk',
        ['Content-Type' => 'text/plain']
    );

})->middleware('auth')->name('decks.ydk');

Route::middleware('auth')->group(function () {

    Route::get('/deck-builder', [DeckBuilderController::class, 'index'])
        ->name('builder.index');

    Route::get('/deck-builder/cards', [DeckBuilderController::class, 'cards'])
        ->name('builder.cards');

    Route::get('/deck-builder/create', [DeckBuilderController::class, 'create'])
        ->name('builder.create');

    Route::get('/deck-builder/copy/{deck:slug}', [DeckBuilderController::class, 'copy'])
        ->name('builder.copy');

    Route::post('/deck-builder/import', [DeckBuilderController::class, 'import'])
        ->name('builder.import');

    Route::post('/deck-builder', [DeckBuilderController::class, 'store'])
        ->name('builder.store');

    Route::get('/deck-builder/{deck:slug}/edit', [DeckBuilderController::class, 'edit'])
        ->name('builder.edit');

    Route::put('/deck-builder/{deck:slug}', [DeckBuilderController::class, 'update'])
        ->name('builder.update');

    Route::post('/deck-builder/{deck:slug}/publish', [DeckBuilderController::class, 'publish'])
        ->name('builder.publish');

    Route::delete('/deck-builder/{deck:slug}', [DeckBuilderController::class, 'destroy'])
        ->name('builder.destroy');

});

Route::get('/decks/{archetype:slug}', function (Archetype $archetype) {

    $decks = $archetype->decks()
        ->publiclyVisible()
        ->latest()
        ->paginate(12);

    return view('decks.list', compact(
        'archetype',
        'decks'
    ));

})->name('decks.list');

Route::get('/guides', function () {

    $guides = Guide::latest()->paginate(12);

    return view('guides.index', compact('guides'));

})->name('guides.index');

Route::get('/guides/{guide:slug}', function (Guide $guide) {

    return view('guides.show', compact('guide'));

})->name('guides.show');

Route::get('/articles', function () {

    $articles = Article::latest()->paginate(12);

    return view('articles.index', compact('articles'));

})->name('articles.index');

Route::get('/articles/{article:slug}', function (Article $article) {

    return view('articles.show', compact('article'));

})->name('articles.show');

Route::get('/tier-lists', function () {

    $tierLists = TierList::latest()->paginate(12);

    return view('tierlists.index', compact('tierLists'));

})->name('tierlists.index');

Route::get('/tier-lists/{tierList}', function (TierList $tierList) {

    $tierList->load([
        'items.archetype',
        'items.featuredCard',
    ]);

    return view(
        'tierlists.show',
        compact('tierList')
    );

})->name('tierlists.show');

Route::get('/downloads', [DownloadController::class, 'index'])
    ->name('downloads.index');

Route::post('/downloads/{release}/track', [DownloadController::class, 'track'])
    ->middleware('throttle:60,1')
    ->name('downloads.track');

Route::middleware('guest')->group(function () {

    Route::get('/login',
        [AuthController::class,'showLogin']
    )->name('login');

    Route::post('/login',
        [AuthController::class,'login']
    )->middleware('throttle:5,1');

    Route::get('/register',
        [AuthController::class,'showRegister']
    )->name('register');

    Route::post('/register',
        [AuthController::class,'register']
    )->middleware('throttle:5,1');

    Route::get('/verify-otp',
        [AuthController::class,'showVerifyOtp']
    )->name('verify.otp');

    Route::post('/verify-otp',
        [AuthController::class,'verifyOtp']
    )->middleware('throttle:6,1')->name('verify.otp.post');

    Route::get('/forgot-password',
        [AuthController::class,'showForgotPassword']
    )->name('password.request');

    Route::post('/forgot-password',
        [AuthController::class,'sendResetOtp']
    )->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password',
        [AuthController::class,'showResetPassword']
    )->name('password.reset');

    Route::post('/reset-password',
        [AuthController::class,'resetPassword']
    )->middleware('throttle:5,1')->name('password.update');

});

Route::post('/logout',
    [AuthController::class,'logout']
)
->middleware('auth')
->name('logout');

Route::post('/bookmark/{deck}', function (Deck $deck) {

    abort_unless($deck->isPubliclyVisible(), 403, 'This deck is private and cannot be bookmarked.');

    $bookmark = Bookmark::where([
        'user_id' => auth()->id(),
        'deck_id' => $deck->id,
    ])->first();

    if ($bookmark) {

        $bookmark->delete();

        return back()->with(
            'success',
            'Bookmark removed successfully.'
        );

    }

    Bookmark::create([

        'user_id' => auth()->id(),

        'deck_id' => $deck->id,

    ]);

    return back()->with(
        'success',
        'Deck successfully bookmarked.'
    );

})
->middleware('auth')
->name('bookmark.store');

Route::get('/bookmarks', function () {

    $bookmarks = Bookmark::with('deck.archetype')
        ->where('user_id', auth()->id())
        ->whereHas('deck', fn ($query) => $query->publiclyVisible())
        ->latest()
        ->get();

    return view('bookmarks.index', compact('bookmarks'));

})
->middleware('auth')
->name('bookmarks.index');

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('profile');

    Route::post('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

});

Route::middleware('auth')->group(function () {

    Route::get('/quiz', [QuizController::class, 'index'])
        ->name('quiz.index');

    Route::get('/quiz/play', [QuizController::class, 'play'])
        ->name('quiz.play');

    Route::post('/quiz/result', [QuizController::class, 'result'])
        ->name('quiz.result');

});

Route::get('/cards/search', function (Illuminate\Http\Request $request) {

    $typeOrder = [
        'Normal Monster',
        'Normal Tuner Monster',
        'Ritual Monster',
        'Ritual Effect Monster',
        'Pendulum Effect Ritual Monster',
        'Effect Monster',
        'Flip Effect Monster',
        'Flip Tuner Effect Monster',
        'Tuner Monster',
        'Gemini Monster',
        'Spirit Monster',
        'Toon Monster',
        'Union Effect Monster',
        'Pendulum Normal Monster',
        'Pendulum Effect Monster',
        'Pendulum Flip Effect Monster',
        'Pendulum Tuner Effect Monster',
        'Fusion Monster',
        'Pendulum Effect Fusion Monster',
        'Synchro Monster',
        'Synchro Tuner Monster',
        'Synchro Pendulum Effect Monster',
        'XYZ Monster',
        'XYZ Pendulum Effect Monster',
        'Link Monster',
        'Spell Card',
        'Trap Card',
        'Skill Card',
        'Token',
    ];

    $query = Card::query();

    if ($request->filled('q')) {

        $query->where(
            'name',
            'like',
            '%' . $request->q . '%'
        );

    }

    if ($request->filled('type')) {

        $query->where('type', $request->type);

    }

    if ($request->filled('attribute')) {

        $query->where('attribute', $request->attribute);

    }

    if ($request->filled('level')) {

        $query->whereRaw(
            'CAST(JSON_EXTRACT(raw_data, "$.level") AS UNSIGNED) = ?',
            [(int) $request->level]
        );

    }

    if ($request->filled('gp_min')) {

        $query->where(
            'genesys_points',
            '>=',
            (int) $request->gp_min
        );

    }

    if ($request->filled('gp_max')) {

        $query->where(
            'genesys_points',
            '<=',
            (int) $request->gp_max
        );

    }

    switch ($request->input('sort')) {

        case 'name_asc':
            $query->orderBy('name');
            break;

        case 'name_desc':
            $query->orderByDesc('name');
            break;

        case 'gp_desc':
            $query->orderByDesc('genesys_points')
                ->orderBy('name');
            break;

        case 'gp_asc':
            $query->orderBy('genesys_points')
                ->orderBy('name');
            break;

        default:
            $placeholders = implode(',', array_fill(0, count($typeOrder), '?'));

            $query->orderByRaw(
                'FIELD(type, ' . $placeholders . ') = 0',
                $typeOrder
            )->orderByRaw(
                'FIELD(type, ' . $placeholders . ')',
                $typeOrder
            )->orderBy('name');
    }

    $cards = $query
        ->paginate(30)
        ->withQueryString();

    $types = Card::query()
        ->select('type')
        ->whereNotNull('type')
        ->distinct()
        ->pluck('type')
        ->sortBy(fn ($type) => array_search($type, $typeOrder, true) === false
            ? PHP_INT_MAX
            : array_search($type, $typeOrder, true))
        ->values();

    $attributes = Card::query()
        ->select('attribute')
        ->whereNotNull('attribute')
        ->distinct()
        ->orderBy('attribute')
        ->pluck('attribute');

    $levels = Card::query()
        ->selectRaw('DISTINCT CAST(JSON_EXTRACT(raw_data, "$.level") AS UNSIGNED) AS lvl')
        ->pluck('lvl')
        ->filter(fn ($level) => (int) $level > 0 && (int) $level <= 12)
        ->map(fn ($level) => (int) $level)
        ->unique()
        ->sort()
        ->values();

    return view(
        'cards.search',
        compact('cards', 'types', 'attributes', 'levels')
    );

})->name('cards.search');

Route::get('/cards/{card}', function (Card $card) {

    $card->load([
        'decks' => fn ($query) => $query->publiclyVisible(),
        'decks.archetype',
    ]);

    return view(
        'cards.show',
        compact('card')
    );

})->name('cards.show');