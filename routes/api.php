<?php

use App\Http\Controllers\API\ApiController;
use Illuminate\Support\Facades\Route;

// Public read-only endpoints. Account data and all mutations stay behind the
// authenticated admin/member web routes.
Route::get('/get-all-workouts', [ApiController::class, 'index'])->middleware('throttle:60,1');
Route::get('/get-dashboard-details', [ApiController::class, 'dashboardDetails'])->middleware('throttle:60,1');
