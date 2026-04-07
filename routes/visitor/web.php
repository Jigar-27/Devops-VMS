<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\VisitorAuthController;
use App\Http\Controllers\QrScanController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/visits/create/from-qr/{token}', [VisitController::class, 'createFromQr'])
    ->name('visits.create.fromQr');

Route::get('/scan/{token}', [VisitController::class, 'handleQrScan'])
    ->name('qr.handle');

Route::post('/visitors/register', [VisitorController::class, 'register'])
    ->name('visitors.register');

Route::get('/visitor/login', [VisitorAuthController::class, 'showLoginForm'])->name('visitor.login');
Route::post('/visitor/login', [VisitorAuthController::class, 'login'])->name('visitor.login.post');

Route::get('/visitor/otp', [VisitorAuthController::class, 'showOtpForm'])->name('visitor.otp.view');
Route::post('/visitor/otp', [VisitorAuthController::class, 'verifyOtp'])->name('visitor.otp.verify');

Route::get('/visits/history', function () {
    return view('visits.history'); // or just "Visitor logged in" for testing
})->name('visits.history');

Route::get('/visits/visits/data', [VisitController::class, 'visitsData'])->name('visits.visits.data');

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

Route::middleware('auth:web,visitor')->group(function () {

    Route::get('/visitor/scan', [QrScanController::class, 'show'])
        ->name('visitor.scan');

    Route::get('/visitor/scan/lookup', [QrScanController::class, 'lookup'])
        ->name('visitor.scanQr.lookup');

    // Route::get('/scan/{token}', [QrScanController::class, 'scan'])
    //     ->name('qr.scan');

    Route::get('/scan/{token}', [VisitController::class, 'handleQrScan'])
        ->name('qr.handle');

    Route::get('/visits/create/from-qr/{token}', [VisitController::class, 'createFromQr'])
        ->name('visits.create.fromQr');

    Route::post('/visits/{visit}/update', [VisitController::class, 'updateVisit'])
        ->name('visits.update');


    Route::get('/visitor/check-mobile/{mobile}', [VisitorController::class, 'checkMobile'])
        ->name('visitor.checkMobile');

    Route::get('/visitor/list', [VisitorController::class, 'list'])->name('visitor.list');

    Route::get('/visitor', [VisitorController::class, 'index'])->name('visitor.index');
    Route::get('/visitor/data', [VisitorController::class, 'data'])->name('visitor.data');

    Route::get('/visitor/create', [VisitorController::class, 'create'])->name('visitor.create');
    Route::post('/visitor', [VisitorController::class, 'store'])->name('visitor.store');

    Route::get('/visits/create/{visitor}', [VisitController::class, 'create'])->name('visits.create');
    Route::post('/visits', [VisitController::class, 'store'])->name('visits.store');

    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');

    Route::get('/visits/history', [VisitController::class, 'history'])->name('visits.history');
    Route::get('/visits/history/data', [VisitController::class, 'historyData'])->name('visits.history.data');
    // Route to fetch the QR image based on the token
    Route::get('/qr-image/{token}', [App\Http\Controllers\VisitController::class, 'getQrImage'])->name('qr.image');

    Route::get('/visitor-pass/{qrtoken}', [VisitController::class, 'visitorPass'])
        ->name('visits.pass');

    Route::post('/generate-pass', [VisitController::class, 'generatePass'])
        ->name('visits.pass.generate');

    Route::get('/visitor/{id}', function ($id) {
        $visit = \App\Models\Visit::findOrFail($id);
        return view('visitor.details', compact('visit'));
    })->name('visitor.details');


    Route::middleware('auth:visitor')->group(function () {
        Route::get('/visitor/visit/create', [VisitController::class, 'createVisitor'])->name('visit.create');
        Route::post('/visitor/visit/store', [VisitController::class, 'storeVisitor'])
            ->name('visit.store.visitor');
        Route::get('/visit/{visit}/qr', [VisitController::class, 'showQr'])->name('visit.qr.show');
        Route::get('/qr/{token}', [VisitController::class, 'getQrImage'])
            ->name('visit.qr.image');
    });

});

require __DIR__ . '/auth.php';
