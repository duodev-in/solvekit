<?php

use App\Http\Controllers\BiologyController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ChemistryController;
use App\Http\Controllers\ConstructionController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\ConversionController;
use App\Http\Controllers\EcologyController;
use App\Http\Controllers\EverydayController;
use App\Http\Controllers\FeatureRequestController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MathController;
use App\Http\Controllers\OtherController;
use App\Http\Controllers\PhysicsController;
use App\Http\Controllers\ReportBugController;
use App\Http\Controllers\ReportStatusController;
use App\Http\Controllers\SearchIndexController;
use App\Http\Controllers\SiteRatingController;
use App\Http\Controllers\SportsController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\AuthController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\SiteRatingController as AdminSiteRatingController;
use App\Http\Controllers\SuperAdmin\UserController;
use App\Http\Controllers\TechnologyController;
use Illuminate\Support\Facades\Route;

/**
 * Registers a calculator section: its index page and one route per tool listed in its config.
 * The URL prefix defaults to the section name.
 *
 * @param  class-string  $controller
 */
$registerCalculatorSection = function (string $section, string $controller, ?string $prefix = null): void {
    Route::prefix($prefix ?? $section)->group(function () use ($section, $controller) {
        Route::get('/', [$controller, 'index'])->name("{$section}.index");

        foreach (config("{$section}.categories", []) as $category) {
            $categorySlug = $category['slug'] ?? null;
            $tools = $category['tools'] ?? [];

            if (! is_string($categorySlug) || $categorySlug === '' || ! is_array($tools)) {
                continue;
            }

            foreach ($tools as $tool) {
                $toolSlug = $tool['slug'] ?? null;
                $routeName = $tool['route_name'] ?? null;
                $toolKey = $tool['key'] ?? null;

                if (! is_string($toolSlug) || $toolSlug === '' || ! is_string($routeName) || $routeName === '' || ! is_string($toolKey) || $toolKey === '') {
                    continue;
                }

                Route::get("/{$categorySlug}/{$toolSlug}", [$controller, 'show'])
                    ->defaults('calculator', $toolKey)
                    ->name($routeName);
            }
        }
    });
};

$registerCalculatorSection('conversion', ConversionController::class);
$registerCalculatorSection('biology', BiologyController::class);
$registerCalculatorSection('chemistry', ChemistryController::class);
$registerCalculatorSection('construction', ConstructionController::class);
$registerCalculatorSection('ecology', EcologyController::class);
$registerCalculatorSection('everyday', EverydayController::class, 'everyday-life');
$registerCalculatorSection('finance', FinanceController::class);
$registerCalculatorSection('food', FoodController::class);
$registerCalculatorSection('health', HealthController::class);
$registerCalculatorSection('math', MathController::class);
$registerCalculatorSection('physics', PhysicsController::class);
$registerCalculatorSection('sports', SportsController::class);
$registerCalculatorSection('statistics', StatisticsController::class);
$registerCalculatorSection('technology', TechnologyController::class);
$registerCalculatorSection('other', OtherController::class);

Route::get('/', HomeController::class)->name('home');
Route::get('/search-index.json', SearchIndexController::class)->name('search.index');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/sitemap.xml', [BlogController::class, 'sitemap'])->name('blog.sitemap');
Route::get('/blog/feed', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[A-Za-z0-9_-]{1,255}')->name('blog.show');

Route::get('/reports/{token}', [ReportStatusController::class, 'show'])->name('reports.show');
Route::post('/reports/{token}/comments', [ReportStatusController::class, 'comment'])->middleware('throttle:5,1')->name('reports.comments.store');

Route::post('/ratings', [SiteRatingController::class, 'store'])->middleware('throttle:6,1')->name('ratings.store');
Route::post('/ratings/{rating}/comment', [SiteRatingController::class, 'comment'])->whereNumber('rating')->middleware('throttle:6,1')->name('ratings.comment');

Route::get('/report-a-bug', [ReportBugController::class, 'create'])->name('report-bug.create');
Route::post('/report-a-bug', [ReportBugController::class, 'store'])->middleware('throttle:5,1')->name('report-bug.store');
Route::get('/request-a-feature', [FeatureRequestController::class, 'create'])->name('feature-request.create');
Route::post('/request-a-feature', [FeatureRequestController::class, 'store'])->middleware('throttle:5,1')->name('feature-request.store');
Route::get('/contact', [ContactMessageController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactMessageController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/email/verify', [AuthController::class, 'verificationNotice'])->name('verification.notice');
        Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
            ->middleware('signed')
            ->name('email.verify');
        Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1')
            ->name('verification.send');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });

    Route::middleware('admin.access')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status.update');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::get('/profile', [App\Http\Controllers\SuperAdmin\ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [App\Http\Controllers\SuperAdmin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [App\Http\Controllers\SuperAdmin\ProfileController::class, 'updatePassword'])->name('profile.password.update');
        Route::delete('/profile', [App\Http\Controllers\SuperAdmin\ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::get('/ratings', [AdminSiteRatingController::class, 'index'])->name('site-ratings.index');
    });
});

Route::get('/email/verify', fn () => redirect()->route('admin.verification.notice'))
    ->middleware('auth')
    ->name('verification.notice');
Route::get('/admin/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
    ->middleware(['auth', 'signed'])
    ->name('verification.verify');
