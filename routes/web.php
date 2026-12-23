<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\DancerController;
use App\Http\Controllers\Admin\DancerReviewController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NewPasswordController;
use App\Http\Controllers\Admin\OtpController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\PayPalWebhookController;
use App\Http\Controllers\Public\DancerController as PublicDancerController;
use App\Http\Controllers\Public\DancerPhotoController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\SignUpController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/miami-dance');
Route::post('/api/paypal/webhook', PayPalWebhookController::class)->middleware('throttle:120,1')->name('paypal.webhook');

Route::prefix('miami-dance')->group(function () {
    Route::get('/', LandingController::class)->name('landing');
    Route::get('dancers/{address}', [PublicDancerController::class, 'show'])->where('address', '[0-9]{1,6}(-.*)?')->name('dancers.show');
    Route::get('photos/{dancer}/{size}', DancerPhotoController::class)->whereNumber('dancer')->whereIn('size', ['small', 'large'])->name('dancers.photo');
    Route::post('dancers/{dancer}/donations', [DonationController::class, 'store'])->middleware('throttle:20,1')->name('donations.store');
    Route::post('dancers/{dancer}/donations/capture', [DonationController::class, 'capture'])->middleware('throttle:20,1')->name('donations.capture');
    Route::get('thank-you/{donation}', [DonationController::class, 'thankYou'])->name('donations.thank-you');

    Route::get('register', [SignUpController::class, 'create'])->name('sign-up');
    Route::post('register', [SignUpController::class, 'store'])->middleware('throttle:20,1')->name('sign-up.store');
    Route::get('register/done', [SignUpController::class, 'done'])->name('sign-up.done');

    Route::view('privacy', 'public.privacy')->name('privacy');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:30,1');
        Route::get('otp', [OtpController::class, 'show'])->name('otp');
        Route::post('otp', [OtpController::class, 'store'])->middleware('throttle:10,1')->name('otp.store');
        Route::post('otp/resend', [OtpController::class, 'resend'])->middleware('throttle:10,60')->name('otp.resend');
        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.forgot');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1');
    });

    // Not for guests only: the links must also work for someone already logged in.
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.reset.store');
    Route::get('set-password/{token}', [NewPasswordController::class, 'create'])->name('password.set');
    Route::post('set-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.set.store');

    Route::middleware('staff')->group(function () {
        Route::get('/', HomeController::class)->name('home');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::resource('dancers', DancerController::class)->except('destroy');
        Route::get('donations', [AdminDonationController::class, 'index'])->name('donations.index');
        Route::get('donations/download', [AdminDonationController::class, 'export'])->name('donations.export');
        Route::controller(DancerReviewController::class)->prefix('dancers/{dancer}')->name('dancers.')->group(function () {
            Route::post('approve', 'approve')->name('approve');
            Route::post('decline', 'decline')->name('decline');
            Route::post('hide', 'hide')->name('hide');
        });

        Route::middleware('can:super-admin')->group(function () {
            Route::controller(StaffController::class)->prefix('admins')->name('staff.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('invite', 'create')->name('create');
                Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
                Route::post('{person}/link', 'sendLink')->middleware('throttle:10,1')->name('link');
                Route::post('{person}/off', 'turnOff')->name('off');
                Route::post('{person}/on', 'turnOn')->name('on');
            });

            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/{switch}/{to}', [SettingsController::class, 'switch'])
                ->whereIn('switch', array_keys(SettingsController::SWITCHES))
                ->whereIn('to', ['on', 'off'])
                ->name('settings.switch');

            Route::get('activity', ActivityController::class)->name('activity');
        });
    });
});

if (app()->environment('local')) {
    Route::view('/design', 'design')->name('design');
    // A second idea for the landing page, to compare with the first one.
    Route::get('/miami-dance/look-2', [LandingController::class, 'lookTwo'])->name('look-2');
    Route::get('/miami-dance/look-3', [LandingController::class, 'lookThree'])->name('look-3');
}
