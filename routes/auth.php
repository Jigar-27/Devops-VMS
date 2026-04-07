<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthenticatedSessionController as WebLoginController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController as WebRegisterController;
use App\Http\Controllers\Auth\VerifyEmailController;

use App\Http\Controllers\Visitor\Auth\AuthenticatedSessionController as VisitorLoginController;
use App\Http\Controllers\Visitor\Auth\RegisteredUserController as VisitorRegisterController;
use App\Http\Controllers\Visitor\VisitorController;




/*
|--------------------------------------------------------------------------
| Default Laravel Auth (Admin / User)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {

    Route::get('/register', [WebRegisterController::class, 'create'])
        ->name('register');

    Route::post('/register', [WebRegisterController::class, 'store']);

    Route::get('/login', [WebLoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [WebLoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});


Route::middleware('auth')->group(function () {

    Route::get('/verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('/password', [PasswordController::class, 'update'])
        ->name('password.update');

    Route::post('/logout', [WebLoginController::class, 'destroy'])
        ->name('logout');
});


/*
|--------------------------------------------------------------------------
| Visitor Auth
|--------------------------------------------------------------------------
*/
// Route::prefix('visitor')->middleware('guest')->group(function () {

//     Route::get('/register', [VisitorRegisterController::class, 'create'])
//         ->name('visitor.register');

//     Route::post('/register', [VisitorRegisterController::class, 'store'])
//         ->name('visitor.register.store');

//     Route::get('/login', [VisitorLoginController::class, 'create'])
//         ->name('visitor.login');

//     Route::post('/login', [VisitorLoginController::class, 'store']);
// });


// Route::middleware('auth:visitor')->get('/visitor/index', [VisitorController::class, 'index'])
//     ->name('visitor.index');

