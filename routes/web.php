<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdFrameController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\ApplyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\EmployerJobController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedJobController;
use App\Http\Controllers\SearchSuggestionsController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\CountSiteVisitor;
use App\Http\Middleware\ServeMarkdownToAgents;
use App\Http\Middleware\TrackEngagement;
use App\Services\LandingPages;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Ad frames are not page views: keep them out of the visitor and engagement counters.
Route::get('/ad-frame/{size}', AdFrameController::class)
    ->where('size', '[0-9]{2,3}x[0-9]{2,3}')
    ->withoutMiddleware([CountSiteVisitor::class, TrackEngagement::class, ServeMarkdownToAgents::class])
    ->name('ads.frame');

Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
Route::get('/search/suggestions', [SearchSuggestionsController::class, 'query'])->name('search.suggestions')->middleware('throttle:60,1');
Route::get('/search/locations', [SearchSuggestionsController::class, 'location'])->name('search.locations')->middleware('throttle:60,1');
Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/jobs/{job}/before-you-apply', [JobController::class, 'insights'])->name('jobs.insights');
Route::get('/jobs/{job}/apply', [ApplyController::class, 'review'])->name('jobs.apply');
Route::get('/jobs/{job}/go', [ApplyController::class, 'go'])->middleware('throttle:60,1')->name('jobs.go');
Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/post-a-job', [EmployerJobController::class, 'create'])->name('employer.create');

Route::get('/profile/step/{step}', [ProfileController::class, 'show'])->whereIn('step', ['1', '2', '3'])->name('profile.step');
Route::post('/profile/step/{step}', [ProfileController::class, 'store'])->whereIn('step', ['1', '2', '3'])
    ->middleware('throttle:30,1')->name('profile.store');
Route::get('/profile/done/{profile}', [ProfileController::class, 'done'])->name('profile.done');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/jobs/{job}/save', [SavedJobController::class, 'toggle'])->middleware('throttle:60,1')->name('jobs.save');

    Route::post('/post-a-job', [EmployerJobController::class, 'store'])->middleware('throttle:10,60')->name('employer.store');

    Route::prefix('account/jobs')->name('account.jobs.')->controller(EmployerJobController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{job}/edit', 'edit')->name('edit');
        Route::put('/{job}', 'update')->middleware('throttle:20,60')->name('update');
        Route::post('/{job}/close', 'close')->name('close');
    });

    Route::prefix('account')->name('account.')->controller(AccountController::class)->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/profile', 'editProfile')->name('profile');
        Route::put('/profile', 'updateProfile')->name('profile.update');
        Route::get('/saved', 'saved')->name('saved');
        Route::get('/settings', 'settings')->name('settings');
        Route::put('/password', 'updatePassword')->name('password');
        Route::delete('/', 'destroy')->name('destroy');
    });
});

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/help', [HelpController::class, 'index'])->name('help.index');
Route::get('/{landing}', [JobController::class, 'landing'])->whereIn('landing', (new LandingPages)->slugs())->name('landing');
Route::get('/help/{slug}', [HelpController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('help.show');

Route::middleware('signed')->group(function () {
    Route::get('/alerts/unsubscribe/{profile}', [AlertController::class, 'confirm'])->name('alerts.unsubscribe');
    Route::post('/alerts/unsubscribe/{profile}', [AlertController::class, 'unsubscribe'])->middleware('throttle:30,1');
});

Route::controller(SeoController::class)->group(function () {
    Route::get('/ads.txt', 'adsTxt')->name('ads.txt');
    Route::get('/robots.txt', 'robots')->name('robots');
    Route::get('/llms.txt', 'llmsText')->name('llms');
    Route::get('/sitemap.xml', 'index')->name('sitemap');
    Route::get('/sitemaps/pages.xml', 'pages')->name('sitemap.pages');
    Route::get('/sitemaps/jobs-{page}.xml', 'jobs')->whereNumber('page')->name('sitemap.jobs');

    if ($indexNowKey = config('seo.indexnow.key')) {
        Route::get('/'.$indexNowKey.'.txt', 'indexNowKey')->name('indexnow.key');
    }
});
