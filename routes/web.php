<?php

use App\Http\Controllers\Admin\AgentController as AdminAgentController;
use App\Http\Controllers\Admin\BuyerController as AdminBuyerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DemandController as AdminDemandController;
use App\Http\Controllers\Admin\DocsController as AdminDocsController;
use App\Http\Controllers\Admin\GuideCommentController as AdminGuideCommentController;
use App\Http\Controllers\Admin\GuideController as AdminGuideController;
use App\Http\Controllers\Admin\GuidePdfExportController as AdminGuidePdfExportController;
use App\Http\Controllers\Admin\InternationalPropertyController as AdminInternationalPropertyController;
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\Admin\MarketSettingsController as AdminMarketSettingsController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\Newsletter\CampaignController;
use App\Http\Controllers\Admin\Newsletter\ContactController;
use App\Http\Controllers\Admin\Newsletter\ContactListController;
use App\Http\Controllers\Admin\Newsletter\DashboardController;
use App\Http\Controllers\Admin\Newsletter\FormController;
use App\Http\Controllers\Admin\Newsletter\ImportController;
use App\Http\Controllers\Admin\Newsletter\SettingsController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\RevenueController as AdminRevenueController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SheetImporterController;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Admin\VisitController as AdminVisitController;
use App\Http\Controllers\Admin\VoiceSubmissionController as AdminVoiceSubmissionController;
use App\Http\Controllers\Admin\WpImportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerDashboardController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\ChahidaController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\InternationalCalculatorController;
use App\Http\Controllers\InternationalDemandController;
use App\Http\Controllers\InternationalPropertyController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\ValuationController;
use App\Http\Controllers\VoiceSellController;
use App\Services\BuyerDemandMatchService;
use App\Services\ExchangeRateSyncService;
use App\Services\GoogleSheetSyncService;
use App\Services\MarketFactSourceWatcher;
use App\Services\MarketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ==========================================
// 0. WORDPRESS-LIKE WEB GUI INSTALLER
// ==========================================
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'index'])->name('index');
    Route::post('/test-db', [InstallController::class, 'testDb'])->name('test-db');
    Route::post('/run', [InstallController::class, 'run'])->name('run');
    Route::get('/success', [InstallController::class, 'success'])->name('success');
});

// ==========================================
// 1. HOME & MARKETPLACE CATALOGS & LOCALIZATION
// ==========================================
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{areaSlug}', [PropertyController::class, 'areaTypeLanding'])->name('properties.area');
Route::get('/properties/{areaSlug}/{typeSlug}', [PropertyController::class, 'areaTypeLanding'])->name('properties.area-type');
Route::get('/land-search', [PropertyController::class, 'landSearch'])->name('properties.land');
Route::get('/flat-search', [PropertyController::class, 'flatSearch'])->name('properties.flat');
Route::get('/commercial-search', [PropertyController::class, 'commercialSearch'])->name('properties.commercial');
Route::get('/land-share-search', [PropertyController::class, 'shareSearch'])->name('properties.share');
Route::get('/building-search', [PropertyController::class, 'buildingSearch'])->name('properties.building');
Route::redirect('/house-search', '/building-search', 301);

// ==========================================
// 2. SINGLE PROPERTY DETAIL & LEADS
// ==========================================
Route::get('/property/{slug}', [PropertyController::class, 'show'])->name('property.show');
Route::post('/property/{slug}/book-visit', [InteractionController::class, 'bookVisit'])->name('property.book-visit');
Route::post('/property/{slug}/lead', [InteractionController::class, 'submitLead'])->name('property.lead');
Route::get('/property-slots/available', [InteractionController::class, 'getAvailableSlots'])->name('property.slots.available');
Route::post('/property/{slug}/track-whatsapp', [InteractionController::class, 'trackWhatsApp'])->name('property.track-whatsapp');
Route::post('/api/live-chat/track', [InteractionController::class, 'trackLiveChat'])->name('live-chat.track');
Route::post('/property/{slug}/review', [InteractionController::class, 'submitReview'])->name('property.review');

// ==========================================
// 3. SELL BY VOICE (PUBLIC FRICTIONLESS FUNNEL) & ADMIN PROPERTY FORM
// ==========================================
Route::get('/sell-by-voice', [VoiceSellController::class, 'index'])->name('voice-sell.index');
Route::post('/sell-by-voice', [VoiceSellController::class, 'storeInitial'])->name('voice-sell.store');
Route::post('/sell-by-voice/media', [VoiceSellController::class, 'uploadMedia'])->name('voice-sell.media');
Route::post('/sell-by-voice/finish', [VoiceSellController::class, 'finalize'])->name('voice-sell.finish');

