<?php

use App\Http\Controllers\Api\VisitApiController;
use App\Http\Controllers\Api\ProfileApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\Admin\PermissionApiController;
use App\Http\Controllers\Api\Admin\ActivityLogApiController;
use App\Http\Controllers\Api\Admin\RoleApiController;
use App\Http\Controllers\Api\Admin\UserApiController;
use App\Http\Controllers\Api\Admin\BuildingApiController;
use App\Http\Controllers\Api\Admin\BlockApiController;
use App\Http\Controllers\Api\Admin\DepartmentApiController;
use App\Http\Controllers\Api\Admin\FloorApiController;
use App\Http\Controllers\Api\Admin\OfficialApiController;
use App\Http\Controllers\Api\Admin\DocumentApiController;
use App\Http\Controllers\Api\Admin\VisitorApiController;
use App\Http\Controllers\Api\Admin\VisitApiController as AdminVisitApiController;
use App\Http\Controllers\Api\Admin\SettingsApiController;
use App\Http\Controllers\Api\Admin\AccountApiController;
use App\Http\Controllers\Api\Admin\AuthApiController as AdminAuthApiController;

Route::prefix('v1')->group(function () {
    Route::post('login/request-otp', [AuthApiController::class, 'requestOtp']);
    Route::post('login/verify-otp', [AuthApiController::class, 'verifyOtp']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthApiController::class, 'logout']);
        Route::get('visits/create-data', [VisitApiController::class, 'createData']);
        Route::get('visits', [VisitApiController::class, 'index']);
        Route::post('visits', [VisitApiController::class, 'store']);
        Route::get('profile', [ProfileApiController::class, 'show']);
        Route::put('profile', [ProfileApiController::class, 'update']);
    });

    Route::prefix('admin')->group(function () {
        Route::post('login', [AdminAuthApiController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AdminAuthApiController::class, 'logout']);

        Route::get('blocks', [BlockApiController::class, 'index'])->middleware('can:view blocks');
        Route::get('blocks/create-data', [BlockApiController::class, 'createData'])->middleware('can:view blocks');
        Route::post('blocks', [BlockApiController::class, 'store'])->middleware('can:create blocks');
        Route::put('blocks/{id}', [BlockApiController::class, 'update'])->middleware('can:edit blocks');
        Route::delete('blocks/{id}', [BlockApiController::class, 'destroy'])->middleware('can:delete blocks');
        Route::get('blocks/{id}/logs', [BlockApiController::class, 'logs'])->middleware('can:view blocks');

        Route::get('floors', [FloorApiController::class, 'index'])->middleware('can:view floors');
        Route::get('floors/create-data', [FloorApiController::class, 'createData'])->middleware('can:view floors');
        Route::post('floors', [FloorApiController::class, 'store'])->middleware('can:create floors');
        Route::put('floors/{id}', [FloorApiController::class, 'update'])->middleware('can:edit floors');
        Route::delete('floors/{id}', [FloorApiController::class, 'destroy'])->middleware('can:delete floors');
        Route::get('floors/{id}/logs', [FloorApiController::class, 'logs'])->middleware('can:view floors');

        Route::get('departments', [DepartmentApiController::class, 'index'])->middleware('can:view departments');
        Route::get('departments/create-data', [DepartmentApiController::class, 'createData'])->middleware('can:view departments');
        Route::post('departments', [DepartmentApiController::class, 'store'])->middleware('can:create departments');
        Route::put('departments/{id}', [DepartmentApiController::class, 'update'])->middleware('can:edit departments');
        Route::delete('departments/{id}', [DepartmentApiController::class, 'destroy'])->middleware('can:delete departments');
        Route::get('departments/{id}/logs', [DepartmentApiController::class, 'logs'])->middleware('can:view departments');

        Route::get('officials', [OfficialApiController::class, 'index'])->middleware('can:view officials');
        Route::get('officials/create-data', [OfficialApiController::class, 'createData'])->middleware('can:view officials');
        Route::post('officials', [OfficialApiController::class, 'store'])->middleware('can:create officials');
        Route::put('officials/{id}', [OfficialApiController::class, 'update'])->middleware('can:edit officials');
        Route::delete('officials/{id}', [OfficialApiController::class, 'destroy'])->middleware('can:delete officials');
        Route::get('officials/{id}/logs', [OfficialApiController::class, 'logs'])->middleware('can:view officials');

        Route::get('documents', [DocumentApiController::class, 'index'])->middleware('can:viewAny,App\Models\Document');
        Route::post('documents', [DocumentApiController::class, 'store'])->middleware('can:create,App\Models\Document');
        Route::put('documents/{id}', [DocumentApiController::class, 'update'])->middleware('can:create,App\Models\Document');
        Route::delete('documents/{id}', [DocumentApiController::class, 'destroy'])->middleware('can:create,App\Models\Document');
        Route::get('documents/{id}/logs', [DocumentApiController::class, 'logs'])->middleware('can:viewAny,App\Models\Document');

        Route::get('visitors', [VisitorApiController::class, 'index']);
        Route::post('visitors', [VisitorApiController::class, 'store']);
        Route::put('visitors/{id}', [VisitorApiController::class, 'update']);
        Route::delete('visitors/{id}', [VisitorApiController::class, 'destroy']);
        Route::get('visitors/{id}/logs', [VisitorApiController::class, 'logs']);

        Route::get('visits', [AdminVisitApiController::class, 'index'])->middleware('can:viewAny,App\Models\Visit');
        Route::get('visits/today', [AdminVisitApiController::class, 'today'])->middleware('can:viewAny,App\Models\Visit');
        Route::post('visits', [AdminVisitApiController::class, 'store'])->middleware('can:create,App\Models\Visit');
        Route::get('visits/create-data/{visitorId}', [AdminVisitApiController::class, 'createData'])->middleware('can:create,App\Models\Visit');
        Route::get('visits/floors/{departmentId}', [AdminVisitApiController::class, 'floorsByDepartment'])->middleware('can:create,App\Models\Visit');
        Route::get('visits/blocks/{floorId}', [AdminVisitApiController::class, 'blocksByFloor'])->middleware('can:create,App\Models\Visit');
        Route::get('visits/buildings/{blockId}', [AdminVisitApiController::class, 'buildingsByBlock'])->middleware('can:create,App\Models\Visit');
        Route::get('visits/qr-image/{token}', [AdminVisitApiController::class, 'qrImage'])->middleware('can:viewAny,App\Models\Visit');
        Route::post('visits/{id}/approve', [AdminVisitApiController::class, 'approve']);
        Route::post('visits/{id}/allow-entry', [AdminVisitApiController::class, 'allowEntry']);
        Route::get('visitors/check-mobile/{mobile}', [AdminVisitApiController::class, 'checkVisitorMobile'])->middleware('can:create,App\Models\Visit');

        Route::get('settings/general', [SettingsApiController::class, 'general']);
        Route::post('settings/language', [SettingsApiController::class, 'updateLanguage']);
        Route::get('settings/translations', [SettingsApiController::class, 'translations']);
        Route::get('settings/pages', [SettingsApiController::class, 'pages']);
        Route::get('settings/activity-logs', [SettingsApiController::class, 'activityLogs'])
            ->middleware('can:view-activity-logs');

        Route::get('profile', [AccountApiController::class, 'profile']);
        Route::put('profile', [AccountApiController::class, 'updateProfile']);
        Route::get('notifications', [AccountApiController::class, 'notifications']);
        Route::post('notifications/mark-all-read', [AccountApiController::class, 'markAllNotificationsRead']);
        Route::post('notifications/{id}/mark-read', [AccountApiController::class, 'markNotificationRead']);

        Route::get('buildings', [BuildingApiController::class, 'index'])->middleware('can:view buildings');
        Route::post('buildings', [BuildingApiController::class, 'store'])->middleware('can:create buildings');
        Route::put('buildings/{id}', [BuildingApiController::class, 'update'])->middleware('can:edit buildings');
        Route::delete('buildings/{id}', [BuildingApiController::class, 'destroy'])->middleware('can:delete buildings');
        Route::get('buildings/{id}/logs', [BuildingApiController::class, 'logs'])->middleware('can:view buildings');

        Route::get('users', [UserApiController::class, 'index'])->middleware('can:view users');
        Route::get('users/create-data', [UserApiController::class, 'createData'])->middleware('can:create users');
        Route::post('users', [UserApiController::class, 'store'])->middleware('can:create users');
        Route::put('users/{id}', [UserApiController::class, 'update'])->middleware('can:edit users');
        Route::delete('users/{id}', [UserApiController::class, 'destroy'])->middleware('can:delete users');
        Route::get('users/{id}/logs', [UserApiController::class, 'logs'])->middleware('can:view users');

        Route::get('roles', [RoleApiController::class, 'index'])->middleware('can:view roles');
        Route::get('roles/create-data', [RoleApiController::class, 'createData'])->middleware('can:create roles');
        Route::post('roles', [RoleApiController::class, 'store'])->middleware('can:create roles');
        Route::put('roles/{id}', [RoleApiController::class, 'update'])->middleware('can:edit roles');
        Route::delete('roles/{id}', [RoleApiController::class, 'destroy'])->middleware('can:delete roles');
        Route::get('roles/{id}/logs', [RoleApiController::class, 'logs'])->middleware('can:view roles');

        Route::get('permissions', [PermissionApiController::class, 'index'])->middleware('can:view permissions');
        Route::post('permissions', [PermissionApiController::class, 'store'])->middleware('can:create permissions');
        Route::put('permissions/{id}', [PermissionApiController::class, 'update'])->middleware('can:edit permissions');
        Route::delete('permissions/{id}', [PermissionApiController::class, 'destroy'])->middleware('can:delete permissions');
        Route::get('permissions/{id}/logs', [PermissionApiController::class, 'logs'])->middleware('can:view permissions');
        Route::get('activity-logs/{module}/{id}', [ActivityLogApiController::class, 'index'])
            ->middleware('can:view-activity-logs');
        });
    });
});
