<?php

use App\Http\Controllers\Api\AgentApiController;
use App\Http\Controllers\Api\GuideApiController;
use App\Http\Controllers\Api\PropertyApiController;
use App\Http\Controllers\Api\SellerRequestApiController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NewsletterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PropertyKoi API Routes (v1)
|--------------------------------------------------------------------------
|
| Secure API endpoints for external tools, AI publishing workflows,
| Google Sheets sync, Agent directory, and automated property orchestration.
|
*/

Route::prefix('v1')->group(function () {

    // Localization API
    Route::post('/locale', [LocaleController::class, 'apiSetLocale'])->name('api.locale.set');

    // Public / Read-Only Knowledge Hub API Endpoints
    Route::get('/guides', [GuideApiController::class, 'index'])->name('api.v1.guides.index');
    Route::get('/guides/topics', [GuideApiController::class, 'topics'])->name('api.v1.guides.topics');
    Route::get('/guides/{identifier}', [GuideApiController::class, 'show'])->name('api.v1.guides.show');

    // Protected API Endpoints (API Key / Admin Token Required)
    Route::middleware(['api.auth', 'all.countries'])->group(function () {
        // 1. Guides Management
        Route::post('/guides/check-uniqueness', [GuideApiController::class, 'checkUniqueness'])->name('api.v1.guides.check-uniqueness');
        Route::post('/guides', [GuideApiController::class, 'store'])->name('api.v1.guides.store');
        Route::match(['put', 'patch'], '/guides/{identifier}', [GuideApiController::class, 'update'])->name('api.v1.guides.update');
        Route::delete('/guides/{identifier}', [GuideApiController::class, 'destroy'])->name('api.v1.guides.destroy');

        // 2. Properties Management (Google Sheets & Gemini AI Ingestion)
        Route::get('/properties', [PropertyApiController::class, 'index'])->name('api.v1.properties.index');
        Route::post('/properties', [PropertyApiController::class, 'store'])->name('api.v1.properties.store');
        Route::post('/properties/bulk', [PropertyApiController::class, 'bulk'])->name('api.v1.properties.bulk');
        Route::match(['put', 'patch', 'post'], '/properties/{identifier}', [PropertyApiController::class, 'update'])->name('api.v1.properties.update');

        // 3. Agents & Owners Directory Management
        Route::get('/agents', [AgentApiController::class, 'index'])->name('api.v1.agents.index');
        Route::post('/agents', [AgentApiController::class, 'store'])->name('api.v1.agents.store');
        Route::get('/agents/{id}', [AgentApiController::class, 'show'])->name('api.v1.agents.show');

        // 4. Seller Property Requests (Voice-First / Multi-Clip CRUD & File Streaming)
        Route::get('/seller-requests', [SellerRequestApiController::class, 'index'])->name('api.v1.seller-requests.index');
        Route::post('/seller-requests/bulk-fetch', [SellerRequestApiController::class, 'bulkFetch'])->name('api.v1.seller-requests.bulk-fetch');
        Route::post('/seller-requests/bulk-status', [SellerRequestApiController::class, 'bulkStatus'])->name('api.v1.seller-requests.bulk-status');
        Route::post('/seller-requests', [SellerRequestApiController::class, 'store'])->name('api.v1.seller-requests.store');
        Route::get('/seller-requests/{identifier}/files/{type}/{index?}', [SellerRequestApiController::class, 'streamFile'])
            ->where('type', 'audio|media')
            ->name('api.v1.seller-requests.file');
        Route::get('/seller-requests/{identifier}', [SellerRequestApiController::class, 'show'])->name('api.v1.seller-requests.show');
        Route::match(['put', 'patch'], '/seller-requests/{identifier}', [SellerRequestApiController::class, 'update'])->name('api.v1.seller-requests.update');
        Route::delete('/seller-requests/{identifier}', [SellerRequestApiController::class, 'destroy'])->name('api.v1.seller-requests.destroy');

        // 5. System Settings
        Route::get('/settings/watermark', [PropertyApiController::class, 'watermarkSettings'])->name('api.v1.settings.watermark');

        // 6. AI Guide Newsletter Dispatch (with optional custom context-matched CTA)
        Route::post('/newsletter/dispatch-guide', [NewsletterController::class, 'apiDispatchGuide'])->name('api.v1.newsletter.dispatch-guide');
    });

});

// Newsletter Public API (Form Submit, Open Pixel, One-Click Unsubscribe, Cron Tick)
Route::prefix('newsletter')->group(function () {
    Route::post('/forms/{key}/submit', [NewsletterController::class, 'submit']);
    Route::post('/unsubscribe/{token}', [NewsletterController::class, 'oneClickUnsubscribe']);
    Route::get('/open/{token}.gif', [NewsletterController::class, 'openPixel']);
});
Route::get('/cron/newsletter-tick', [NewsletterController::class, 'cronTick']);
