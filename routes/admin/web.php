<?php
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\FloorController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\OfficialController;
use App\Http\Controllers\GlobalActivityController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\PageController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\VisitorAuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NotificationController;
use App\Models\User;   


Route::get('/admin', function () {
    return redirect()->route('admin-login');
});

Route::get('/debug-permissions', function () {
    $user = Auth::user();

    if (!$user) {
        return 'Not logged in';
    }

    return [
        'user_name' => $user->name,
        'user_role_id_column' => $user->role_id, // Your custom column
        'spatie_roles' => $user->getRoleNames(), // What Spatie sees
        'spatie_permissions' => $user->getAllPermissions()->pluck('name'), // All calculated permissions
        'can_view_roles' => $user->can('view roles'), // The specific check failing
    ];
});

Route::get('language/{lang}', function ($lang) {

    $availableLocales = ['en', 'hi', 'gu'];

    if (!in_array($lang, $availableLocales)) {
        return back();
    }

    // Always save in session (per visitor/browser)
    session()->put('locale', $lang);


   if (Auth::guard('web')->check()) {

        $user = Auth::guard('web')->user();
        $user->language = $lang;
        $user->save();
    }
    if (Auth::guard('visitor')->check()) {

        $user = Auth::guard('visitor')->user();
        $user->language = $lang;
        $user->save();
    }

    return back();

})->name('language.change');

Route::get('/settings', function () {
    return view('setting');
})->name('settings');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/activity-logs/data', [App\Http\Controllers\ActivityLogController::class, 'data'])
    ->name('activity.logs.data');


Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

Route::get('/clear', function() {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('view:clear');
    Artisan::call('route:clear');
    return "Cleared!";
});

