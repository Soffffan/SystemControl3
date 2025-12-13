<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IssController;
use App\Http\Controllers\OsdrController;
use App\Http\Controllers\JwstController;
use App\Http\Controllers\TelemetryController;
use App\Http\Controllers\AstroController;
use App\Http\Controllers\CmsController;
use App\Http\Controllers\ProxyController;
use App\Http\Controllers\TestController;

// Главная страница
Route::get('/', fn() => redirect('/dashboard'));

// Основные страницы (контексты)
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/iss', [IssController::class, 'index']);
Route::get('/osdr', [OsdrController::class, 'index']);
Route::get('/jwst', [JwstController::class, 'index']);
Route::get('/telemetry', [TelemetryController::class, 'index']);
Route::get('/astronomy', [AstroController::class, 'meteorShowersPage']);
Route::get('/test-rust', [TestController::class, 'testRustConnection']);

// API прокси
Route::get('/api/iss/last', [ProxyController::class, 'last']);
Route::get('/api/iss/trend', [ProxyController::class, 'trend']);
Route::get('/api/jwst/feed', [DashboardController::class, 'jwstFeed']);
Route::get('/api/astro/events', [AstroController::class, 'events']);
Route::get('/meteors', [AstroController::class, 'meteorShowersPage'])->name('meteors.page');
Route::get('/api/meteor-showers', [AstroController::class, 'meteorShowersApi'])->name('meteors.api');
// CMS
Route::get('/page/{slug}', [CmsController::class, 'page']);