// Property Creation / Editing Form - Strictly Restricted to Admin
Route::middleware(['auth', 'admin.access', 'all.countries'])->group(function () {
    Route::get('/sell-property', [PropertyController::class, 'create'])->name('property.create');
    Route::post('/sell-property', [PropertyController::class, 'store'])->name('property.store');
    Route::get('/sell-property/{property}/edit', [PropertyController::class, 'edit'])->name('property.edit');
    Route::post('/sell-property/{property}', [PropertyController::class, 'update'])->name('property.update');
    Route::delete('/sell-property/media/{media}', [PropertyController::class, 'deleteMedia'])->name('property.media.delete');
    Route::post('/upload/clipboard-image', [UploadController::class, 'uploadImage'])->name('upload.clipboard');
});

// ==========================================
// 4. BUYER DEMANDS / CHAHIDA & UNSUBSCRIBE
// ==========================================
Route::get('/chahida', [ChahidaController::class, 'index'])->name('chahida.index');
Route::post('/chahida', [ChahidaController::class, 'store'])->name('chahida.store');
Route::post('/chahida/voice', [ChahidaController::class, 'storeVoice'])->middleware('throttle:15,1')->name('chahida.voice-store');
Route::get('/chahida/{code}', [ChahidaController::class, 'show'])->name('chahida.show');
Route::get('/chahida/unsubscribe/{token}', [ChahidaController::class, 'unsubscribe'])->name('demand.unsubscribe');
Route::match(['get', 'post'], '/chahida/unsubscribe/{token}/delete', [ChahidaController::class, 'deleteByToken'])->name('demand.delete-by-token');

// Telegram 1-Click Connect & Deep Linking
Route::get('/telegram/connect/{code}', [TelegramController::class, 'connect'])->name('telegram.connect');
Route::get('/chahida/{code}/telegram-status', [TelegramController::class, 'checkDemandStatus'])->name('telegram.status');
Route::match(['get', 'post'], '/api/telegram/webhook', [TelegramController::class, 'handleWebhook'])->name('telegram.webhook');
Route::post('/api/telegram/set-webhook', [TelegramController::class, 'setWebhook'])->name('telegram.set-webhook');

// ==========================================
// 5. COMPARE, MAP VIEW, SHORTLIST
// ==========================================
Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::match(['get', 'post'], '/compare/data', [CompareController::class, 'data'])->name('compare.data');
Route::get('/map-view', [PortalController::class, 'mapView'])->name('map.view');
Route::get('/shortlist', [PortalController::class, 'shortlist'])->name('shortlist');
Route::match(['get', 'post'], '/shortlist/data', [PortalController::class, 'shortlistData'])->name('shortlist.data');

// ==========================================
// 5.0 INTERNATIONAL MARKETS (Turkey / Malaysia) — content/INTERNATIONAL_EXPANSION_ROADMAP.md
// Bangla: /turkey/...  English: /en/turkey/...  (URL decides language for SEO / hreflang)
// ==========================================
$internationalMarkets = MarketService::internationalSlugs();
foreach (['bn' => '', 'en' => 'en'] as $urlLocale => $urlPrefix) {
    Route::prefix($urlPrefix)
        ->name($urlLocale === 'bn' ? 'intl.' : 'intl.en.')
        ->middleware('url.locale:'.$urlLocale)
        ->group(function () use ($internationalMarkets) {
            Route::get('/{market}', [InternationalPropertyController::class, 'hub'])
                ->whereIn('market', $internationalMarkets)->name('hub');
            Route::get('/{market}/property/{slug}', [InternationalPropertyController::class, 'show'])
                ->whereIn('market', $internationalMarkets)->name('show');
            Route::get('/{market}/guides', [InternationalPropertyController::class, 'guides'])
                ->whereIn('market', $internationalMarkets)->name('guides');
            Route::get('/{market}/cost-calculator', [InternationalCalculatorController::class, 'cost'])
                ->whereIn('market', $internationalMarkets)->name('calculator.cost');
            Route::get('/{market}/rental-yield-calculator', [InternationalCalculatorController::class, 'rentalYield'])
                ->whereIn('market', $internationalMarkets)->name('calculator.yield');
            Route::get('/{market}/chahida', [InternationalDemandController::class, 'create'])
                ->whereIn('market', $internationalMarkets)->name('chahida');
            Route::get('/{market}/{city}', [InternationalPropertyController::class, 'city'])
                ->whereIn('market', $internationalMarkets)->where('city', '[a-z0-9-]+')->name('city');
        });
}
Route::post('/{market}/chahida', [InternationalDemandController::class, 'store'])
    ->whereIn('market', $internationalMarkets)
    ->middleware('throttle:10,1')
    ->name('intl.chahida.store');
