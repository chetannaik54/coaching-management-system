<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RealTimeDashboardController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Real-time dashboard API routes
Route::middleware(['auth:sanctum', 'branch.scope'])->prefix('dashboard')->name('api.dashboard.')->group(function () {
    Route::get('/data', [RealTimeDashboardController::class, 'getDashboardData'])->name('data');
    Route::get('/live-stats', [RealTimeDashboardController::class, 'getLiveStats'])->name('live-stats');
    Route::post('/refresh', [RealTimeDashboardController::class, 'refreshDashboard'])->name('refresh');
    Route::get('/attendance/today', [RealTimeDashboardController::class, 'getTodayAttendance'])->name('attendance.today');
    Route::get('/fees/collection', [RealTimeDashboardController::class, 'getFeeCollection'])->name('fees.collection');
    Route::get('/enrollment/stats', [RealTimeDashboardController::class, 'getEnrollmentStats'])->name('enrollment.stats');
    Route::get('/leads/stats', [RealTimeDashboardController::class, 'getLeadStats'])->name('leads.stats');
    Route::post('/notifications/send', [RealTimeDashboardController::class, 'sendNotification'])->name('notifications.send');
});