<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\SetPermissionsTeamId;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
    });
});

Route::prefix('v1/{tenant:slug}')
    ->middleware(['auth:sanctum', IdentifyTenant::class, EnsureTenantUser::class, SetPermissionsTeamId::class, EnsureTenantIsActive::class])
    ->scopeBindings()
    ->group(function () {
        Route::apiResource('customers', CustomerController::class);
        Route::apiResource('invoices', InvoiceController::class)->except(['update']);
        Route::apiResource('payments', PaymentController::class)->except(['update']);
    });
