<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SearchLogController;
use App\Http\Controllers\Api\V1\CategoryController as V1CategoryController;
use App\Http\Controllers\Api\V1\ChatbotController;
use App\Http\Controllers\Api\V1\HealthController as V1HealthController;
use App\Http\Controllers\Api\V1\ProductController as V1ProductController;
use App\Http\Controllers\Api\V1\SearchLogController as V1SearchLogController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/analytics/search-logs', [SearchLogController::class, 'store'])->middleware('throttle:30,1');

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', V1HealthController::class)->name('health');
    Route::get('/products', [V1ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{id}', [V1ProductController::class, 'show'])->name('products.show');
    Route::get('/categories', [V1CategoryController::class, 'index'])->name('categories.index');
    Route::post('/analytics/search-logs', [V1SearchLogController::class, 'store'])
        ->middleware('throttle:30,1')->name('analytics.search-logs.store');
    Route::post('/chatbot/ask', [ChatbotController::class, 'ask'])
        ->middleware('throttle:chatbot')->name('chatbot.ask');
});
