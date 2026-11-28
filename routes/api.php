<?php

use App\Http\Controllers\Api\TarotReadingController;
use App\Http\Controllers\Api\NumberAnalysisController;
use App\Http\Controllers\Api\NumberRecommendationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\ArticlePlanController;
use App\Http\Controllers\Api\EasyDocumentController;
use App\Http\Controllers\Api\FacebookImportedPostController;
use App\Http\Controllers\Api\MobileAdminSessionLinkController;
use App\Http\Middleware\ApiTokenAuth;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(ApiTokenAuth::class)->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/mobile-admin/session-link', [MobileAdminSessionLinkController::class, 'store'])
        ->name('api.mobile-admin.session-link');

    // --- Easy Documents (Quotation / Invoice native wizard for Flutter app) ---
    // Role list mirrors the web ensureDocumentOfficer() guard: admin, manager, document_officer.
    Route::middleware('role:admin,manager,document_officer')->prefix('admin')->group(function (): void {
        Route::get('billing-customers', [EasyDocumentController::class, 'listCustomers'])
            ->name('api.admin.billing-customers.index');
        Route::post('billing-customers', [EasyDocumentController::class, 'storeCustomer'])
            ->name('api.admin.billing-customers.store');
        Route::get('quotations/search', [EasyDocumentController::class, 'searchQuotations'])
            ->name('api.admin.quotations.search');
        Route::post('easy-documents', [EasyDocumentController::class, 'create'])
            ->name('api.admin.easy-documents.create');
    });

    // --- Articles Management ---
    // Read-only access for all authenticated users (Staff, Admin, Manager)
    Route::get('articles', [ArticleController::class, 'index'])->name('api.articles.index');
    Route::get('articles/{article}', [ArticleController::class, 'show'])->name('api.articles.show');
    Route::get('articles/{article}/preview-url', [ArticleController::class, 'previewUrl'])->name('api.articles.preview-url');
    Route::get('article-plans', [ArticlePlanController::class, 'index'])->name('api.article-plans.index');

    // Write access restricted to Admin and Manager
    Route::middleware('role:admin,manager')->group(function () {
        Route::post('articles', [ArticleController::class, 'store'])->name('api.articles.store');
        Route::match(['put', 'patch'], 'articles/{article}', [ArticleController::class, 'update'])->name('api.articles.update');
        Route::delete('articles/{article}', [ArticleController::class, 'destroy'])->name('api.articles.destroy');
        Route::post('articles/import-json', [ArticleController::class, 'importJson'])->name('api.articles.import-json');
        Route::post('articles/{article}/share', [ArticleController::class, 'share'])->name('api.articles.share');
        Route::post('article-plans', [ArticlePlanController::class, 'store'])->name('api.article-plans.store');
        Route::match(['put', 'patch'], 'article-plans/{articlePlan}', [ArticlePlanController::class, 'update'])->name('api.article-plans.update');
        Route::patch('article-plans/{articlePlan}/status', [ArticlePlanController::class, 'updateStatus'])->name('api.article-plans.update-status');
        Route::delete('article-plans/{articlePlan}', [ArticlePlanController::class, 'destroy'])->name('api.article-plans.destroy');
    });

    // --- User Management (Manager Only) ---
    Route::middleware('role:manager')->group(function () {
        Route::get('users', [\App\Http\Controllers\Api\UserController::class, 'index'])->name('api.users.index');
        Route::post('users', [\App\Http\Controllers\Api\UserController::class, 'store'])->name('api.users.store');
        Route::get('users/{user}', [\App\Http\Controllers\Api\UserController::class, 'show'])->name('api.users.show');
        Route::match(['put', 'patch'], 'users/{user}', [\App\Http\Controllers\Api\UserController::class, 'update'])->name('api.users.update');
        Route::delete('users/{user}', [\App\Http\Controllers\Api\UserController::class, 'destroy'])->name('api.users.destroy');
        Route::get('facebook-imports', [FacebookImportedPostController::class, 'index'])->name('api.facebook-imports.index');
        Route::delete('facebook-imports/{facebookImportedPost}', [FacebookImportedPostController::class, 'destroy'])->name('api.facebook-imports.destroy');
        Route::post('facebook-imports/bulk-delete', [FacebookImportedPostController::class, 'bulkDestroy'])->name('api.facebook-imports.bulk-destroy');
        Route::post('facebook-imports/bulk-delete-ignore-missing', [FacebookImportedPostController::class, 'bulkDestroyIgnoreMissing'])->name('api.facebook-imports.bulk-destroy-ignore-missing');
    });
});

Route::middleware('throttle:tarot-ai')->group(function (): void {
    Route::post('/tarot/reading', TarotReadingController::class);
});

// Public numerology — analyze any phone number (powers Phayakorn "เบอร์มงคล").
Route::middleware('throttle:number-analyze')->group(function (): void {
    Route::post('/number/analyze', NumberAnalysisController::class)->name('api.number.analyze');
});

// Public numerology — recommend available catalog numbers (powers Phayakorn "เบอร์ที่แนะนำ").
Route::middleware('throttle:numbers-recommend')->group(function (): void {
    Route::get('/numbers/recommend', NumberRecommendationController::class)->name('api.numbers.recommend');
});