Route::middleware('auth')->group(function () {

    Route::get('permissions/data', [PermissionController::class, 'data'])->name('permissions.data');
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::get('/permissions/create', [PermissionController::class, 'create'])->name('permissions.create');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
    Route::get('/permissions/{id}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
    Route::post('/permissions/{id}', [PermissionController::class, 'update'])->name('permissions.update');
    Route::delete('/permissions', [PermissionController::class, 'destroy'])->name('permissions.destroy');

    Route::get('roles/data', [RoleController::class, 'data'])->name('roles.data');
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{id}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::post('/roles/{id}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::post('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('buildings/data', [BuildingController::class, 'data'])->name('buildings.data');
    Route::get('/buildings', [BuildingController::class, 'index'])->name('buildings.index');
    Route::get('/buildings/create', [BuildingController::class, 'create'])->name('buildings.create');
    Route::post('/buildings', [BuildingController::class, 'store'])->name('buildings.store');
    Route::get('/buildings/{id}/edit', [BuildingController::class, 'edit'])->name('buildings.edit');
    Route::post('/buildings/{id}', [BuildingController::class, 'update'])->name('buildings.update');
    Route::delete('/buildings', [BuildingController::class, 'destroy'])->name('buildings.destroy');

    Route::get('blocks/data', [BlockController::class, 'data'])->name('blocks.data');
    Route::get('/blocks', [BlockController::class, 'index'])->name('blocks.index');
    Route::get('/blocks/create', [BlockController::class, 'create'])->name('blocks.create');
    Route::post('/blocks', [BlockController::class, 'store'])->name('blocks.store');
    Route::get('/blocks/{id}/edit', [BlockController::class, 'edit'])->name('blocks.edit');
    Route::post('/blocks/{id}', [BlockController::class, 'update'])->name('blocks.update');
    Route::delete('/blocks', [BlockController::class, 'destroy'])->name('blocks.destroy');

    Route::get('floors/data', [FloorController::class, 'data'])->name('floors.data');
    Route::get('/floors', [FloorController::class, 'index'])->name('floors.index');
    Route::get('/floors/create', [FloorController::class, 'create'])->name('floors.create');
    Route::post('/floors', [FloorController::class, 'store'])->name('floors.store');
    Route::get('/floors/{id}/edit', [FloorController::class, 'edit'])->name('floors.edit');
    Route::post('/floors/{id}', [FloorController::class, 'update'])->name('floors.update');
    Route::delete('/floors', [FloorController::class, 'destroy'])->name('floors.destroy');
    Route::get('/get-floors/{id}', [VisitController::class, 'getFloors']);

    Route::get('departments/data', [DepartmentController::class, 'data'])->name('departments.data');
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::get('/departments/{id}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::post('/departments/{id}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments', [DepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('officials/data', [OfficialController::class, 'data'])->name('officials.data');
    Route::get('/officials', [OfficialController::class, 'index'])->name('officials.index');
    Route::get('/officials/create', [OfficialController::class, 'create'])->name('officials.create');
    Route::post('/officials', [OfficialController::class, 'store'])->name('officials.store');
    Route::get('/officials/{id}/edit', [OfficialController::class, 'edit'])->name('officials.edit');
    Route::post('/officials/{id}', [OfficialController::class, 'update'])->name('officials.update');
    Route::delete('/officials', [OfficialController::class, 'destroy'])->name('officials.destroy');

    Route::get('activity-logs/{table}/{id}', [GlobalActivityController::class, 'show'])
        ->name('global.activity.show');

    Route::get('/pages/create', [PageController::class, 'create'])->name('pages.create');

    // Route to save the data
    Route::post('/pages', [PageController::class, 'store'])->name('pages.store');

    Route::get('/pages/{id}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{id}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{id}', [PageController::class, 'destroy'])->name('pages.destroy');

    Route::get('/visitor/check-mobile/{mobile}', [VisitorController::class, 'checkMobile'])
        ->name('visitor.checkMobile');
    
    Route::get('/visitor/data', [VisitorController::class, 'data'])->name('visitor.data');

    Route::get('/visitor/list', [VisitorController::class, 'list'])->name('visitor.list');

    Route::get('/visitor', [VisitorController::class, 'index'])->name('visitor.index');

    Route::get('/visitor/create', [VisitorController::class, 'create'])->name('visitor.create');
    Route::post('/visitor', [VisitorController::class, 'store'])->name('visitor.store');

    Route::get('/qr-image/{token}', [App\Http\Controllers\VisitController::class, 'getQrImage'])->name('qr.image');

    Route::get('/visitor-pass/{qrtoken}', [VisitController::class, 'visitorPass'])
        ->name('visits.pass');

    Route::get('/visit/{visit}/qr', [VisitController::class, 'showQr'])->name('visit.qr.show');
    Route::get('/qr/{token}', [VisitController::class, 'getQrImage'])
        ->name('visit.qr.image');

    Route::post('/generate-pass', [VisitController::class, 'generatePass'])
        ->name('visits.pass.generate');

    Route::get('/visits/create/{visitor}', [VisitController::class, 'create'])->name('visits.create');
    Route::post('/visits', [VisitController::class, 'store'])->name('visits.store');

    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');

    Route::get('/visitor-pass-view/{pass?}', [VisitController::class, 'showGeneratedPass'])
        ->name('visits.pass.show');

    Route::get('/visits/today', [VisitController::class, 'today'])
        ->name('visits.today');

    Route::get('/visits/today/data', [VisitController::class, 'todayData'])
        ->name('visits.today.data');

    Route::post('/visits/{visit}/status', [VisitController::class, 'updateStatus'])
        ->name('visits.update.status');

    Route::get('/visits/visits', [VisitController::class, 'visits'])->name('visits.visits');
    // Add this under your other VisitController routes
    Route::get('/visits/data', [VisitController::class, 'visitsData'])->name('visits.visits.data');

    Route::get('documents/data', [DocumentController::class, 'data'])->name('documents.data');
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{id}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::post('/documents/{id}', [DocumentController::class, 'update'])->name('documents.update');
    Route::delete('/documents', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // get floors by department
    Route::get('/get-floors/{id}', [VisitController::class, 'getFloors']);

    // get blocks by floor
    Route::get('/get-blocks/{id}', [VisitController::class, 'getBlocks']);

    // get buildings by block
    Route::get('/get-buildings/{id}', [VisitController::class, 'getBuildings']);

    Route::post('/visits/allow/{id}', [VisitController::class, 'allowEntry'])
        ->name('visits.allow');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::get('/notifications/redirect', [NotificationController::class, 'redirectFromNotification'])
        ->name('notification.redirect');

    Route::post(
        '/notifications/mark-all-read',
        [NotificationController::class, 'markAllRead']
    )->name('notifications.markAllRead');

    Route::get('/{slug}', [PageController::class, 'show'])
        ->name('pages.show')
        ->where('slug', '^(?!admin|login|register|dashboard|visitor).*$');
    // This regex tells Laravel: "Match anything EXCEPT these specific words"
});

require __DIR__ . '/auth.php';
