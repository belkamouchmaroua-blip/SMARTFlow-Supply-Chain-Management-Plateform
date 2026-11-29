<?php

use App\Http\Controllers\SmartFlow\AnalyticsController;
use App\Http\Controllers\SmartFlow\DashboardController;
use App\Http\Controllers\SmartFlow\DistributionController;
use App\Http\Controllers\SmartFlow\ForecastController;
use App\Http\Controllers\SmartFlow\InventoryController;
use App\Http\Controllers\SmartFlow\MrpController;
use App\Http\Controllers\SmartFlow\OrderController;
use App\Http\Controllers\SmartFlow\ProcurementController;
use App\Http\Controllers\SmartFlow\ProductionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::inertia('/welcome', 'Welcome')->name('welcome');

/*
 * SmartFlow AI operations workspace.
 * The demo workspace is intentionally browsable without signing in so the
 * full planning and execution scenario can be explored immediately.
 */
Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::get('forecasts', [ForecastController::class, 'index'])->name('forecasts.index');
Route::post('forecasts/regenerate', [ForecastController::class, 'regenerate'])->name('forecasts.regenerate');

Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
Route::post('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
Route::post('inventory/{product}/replenish', [InventoryController::class, 'replenish'])->name('inventory.replenish');

Route::get('procurement', [ProcurementController::class, 'index'])->name('procurement.index');
Route::post('procurement/{order}/receive', [ProcurementController::class, 'receive'])->name('procurement.receive');

Route::get('mrp', [MrpController::class, 'index'])->name('mrp.index');
Route::post('mrp/run', [MrpController::class, 'run'])->name('mrp.run');
Route::post('mrp/{requirement}/release', [MrpController::class, 'release'])->name('mrp.release');

Route::get('production', [ProductionController::class, 'index'])->name('production.index');
Route::post('production', [ProductionController::class, 'store'])->name('production.store');
Route::post('production/{workOrder}/progress', [ProductionController::class, 'progress'])->name('production.progress');

Route::get('distribution', [DistributionController::class, 'index'])->name('distribution.index');
Route::post('distribution/{shipment}/dispatch', [DistributionController::class, 'dispatch'])->name('distribution.dispatch');
Route::post('distribution/{shipment}/deliver', [DistributionController::class, 'deliver'])->name('distribution.deliver');

Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
Route::post('analytics/simulate', [AnalyticsController::class, 'simulate'])->name('analytics.simulate');
Route::post('insights/{insight}/status', [AnalyticsController::class, 'insightStatus'])->name('insights.status');

require __DIR__.'/settings.php';
