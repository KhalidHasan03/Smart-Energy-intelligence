<?php

use App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\AlertController;
use App\Http\Controllers\Api\V1\ApplianceCategoryController;
use App\Http\Controllers\Api\V1\ApplianceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MeterReadingController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\RecommendationController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\TariffController;
use App\Http\Controllers\Api\V1\BillSimulatorController;
use App\Http\Controllers\Api\V1\BillSplitController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot']);
        Route::post('/auth/reset-password', [PasswordResetController::class, 'reset']);
    });

    Route::get('/categories', [ApplianceCategoryController::class, 'index']);
    Route::get('/defaults', [\App\Http\Controllers\Api\V1\PlatformDefaultController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::put('/auth/password', [AuthController::class, 'updatePassword']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Properties & nested resources
        Route::apiResource('properties', PropertyController::class);

        Route::scopeBindings()->group(function (): void {
            Route::get('/properties/{property}/summary', [PropertyController::class, 'summary']);
            Route::apiResource('/properties/{property}/rooms', RoomController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->scoped();

            Route::get('/properties/{property}/consumption', [PropertyController::class, 'consumption']);
            Route::get('/properties/{property}/bills', [PropertyController::class, 'bills']);
            Route::get('/properties/{property}/bills/export', [PropertyController::class, 'exportBills']);
            Route::post('/properties/{property}/bill-simulator', [BillSimulatorController::class, 'simulate']);
            Route::post('/properties/{property}/bill-split', [BillSplitController::class, 'show']);
            Route::get('/properties/{property}/bill-split/export', [BillSplitController::class, 'export']);

            Route::apiResource('/properties/{property}/appliances', ApplianceController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->scoped();
            Route::patch('/properties/{property}/appliances/{appliance}/toggle', [ApplianceController::class, 'toggle'])
                ->scopeBindings();

            Route::get('/properties/{property}/tariffs', [TariffController::class, 'index']);
            Route::post('/properties/{property}/tariffs', [TariffController::class, 'store']);

            Route::get('/properties/{property}/readings', [MeterReadingController::class, 'index']);
            Route::post('/properties/{property}/readings', [MeterReadingController::class, 'store']);

            Route::get('/properties/{property}/recommendations', [RecommendationController::class, 'index']);
            Route::post('/properties/{property}/recommendations/generate', [RecommendationController::class, 'generate']);
            Route::get('/properties/{property}/recommendations/summary', [RecommendationController::class, 'summary']);
            Route::get('/properties/{property}/recommendations/impact', [RecommendationController::class, 'impact']);
            Route::patch('/recommendations/{recommendation}', [RecommendationController::class, 'update']);
            Route::post('/recommendations/{recommendation}/apply', [RecommendationController::class, 'apply']);
        });

        // Alerts
        Route::get('/alerts', [AlertController::class, 'index']);
        Route::patch('/alerts/{alert}/read', [AlertController::class, 'markRead']);
        Route::post('/alerts/read-all', [AlertController::class, 'markAllRead']);

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Admin panel
        Route::prefix('admin')->middleware('admin')->group(function (): void {
            Route::get('/analytics', [Admin\AnalyticsController::class, 'index']);

            Route::apiResource('/users', Admin\UserController::class)->only(['index', 'show', 'update', 'destroy']);
            Route::apiResource('/properties', Admin\PropertyController::class)->only(['index', 'show', 'destroy']);
            Route::apiResource('/categories', Admin\CategoryController::class);
            Route::get('/settings', [Admin\SettingController::class, 'index']);
            Route::put('/settings', [Admin\SettingController::class, 'update']);
        });
    });
});
