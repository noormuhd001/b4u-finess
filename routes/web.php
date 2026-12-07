<?php

use App\Http\Controllers\About\AboutUsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dahboard\DashboardController;
use App\Http\Controllers\Profile\UserProfileController;
use App\Http\Controllers\Profile\PasswordUpdateController;
use App\Http\Controllers\Progress\ProgressController;
use App\Http\Controllers\Settings\SettingController;
use App\Http\Controllers\Workout\WorkoutController;
use App\Http\Controllers\MembershipCheckoutController;
use App\Http\Controllers\MembershipController;
use App\Models\MembershipPlan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $membershipPlans = MembershipPlan::query()
        ->where('is_active', true)
        ->orderBy('price')
        ->get();

    return view('welcome', compact('membershipPlans'));
})->name('home');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/about-us', [AboutUsController::class, 'index'])->name('about-us');
Route::post('/membership/quote', [MembershipCheckoutController::class, 'quote'])->middleware('throttle:30,1')->name('membership.quote');

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.post');
Route::get('signup', [AuthController::class, 'signUp'])->name('signUp');
Route::post('signup.post', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register');
Route::get('verify-registration', [AuthController::class, 'showRegistrationVerification'])->name('registration.verify');
Route::post('verify-registration', [AuthController::class, 'verifyRegistration'])->middleware('throttle:5,1')->name('registration.verify.submit');
Route::post('verify-registration/resend', [AuthController::class, 'resendRegistrationOtp'])->middleware('throttle:3,10')->name('registration.verify.resend');
Route::get('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgotPassword');
Route::post('send-otp', [AuthController::class, 'sendOtp'])->middleware('throttle:3,10')->name('sendOtp');
Route::get('reset-password/{token}', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('resetPassword');
Route::post('update-password', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('updatePassword');
Route::get('privacy-policy', [AuthController::class, 'privacyPolicy'])->name('privacyPolicy');
Route::get('terms-and-conditions', [AuthController::class, 'termsAndConditions'])->name('termsAndConditions');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

include __DIR__ . '/admin.php';
include __DIR__ . '/trainer.php';
Route::prefix('')->middleware('auth', 'auth.session', 'activeUser', 'memberAccount', 'preventHistory')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/attendance', [AttendanceController::class, 'index'])->middleware('activeMembership')->name('attendance.index');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->middleware(['activeMembership', 'throttle:10,1'])->name('attendance.check-in');
    Route::get('/membership', [MembershipController::class, 'index'])->name('membership.index');
    Route::post('/membership/switch-request', [MembershipController::class, 'requestSwitch'])->middleware('throttle:5,1')->name('membership.switch-request');
    Route::get('/workout', [WorkoutController::class, 'index'])->middleware('activeMembership')->name('workout');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::post('/dark-mode', [SettingController::class, 'updateMode'])->name('darkmode');
    });

    Route::prefix('progress')->name('progress.')->middleware('activeMembership')->group(function () {
        Route::get('/', [ProgressController::class, 'index'])->name('index');
        Route::post('/store', [ProgressController::class, 'store'])->middleware('throttle:30,1')->name('store');
        Route::get('/track', [ProgressController::class, 'track'])->name('track');
        Route::get('/track/{progress}', [ProgressController::class, 'trackDetailById'])->name('trackDetailById');
        Route::get('/export', [ProgressController::class, 'export'])->name('export');
    });

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [UserProfileController::class, 'index'])->name('index');
        Route::post('/update', [UserProfileController::class, 'update'])->name('update');
        Route::post('/password', PasswordUpdateController::class)->middleware('throttle:5,1')->name('password.update');
    });
});
