<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\ScholarshipController as AdminScholarshipController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ScholarshipController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['latest' => \App\Models\Scholarship::approved()->orderByDesc('last_verified_at')->limit(3)->get()]))->name('home');
Route::get('/sitemap.xml', function () {
    $rows = collect([['loc' => url('/'), 'mod' => null], ['loc' => route('scholarships.index'), 'mod' => null], ['loc' => route('privacy'), 'mod' => null], ['loc' => route('about'), 'mod' => null]])
        ->merge(\App\Models\Scholarship::approved()->get(['id', 'last_verified_at'])->map(fn ($s) => ['loc' => route('scholarships.show', $s->id), 'mod' => $s->last_verified_at?->format('Y-m-d')]));
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        .$rows->map(fn ($r) => '<url><loc>'.e($r['loc']).'</loc>'.($r['mod'] ? '<lastmod>'.$r['mod'].'</lastmod>' : '').'</url>')->implode('').'</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml']);
})->name('sitemap');
Route::get('/robots.txt', function () {
    $body = "User-agent: *\n";
    foreach (['/admin', '/dashboard', '/applications', '/profile', '/matches', '/notifications', '/submit', '/submissions', '/lang/'] as $d) {
        $body .= "Disallow: $d\n";
    }
    $body .= "\nSitemap: ".route('sitemap')."\n";

    return response($body, 200, ['Content-Type' => 'text/plain']);
})->name('robots');
Route::get('/scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
Route::get('/scholarships/{scholarship}', [ScholarshipController::class, 'show'])->whereNumber('scholarship')->name('scholarships.show');
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/about', 'about')->name('about');
Route::get('/lang/{locale}', [LocaleController::class, 'update'])->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications', [ApplicationController::class, 'store'])->name('applications.store');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->whereNumber('application')->name('applications.show');
    Route::get('/applications/{application}/calendar.ics', [ApplicationController::class, 'calendar'])->whereNumber('application')->name('applications.calendar');
    Route::get('/applications/{application}/print', [ApplicationController::class, 'print'])->whereNumber('application')->name('applications.print');
    Route::put('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');
    Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
    Route::post('/applications/{application}/items', [ApplicationController::class, 'addItem'])->name('applications.items.store');
    Route::patch('/applications/{application}/items/{item}', [ApplicationController::class, 'toggleItem'])->name('applications.items.toggle');
    Route::delete('/applications/{application}/items/{item}', [ApplicationController::class, 'deleteItem'])->name('applications.items.destroy');

    Route::post('/scholarships/{scholarship}/report', [\App\Http\Controllers\ReportController::class, 'store'])->whereNumber('scholarship')->middleware('throttle:10,60')->name('scholarships.report');
    Route::get('/password', [\App\Http\Controllers\PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [\App\Http\Controllers\PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/matches', [MatchController::class, 'index'])->name('matches.index');
    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/submit', [SubmissionController::class, 'create'])->name('submissions.create');
    Route::post('/submit', [SubmissionController::class, 'store'])->middleware('throttle:10,60')->name('submissions.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::resource('scholarships', AdminScholarshipController::class)->except('show');
        Route::get('users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
        Route::post('users/{user}/password', [\App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->middleware('throttle:20,1')->name('users.password');
        Route::patch('scholarships/{scholarship}/status', [AdminScholarshipController::class, 'setStatus'])->name('scholarships.status');
    });
});
