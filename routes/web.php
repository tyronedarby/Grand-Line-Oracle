<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPostController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ParticipationController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WikiController;
use App\Models\Entry;
use App\Models\EvidenceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/', [BrowseController::class, 'home'])->name('home');
Route::get('/leaderboard', [BrowseController::class, 'rankings'])->name('leaderboard');
Route::get('/pirates/{user:username_key}', [BrowseController::class, 'profile'])->name('profile');
Route::get('/wiki', WikiController::class)->middleware('throttle:45,1')->name('wiki');
Route::get('/wiki/articles/{page}', [WikiController::class, 'show'])->whereNumber('page')->name('wiki.articles.show');
Route::get('/search', [BrowseController::class, 'search'])->name('search');
Route::get('/preferences', [AccountController::class, 'settings'])->name('preferences');
Route::post('/preferences', [AccountController::class, 'spoilers'])->name('preferences.save');
Route::get('/policy/{page}', fn (string $page) => view('policy', compact('page')))
    ->whereIn('page', ['terms', 'privacy', 'guidelines', 'contact'])->name('policy');

Route::middleware('guest')->group(function () {
    Route::get('/username-availability', [AuthController::class, 'username'])->middleware('throttle:30,1')->name('username.available');
    Route::view('/login', 'auth.page', ['mode' => 'login'])->name('login');
    Route::view('/register', 'auth.page', ['mode' => 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:registration');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::view('/forgot-password', 'auth.recovery')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'emailReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.recovery', compact('token')))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/bookmarks', [AccountController::class, 'bookmarks'])->name('bookmarks');
    Route::get('/wallet', fn (Request $r) => view('wallet', ['transactions' => $r->user()->wallet->transactions()->latest('id')->paginate(20)]))->name('wallet');
    Route::get('/notifications', fn (Request $r) => view('notifications', ['items' => $r->user()->notifications()->paginate(20)]))->name('notifications');
    Route::post('/notifications/read', function (Request $r) {
        $r->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    })->name('notifications.read');
    Route::get('/settings', [AccountController::class, 'settings'])->name('settings');
    Route::post('/settings', [AccountController::class, 'update'])->name('settings.update');
    Route::delete('/settings', [AccountController::class, 'delete'])->name('settings.delete');
    Route::middleware('throttle:30,1')->group(function () {
        foreach (array_keys(Entry::MEMBER_ENTRY_TYPES) as $section) {
            Route::view("/{$section}/create", 'catalog.compose', ['section' => $section])->name("{$section}.create");
            Route::post("/{$section}", [ParticipationController::class, 'publish'])
                ->defaults('section', $section)->name("{$section}.publish");
        }
        Route::post('/{section}/{entry}/evidence', [EvidenceController::class, 'store'])
            ->whereIn('section', EvidenceImage::SECTIONS)->whereNumber('entry')->name('evidence.store');
        Route::view('/predictions/suggest', 'catalog.suggest')->name('predictions.suggest');
        Route::post('/predictions/suggest', [ParticipationController::class, 'suggest'])->name('suggestions.store');
        Route::post('/predictions/{entry}/commit', [ParticipationController::class, 'predict'])->whereNumber('entry')->name('predictions.commit');
        Route::post('/entries/{entry}/{action}', [ParticipationController::class, 'save'])->whereNumber('entry')->whereIn('action', ['vote', 'bookmark'])->name('entries.action');
        Route::post('/{section}/{entry}/comments', [ParticipationController::class, 'comment'])->whereIn('section', array_keys(Entry::SECTIONS))->whereNumber('entry')->name('comments.store');
    });
    Route::prefix('admin')->middleware('can:administer')->controller(AdminController::class)->group(function () {
        Route::get('/', 'index')->name('admin');
        Route::get('/accounts', [AdminAccountController::class, 'index'])->name('admin.accounts');
        Route::post('/accounts/{account}/status', [AdminAccountController::class, 'update'])
            ->whereNumber('account')->name('admin.accounts.update');
        Route::post('/accounts/{account}/berries', [AdminAccountController::class, 'creditWallet'])
            ->whereNumber('account')->name('admin.accounts.credit');
        Route::post('/entries', 'store')->name('admin.store');
        Route::get('/posts', [AdminPostController::class, 'index'])->name('admin.posts');
        Route::delete('/posts/{entry}', [AdminPostController::class, 'destroy'])->whereNumber('entry')->name('admin.posts.destroy');
        Route::get('/theories', 'reviewTheories')->name('admin.theories');
        Route::post('/theories/{entry}/confirm', 'confirmTheory')->whereNumber('entry')->name('admin.theories.confirm');
        Route::post('/markets/{market}/lock', 'lock')->name('admin.lock');
        Route::post('/markets/{market}/settle', 'settle')->name('admin.settle');
    });
});

Route::get('/{section}', [BrowseController::class, 'index'])->whereIn('section', array_keys(Entry::SECTIONS))->name('entries.index');
Route::get('/{section}/{entry}/evidence/{image}', [EvidenceController::class, 'show'])
    ->whereIn('section', EvidenceImage::SECTIONS)->whereNumber(['entry', 'image'])->name('evidence.show');
Route::get('/{section}/{entry}', [BrowseController::class, 'show'])->whereIn('section', array_keys(Entry::SECTIONS))->whereNumber('entry')->name('entries.show');
