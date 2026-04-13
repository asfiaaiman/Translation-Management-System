<?php

use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\TranslationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    });

    Route::middleware('throttle:api')->group(function (): void {
        Route::prefix('translations')->name('translations.')->group(function (): void {
            Route::get('/export', [TranslationController::class, 'export'])->name('export');
            Route::get('/export-with-metadata', [TranslationController::class, 'exportWithMetadata'])->name('export-with-metadata');
            Route::get('/locales', [TranslationController::class, 'locales'])->name('locales');
            Route::get('/search', [TranslationController::class, 'search'])->name('search');
        });

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

            Route::prefix('translations')->name('translations.')->group(function (): void {
                Route::post('/', [TranslationController::class, 'store'])->name('store');
                Route::get('/{translation}', [TranslationController::class, 'show'])->name('show');
                Route::put('/{translation}', [TranslationController::class, 'update'])->name('update');
                Route::delete('/{translation}', [TranslationController::class, 'destroy'])->name('destroy');
            });

            Route::get('/user', function (Request $request) {
                return response()->json([
                    'success' => true,
                    'data' => $request->user()->only(['id', 'name', 'email', 'created_at']),
                ]);
            })->name('user');
        });
    });
});