Route::post('/{market}/property/{slug}/inquiry', [InternationalPropertyController::class, 'inquiry'])
    ->whereIn('market', $internationalMarkets)
    ->middleware('throttle:10,1')
    ->name('intl.inquiry');

// ==========================================
// 5.1 KNOWLEDGE HUB / GUIDES, CALCULATORS & VALUATION
// ==========================================
Route::get('/aftabnagar-property-guide', [GuideController::class, 'aftabnagarGuide'])->name('guides.aftabnagar');
Route::redirect('/aftabnagar', '/aftabnagar-property-guide', 301);
Route::redirect('/aftabnagar-plot-price', '/aftabnagar-property-guide', 301);
Route::redirect('/aftabnagar-flat-price', '/aftabnagar-property-guide', 301);

Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/author/{slug?}', [GuideController::class, 'authorProfile'])->name('author.show');
Route::get('/guides/{slug}', [GuideController::class, 'show'])->name('guides.show');

// Newsletter Public Routes (Subscribe Page, Confirm, Unsubscribe, Iframe Form)
Route::get('/newsletter', [NewsletterController::class, 'subscribePage'])->name('newsletter.subscribe');
Route::get('/newsletter/form/{key}', [NewsletterController::class, 'iframeForm'])->name('newsletter.iframe-form');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribePage'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribeSubmit'])->name('newsletter.unsubscribe.submit');
Route::post('/guides/{slug}/comments', [GuideController::class, 'storeComment'])->name('guides.comments.store');

Route::get('/calculators', [CalculatorController::class, 'index'])->name('calculators.index');
Route::get('/calculators/registration', [CalculatorController::class, 'registration'])->name('calculators.registration');
Route::get('/calculators/land-share-roi', [CalculatorController::class, 'landShareRoi'])->name('calculators.land-share');
Route::get('/calculators/rajuk-far', [CalculatorController::class, 'rajukFar'])->name('calculators.rajuk-far');

Route::get('/valuation', [ValuationController::class, 'index'])->name('valuation.index');
Route::match(['get', 'post'], '/api/valuation/estimate', [ValuationController::class, 'estimate'])->name('valuation.estimate');

// ==========================================
// 6. AUTHENTICATION, REGISTRATION & GOOGLE OAUTH (SLUG: /appcenter)
// ==========================================
Route::get('/appcenter', [AuthController::class, 'showLogin'])->name('login');
Route::post('/appcenter', [AuthController::class, 'login']);
Route::get('/appcenter/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/appcenter/register', [AuthController::class, 'register']);
Route::post('/appcenter/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/appcenter/login-register', [AuthController::class, 'showLogin'])->name('login-register');

// Email Activation Link & OTP verification
Route::get('/email/verify/{token}', [AuthController::class, 'verifyEmail'])->name('auth.verify-email');
Route::post('/email/resend', [AuthController::class, 'resendVerification'])->name('auth.resend-verification');
Route::post('/email/verify-code', [AuthController::class, 'verifyEmailCode'])->name('auth.verify-code');

// Google / Gmail OAuth
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::post('/auth/google/mock', [AuthController::class, 'handleGoogleMockLogin'])->name('auth.google.mock');

// Magic Links
Route::get('/auth/magic/{token}', [AuthController::class, 'magicLogin'])->name('auth.magic');

// ==========================================
// 7. USER PORTALS & BUYER DASHBOARD
// ==========================================
Route::get('/agent-portal', fn () => redirect()->route('buyer.dashboard'))->name('agent.portal');

Route::middleware('auth')->prefix('buyer-dashboard')->group(function () {
    Route::get('/', [BuyerDashboardController::class, 'index'])->name('buyer.dashboard');
    Route::post('/profile', [BuyerDashboardController::class, 'updateProfile'])->name('buyer.dashboard.profile');
    Route::post('/favorite/toggle', [BuyerDashboardController::class, 'toggleFavorite'])->name('buyer.dashboard.fav.toggle');
    Route::post('/favorite/remove', [BuyerDashboardController::class, 'removeFavorite'])->name('buyer.dashboard.fav.remove');
    Route::post('/demand', [BuyerDashboardController::class, 'storeDemand'])->name('buyer.dashboard.demand.store');
    Route::post('/demand/toggle', [BuyerDashboardController::class, 'toggleDemandStatus'])->name('buyer.dashboard.demand.toggle');
    Route::post('/demand/delete', [BuyerDashboardController::class, 'deleteDemand'])->name('buyer.dashboard.demand.delete');
    Route::post('/demand/cron', [BuyerDashboardController::class, 'runDemandMatchCron'])->name('buyer.dashboard.demand.cron');
    Route::get('/property/{property}', [BuyerDashboardController::class, 'getPropertyForEdit'])->name('buyer.dashboard.property.get');
    Route::post('/property/{property}', [BuyerDashboardController::class, 'updateProperty'])->name('buyer.dashboard.property.update');
    Route::post('/property/{property}/media', [BuyerDashboardController::class, 'uploadPropertyMedia'])->name('buyer.dashboard.property.media.upload');
    Route::post('/property/{property}/media/{mediaId}/cover', [BuyerDashboardController::class, 'setCoverMedia'])->name('buyer.dashboard.property.media.cover');
    Route::delete('/property/{property}/media/{mediaId}', [BuyerDashboardController::class, 'deletePropertyMedia'])->name('buyer.dashboard.property.media.delete');
    Route::post('/property/{property}/media/{mediaId}/delete', [BuyerDashboardController::class, 'deletePropertyMedia'])->name('buyer.dashboard.property.media.delete.post');
});

