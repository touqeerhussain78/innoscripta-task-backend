<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SourceController;
use App\Http\Controllers\Api\UserPreferenceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ── Authentication (public) ──────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me',      [AuthController::class, 'me']);
    });
});

// ── Articles (public) ────────────────────────────────────────────────────
Route::prefix('articles')->group(function () {
    Route::get('/',           [ArticleController::class, 'index']);
    Route::get('/categories', [ArticleController::class, 'categories']);
    Route::get('/authors',    [ArticleController::class, 'authors']);
    Route::get('/{id}',       [ArticleController::class, 'show'])->where('id', '[0-9]+');
});

// ── Sources & Providers (public) ─────────────────────────────────────────
Route::get('/sources',       [SourceController::class, 'index']);
Route::get('/sources/{id}',  [SourceController::class, 'show'])->where('id', '[0-9]+');
Route::get('/providers',     [SourceController::class, 'providers']);

// ── Authenticated endpoints ───────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    // Personalized article feed (merges prefs + request filters)
    Route::get('/articles/personalized', [ArticleController::class, 'personalized']);

    // User preferences CRUD
    Route::get('/preferences',    [UserPreferenceController::class, 'show']);
    Route::put('/preferences',    [UserPreferenceController::class, 'update']);
    Route::delete('/preferences', [UserPreferenceController::class, 'destroy']);
});