// ==========================================
// 8. PUSH NOTIFICATION & SEO
// ==========================================
Route::post('/api/fcm/register-token', [InteractionController::class, 'registerFcmToken'])->name('fcm.register');
Route::get('/firebase-messaging-sw.js', function () {
    $path = public_path('firebase-messaging-sw.js');
    if (! file_exists($path)) {
        $path = public_path('assets/js/firebase-messaging-sw.js');
    }

    return response()->file($path, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
    ]);
});
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
// Duplicate of /sitemap.xml — consolidated (international roadmap Phase 0).
Route::redirect('/property-sitemap.xml', '/sitemap.xml', 301);
Route::get('/{key}.txt', [SitemapController::class, 'indexnow'])->where('key', '[a-zA-Z0-9_-]{16,64}');

// ==========================================
// 9. CRON WEBHOOK (HOSTTIER CPANEL)
// ==========================================
Route::get('/api/cron/match-demands', function (Request $request) {
    $secret = env('CRON_SECRET', 'propertykoi_cron_secret_2026');
    if ($request->query('key') !== $secret) {
        abort(403, 'Unauthorized cron key.');
    }
    $force = $request->boolean('force', false);
    $result = BuyerDemandMatchService::runDailyDemandMatching($force);

    return response()->json([
        'status' => 'success',
        'result' => $result,
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::get('/api/cron/sync-sheets', function (Request $request) {
    $secret = env('CRON_SECRET', 'propertykoi_cron_secret_2026');
    if ($request->query('key') !== $secret) {
        abort(403, 'Unauthorized cron key.');
    }
    $result = GoogleSheetSyncService::syncNow();

    return response()->json([
        'status' => ($result['success'] ?? false) ? 'success' : 'error',
        'result' => $result,
        'timestamp' => now()->toIso8601String(),
    ]);
});

// International FX rates (for hosts without a scheduler). Runs only when admin enabled auto sync.
Route::get('/api/cron/check-fact-sources', function (Request $request) {
    $secret = env('CRON_SECRET', 'propertykoi_cron_secret_2026');
    if ($request->query('key') !== $secret) {
        abort(403, 'Unauthorized cron key.');
    }

    return response()->json(['status' => 'success', 'result' => MarketFactSourceWatcher::run(), 'timestamp' => now()->toIso8601String()]);
});

Route::get('/api/cron/sync-fx', function (Request $request) {
    $secret = env('CRON_SECRET', 'propertykoi_cron_secret_2026');
    if ($request->query('key') !== $secret) {
        abort(403, 'Unauthorized cron key.');
    }
    if (! ExchangeRateSyncService::isEnabled()) {
        return response()->json(['status' => 'skipped', 'reason' => 'fx_auto_sync disabled']);
    }
    $result = ExchangeRateSyncService::sync();

    return response()->json([
        'status' => $result['success'] ? 'success' : 'error',
        'result' => $result,
        'timestamp' => now()->toIso8601String(),
    ]);
});

// ==========================================
// 10. ADMIN DASHBOARD & MANAGEMENT (PREFIX: backend)
// ==========================================
Route::prefix('backend')->name('admin.')->middleware(['admin.access', 'all.countries'])->group(function () {
    // 1. Dashboard
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // 1b. International markets (Turkey / Malaysia) — content/INTERNATIONAL_EXPANSION_ROADMAP.md
    Route::get('/international', [AdminInternationalPropertyController::class, 'index'])->name('international.index');
    Route::get('/international/create', [AdminInternationalPropertyController::class, 'create'])->name('international.create');
    Route::post('/international', [AdminInternationalPropertyController::class, 'store'])->name('international.store');
    Route::get('/international/markets', [AdminMarketSettingsController::class, 'index'])->name('international.markets');
    Route::post('/international/markets', [AdminMarketSettingsController::class, 'updateSettings'])->name('international.markets.update');
    Route::post('/international/rates/sync', [AdminMarketSettingsController::class, 'syncRates'])->name('international.rates.sync');
    Route::post('/international/facts', [AdminMarketSettingsController::class, 'storeFact'])->name('international.facts.store');
    Route::put('/international/facts/{fact}', [AdminMarketSettingsController::class, 'updateFact'])->name('international.facts.update');
    Route::delete('/international/facts/{fact}', [AdminMarketSettingsController::class, 'destroyFact'])->name('international.facts.destroy');
    Route::post('/international/facts/{fact}/reviewed', [AdminMarketSettingsController::class, 'markFactReviewed'])->name('international.facts.reviewed');
    Route::post('/international/facts/check-sources', [AdminMarketSettingsController::class, 'checkFactSources'])->name('international.facts.check');
    Route::get('/international/{property}/edit', [AdminInternationalPropertyController::class, 'edit'])->name('international.edit');
    Route::put('/international/{property}', [AdminInternationalPropertyController::class, 'update'])->name('international.update');
    Route::delete('/international/{property}', [AdminInternationalPropertyController::class, 'destroy'])->name('international.destroy');

    // 2. Properties Master Catalog & Private Directory
    Route::get('/properties', [AdminPropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/directory', [AdminPropertyController::class, 'directory'])->name('properties.directory');
    Route::get('/properties/{property}/quick-view', [AdminPropertyController::class, 'quickView'])->name('properties.quick-view');
    Route::get('/properties/create', [AdminPropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [AdminPropertyController::class, 'store'])->name('properties.store');
    Route::get('/properties/{property}/edit', [AdminPropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/properties/{property}', [AdminPropertyController::class, 'update'])->name('properties.update');
    Route::delete('/properties/{property}', [AdminPropertyController::class, 'destroy'])->name('properties.destroy');
    Route::post('/properties/bulk-delete', [AdminPropertyController::class, 'bulkDelete'])->name('properties.bulk-delete');
    Route::post('/properties/bulk-status', [AdminPropertyController::class, 'bulkStatus'])->name('properties.bulk-status');
    Route::match(['get', 'post'], '/properties/{property}/status', [AdminPropertyController::class, 'updateStatus'])->name('properties.status');
    Route::post('/properties/{property}/publish-live', [AdminPropertyController::class, 'publishToLive'])->name('properties.publish-live');
    Route::post('/properties/{property}/unpublish', [AdminPropertyController::class, 'unpublishToDirectory'])->name('properties.unpublish');
    Route::post('/properties/auto-assign', [AdminPropertyController::class, 'autoAssignInserters'])->name('properties.auto-assign');
    Route::post('/properties/{property}/fb-post', [AdminPropertyController::class, 'postToFacebook'])->name('properties.fb-post');
    Route::post('/properties/{property}/hidden-note', [AdminPropertyController::class, 'updateHiddenNote'])->name('properties.hidden-note');

    // 2.1 Property Guides & Articles Management
    Route::get('/guides/export', [AdminGuidePdfExportController::class, 'index'])->name('guides.export');
    Route::match(['get', 'post'], '/guides/export/generate', [AdminGuidePdfExportController::class, 'generate'])->name('guides.export.generate');
    Route::get('/guides/comments', [AdminGuideCommentController::class, 'index'])->name('guides.comments.index');
    Route::post('/guides/comments/{comment}/approve', [AdminGuideCommentController::class, 'approve'])->name('guides.comments.approve');
    Route::post('/guides/comments/{comment}/reject', [AdminGuideCommentController::class, 'reject'])->name('guides.comments.reject');
    Route::post('/guides/comments/{comment}/reply', [AdminGuideCommentController::class, 'reply'])->name('guides.comments.reply');
    Route::delete('/guides/comments/{comment}', [AdminGuideCommentController::class, 'destroy'])->name('guides.comments.destroy');
    Route::post('/guides/bulk-action', [AdminGuideController::class, 'bulkAction'])->name('guides.bulk-action');
    Route::post('/guides/publish-live', [AdminGuideController::class, 'publishLive'])->name('guides.publish-live');
    Route::post('/guides/publish-settings', [AdminGuideController::class, 'savePublishSettings'])->name('guides.publish-settings');
    Route::post('/guides/{guide}/publish-live', [AdminGuideController::class, 'publishSingleLive'])->name('guides.publish-single-live');
    Route::post('/guides/seed', [AdminGuideController::class, 'seed'])->name('guides.seed');
    Route::resource('guides', AdminGuideController::class)->except(['show']);
    Route::post('/guides/{guide}/toggle-published', [AdminGuideController::class, 'togglePublished'])->name('guides.toggle-published');
    Route::post('/guides/upload-image', [AdminGuideController::class, 'uploadEditorImage'])->name('guides.upload-image');
    Route::post('/guides/upload-thumbnail', [AdminGuideController::class, 'uploadThumbnail'])->name('guides.upload-thumbnail');

    // 2.2 Google Sheet Bulk Importer & Mapping Presets
    Route::get('/sheet-importer', [SheetImporterController::class, 'index'])->name('sheet-importer.index');
    Route::post('/sheet-importer/fetch-headers', [SheetImporterController::class, 'fetchHeaders'])->name('sheet-importer.fetch-headers');
    Route::post('/sheet-importer/presets', [SheetImporterController::class, 'storePreset'])->name('sheet-importer.presets.store');
    Route::delete('/sheet-importer/presets/{preset}', [SheetImporterController::class, 'deletePreset'])->name('sheet-importer.presets.destroy');
    Route::post('/sheet-importer/import', [SheetImporterController::class, 'import'])->name('sheet-importer.import');

    // 3. Media Manager (Cloudinary)
    Route::get('/media', [AdminMediaController::class, 'index'])->name('media.index');
    Route::post('/media/upload', [AdminMediaController::class, 'upload'])->name('media.upload');
    Route::delete('/media/{media}', [AdminMediaController::class, 'destroy'])->name('media.destroy');
    Route::post('/media/bulk-delete', [AdminMediaController::class, 'bulkDestroy'])->name('media.bulk-delete');
    Route::post('/media/{media}/update', [AdminMediaController::class, 'update'])->name('media.update');
    Route::post('/media/sync-cloudinary', [AdminMediaController::class, 'syncCloudinary'])->name('media.sync-cloudinary');

    // 4. 4-Point Verifications
    Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
    Route::post('/verifications/{property}/checklist', [AdminVerificationController::class, 'updateChecklist'])->name('verifications.checklist');
    Route::post('/verifications/{property}/reject', [AdminVerificationController::class, 'reject'])->name('verifications.reject');

    // 4. Agents & Owners Directory
    Route::get('/agents', [AdminAgentController::class, 'index'])->name('agents.index');
    Route::get('/agents/search', [AdminAgentController::class, 'search'])->name('agents.search');
    Route::post('/agents', [AdminAgentController::class, 'store'])->name('agents.store');
    Route::match(['put', 'patch', 'post'], '/agents/{user}', [AdminAgentController::class, 'update'])->name('agents.update');
    Route::post('/agents/{user}/profile', [AdminAgentController::class, 'updateProfile'])->name('agents.profile');
    Route::post('/agents/{user}/note', [AdminAgentController::class, 'addNote'])->name('agents.note');
    Route::post('/agents/{user}/magic-token', [AdminAgentController::class, 'regenerateMagicToken'])->name('agents.magic-token');

    // 4.1 Buyers Directory (CRM & Preferences)
    Route::get('/buyers', [AdminBuyerController::class, 'index'])->name('buyers.index');
    Route::post('/buyers', [AdminBuyerController::class, 'store'])->name('buyers.store');
    Route::delete('/buyers/{user}', [AdminBuyerController::class, 'destroy'])->name('buyers.destroy');

    // 5. CRM Leads & Pipeline
    Route::get('/leads', [AdminLeadController::class, 'index'])->name('leads.index');
    Route::post('/leads/{lead}/stage', [AdminLeadController::class, 'updateStage'])->name('leads.stage');
    Route::post('/leads/{lead}/note', [AdminLeadController::class, 'addNote'])->name('leads.note');
    Route::get('/leads/{lead}/owner-wa', [AdminLeadController::class, 'getOwnerWhatsappUrl'])->name('leads.owner-wa');

    // 5.1 Buyer Demands (Chahida) & Submitter Management
    Route::get('/demands', [AdminDemandController::class, 'index'])->name('demands.index');
    Route::get('/demands/{demand}/voice', [AdminDemandController::class, 'streamVoice'])->name('demands.voice');
    Route::post('/demands/{demand}/status', [AdminDemandController::class, 'updateStatus'])->name('demands.status');
    Route::delete('/demands/{demand}', [AdminDemandController::class, 'destroy'])->name('demands.destroy');
    Route::post('/demands/{demand}/telegram-alert', [AdminDemandController::class, 'sendTelegramAlert'])->name('demands.telegram-alert');

    // 5.2 Seller Voice Submissions Inbox
    Route::get('/voice-submissions', [AdminVoiceSubmissionController::class, 'index'])->name('voice-submissions.index');
    Route::get('/voice-submissions/{submission}', [AdminVoiceSubmissionController::class, 'show'])->name('voice-submissions.show');
    Route::get('/voice-submissions/{submission}/stream', [AdminVoiceSubmissionController::class, 'streamFile'])->name('voice-submissions.stream');
    Route::post('/voice-submissions/{submission}/status', [AdminVoiceSubmissionController::class, 'updateStatus'])->name('voice-submissions.status');
    Route::get('/voice-submissions/{submission}/convert', [AdminVoiceSubmissionController::class, 'convertToProperty'])->name('voice-submissions.convert');
    Route::delete('/voice-submissions/{submission}', [AdminVoiceSubmissionController::class, 'destroy'])->name('voice-submissions.destroy');

    // 6. Site Visits & Slot Scheduler
    Route::get('/visits', [AdminVisitController::class, 'index'])->name('visits.index');
    Route::post('/visits/toggle-slot', [AdminVisitController::class, 'toggleSlot'])->name('visits.toggle-slot');
    Route::post('/visits/batch-slots', [AdminVisitController::class, 'batchUpdateSlots'])->name('visits.batch-slots');
    Route::post('/visits/save-slots', [AdminVisitController::class, 'saveSlots'])->name('visits.save-slots');
    Route::post('/visits/{booking}/status', [AdminVisitController::class, 'updateBookingStatus'])->name('visits.booking-status');

    // 7. Revenue & 0.5% Commission Engine
    Route::get('/revenue', [AdminRevenueController::class, 'index'])->name('revenue.index');
    Route::post('/revenue', [AdminRevenueController::class, 'store'])->name('revenue.store');
    Route::post('/revenue/{transaction}/fee-status', [AdminRevenueController::class, 'updateFeeStatus'])->name('revenue.fee-status');

    // 8. Documentation
    Route::get('/documentation', [AdminDocsController::class, 'index'])->name('documentation');

    // 9. Master Settings (9 Tabs)
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/sync-sheet', [AdminSettingsController::class, 'syncSheetNow'])->name('settings.sync-sheet');
    Route::post('/settings/sheet/preview', [AdminSettingsController::class, 'previewSheet'])->name('settings.sheet.preview');
    Route::post('/settings/sheet/sync', [AdminSettingsController::class, 'syncSheetNow'])->name('settings.sheet.sync');
    Route::post('/settings/sheet/link-whatsapp', [AdminSettingsController::class, 'linkParentlessProperties'])->name('settings.sheet.link-whatsapp');
    Route::post('/settings/test-watermark', [AdminSettingsController::class, 'testWatermark'])->name('settings.test-watermark');
    Route::post('/settings/test-cloudinary', [AdminSettingsController::class, 'testCloudinary'])->name('settings.test-cloudinary');
    Route::post('/settings/test-push', [AdminSettingsController::class, 'testPushNotification'])->name('settings.test-push');
    Route::post('/settings/test-telegram', [AdminSettingsController::class, 'testTelegram'])->name('settings.test-telegram');
    Route::post('/settings/test-email', [AdminSettingsController::class, 'testEmail'])->name('settings.test-email');
    Route::post('/settings/trigger-demand-cron', [AdminSettingsController::class, 'triggerDemandCron'])->name('settings.trigger-demand-cron');
    Route::post('/settings/ping-indexnow', [AdminSettingsController::class, 'pingIndexNow'])->name('settings.ping-indexnow');
    Route::post('/settings/test-facebook', [AdminSettingsController::class, 'testFacebook'])->name('settings.test-facebook');
    Route::post('/settings/penalty', [AdminSettingsController::class, 'updateAgentPenalty'])->name('settings.penalty');

    // 10. Microsoft Clarity Session & Heatmaps View (1:1 with WP Plugin)
    Route::get('/clarity', [AdminSettingsController::class, 'clarityDashboard'])->name('clarity');
    Route::post('/clarity/project', [AdminSettingsController::class, 'saveClarityProject'])->name('clarity.save-project');

    // 11. Live WP Import (Application Password / Bridge)
    Route::post('/settings/wp-import/test', [WpImportController::class, 'testConnection'])->name('settings.wp-import.test');
    Route::post('/settings/wp-import/start', [WpImportController::class, 'startImport'])->name('settings.wp-import.start');
    Route::get('/settings/wp-import/download-bridge', [WpImportController::class, 'downloadBridge'])->name('settings.wp-import.download-bridge');

    // 12. Newsletter Module
    Route::prefix('newsletter')->name('newsletter.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Daily Guide Automation
        Route::get('/automation', [\App\Http\Controllers\Admin\Newsletter\AutomationController::class, 'index'])->name('automation.index');
        Route::post('/automation', [\App\Http\Controllers\Admin\Newsletter\AutomationController::class, 'update'])->name('automation.update');
        Route::post('/automation/run-now', [\App\Http\Controllers\Admin\Newsletter\AutomationController::class, 'runNow'])->name('automation.run-now');

        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-email', [SettingsController::class, 'testEmail'])->name('settings.test-email');

        // Contact Lists & Contacts & Import
        Route::get('/lists', [ContactListController::class, 'index'])->name('lists.index');
        Route::post('/lists', [ContactListController::class, 'store'])->name('lists.store');
        Route::get('/lists/{list}/edit', [ContactListController::class, 'edit'])->name('lists.edit');
        Route::put('/lists/{list}', [ContactListController::class, 'update'])->name('lists.update');
        Route::delete('/lists/{list}', [ContactListController::class, 'destroy'])->name('lists.destroy');
        Route::post('/lists/{list}/validate', [ContactListController::class, 'validateEmails'])->name('lists.validate');
        Route::post('/lists/{list}/remove-invalid', [ContactListController::class, 'removeInvalid'])->name('lists.remove-invalid');
        Route::post('/lists/{list}/import', [ImportController::class, 'importBatch'])->name('lists.import');

        Route::post('/lists/{list}/contacts', [ContactController::class, 'store'])->name('contacts.store');
        Route::delete('/lists/{list}/contacts/{contact}', [ContactController::class, 'removeFromList'])->name('contacts.remove');
        Route::post('/lists/{list}/contacts/bulk-destroy', [ContactController::class, 'bulkDestroy'])->name('contacts.bulk-destroy');

        // Forms
        Route::get('/forms', [FormController::class, 'index'])->name('forms.index');
        Route::get('/forms/create', [FormController::class, 'create'])->name('forms.create');
        Route::post('/forms', [FormController::class, 'store'])->name('forms.store');
        Route::get('/forms/{form}/edit', [FormController::class, 'edit'])->name('forms.edit');
        Route::put('/forms/{form}', [FormController::class, 'update'])->name('forms.update');
        Route::delete('/forms/{form}', [FormController::class, 'destroy'])->name('forms.destroy');

        // Campaigns
        Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/create', [CampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::post('/campaigns/bulk', [CampaignController::class, 'bulkAction'])->name('campaigns.bulk');
        Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
        Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
        Route::post('/campaigns/{campaign}/test', [CampaignController::class, 'sendTest'])->name('campaigns.test');
        Route::post('/campaigns/{campaign}/update-recipients', [CampaignController::class, 'updateRecipients'])->name('campaigns.update-recipients');
        Route::get('/campaigns/{campaign}/recipients', [CampaignController::class, 'viewRecipients'])->name('campaigns.recipients');
        Route::get('/campaigns/{campaign}/opens', [CampaignController::class, 'openTracking'])->name('campaigns.opens');
        Route::get('/campaigns/{campaign}/report', [CampaignController::class, 'report'])->name('campaigns.report');
        Route::get('/campaigns/{campaign}/report/export', [CampaignController::class, 'exportReport'])->name('campaigns.report.export');
        Route::post('/campaigns/{campaign}/send-now', [CampaignController::class, 'sendNow'])->name('campaigns.send-now');
        Route::post('/campaigns/{campaign}/pause', [CampaignController::class, 'pause'])->name('campaigns.pause');
        Route::post('/campaigns/{campaign}/resume', [CampaignController::class, 'resume'])->name('campaigns.resume');
        Route::post('/campaigns/{campaign}/cancel', [CampaignController::class, 'cancel'])->name('campaigns.cancel');
        Route::post('/campaigns/{campaign}/retry-failed', [CampaignController::class, 'retryFailed'])->name('campaigns.retry-failed');
        Route::post('/campaigns/{campaign}/duplicate', [CampaignController::class, 'duplicate'])->name('campaigns.duplicate');
    });
});

// Backward-compatibility alias for legacy /admin endpoints
Route::prefix('admin')->middleware(['admin.access', 'all.countries'])->group(function () {
    Route::delete('/properties/{property}', [AdminPropertyController::class, 'destroy']);
    Route::match(['get', 'post'], '/properties/{property}/status', [AdminPropertyController::class, 'updateStatus']);
    Route::post('/properties/{property}/fb-post', [AdminPropertyController::class, 'postToFacebook']);
    Route::post('/agents/{user}/magic-token', [AdminAgentController::class, 'regenerateMagicToken']);
    Route::post('/leads/{lead}/stage', [AdminLeadController::class, 'updateStage']);
    Route::get('/leads/{lead}/owner-wa', [AdminLeadController::class, 'getOwnerWhatsappUrl']);
    Route::get('/{any?}', function () {
        return redirect()->route('admin.dashboard');
    })->where('any', '.*');
});
