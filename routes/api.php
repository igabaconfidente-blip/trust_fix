<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\SectorController;
use App\Http\Controllers\Api\V1\ServiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/register-client', [AuthController::class, 'registerClient']);
    Route::post('auth/register-technician', [AuthController::class, 'registerTechnician']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::patch('me', [AuthController::class, 'updateMe']);

        Route::middleware('role:ADMIN')->prefix('admin')->group(function () {
            Route::get('technician-applications', [AdminController::class, 'applications']);
            Route::get('technician-applications/{application}', [AdminController::class, 'application']);
            Route::patch('technician-applications/{application}/approve', [AdminController::class, 'approveApplication']);
            Route::patch('technician-applications/{application}/reject', [AdminController::class, 'rejectApplication']);
            Route::get('users', [AdminController::class, 'users']);
            Route::patch('users/{user}/status', [AdminController::class, 'updateUserStatus']);
            Route::post('sectors', [AdminController::class, 'storeSector']);
            Route::put('sectors/{sector}', [AdminController::class, 'updateSector']);
            Route::delete('sectors/{sector}', [AdminController::class, 'deleteSector']);
        });

        Route::get('sectors', [SectorController::class, 'index']);
        Route::get('sectors/{sector}', [SectorController::class, 'show']);
        Route::get('sectors/{sector}/technicians', [SectorController::class, 'technicians']);
        Route::get('technicians/{user}/availability', [AvailabilityController::class, 'forTechnician']);
        Route::post('service-requests', [ServiceController::class, 'storeRequest'])->middleware('role:CLIENT');
        Route::get('service-requests', [ServiceController::class, 'requests']);
        Route::patch('service-requests/{serviceRequest}/accept', [ServiceController::class, 'acceptRequest'])->middleware('role:TECHNICIAN');
        Route::patch('service-requests/{serviceRequest}/decline', [ServiceController::class, 'declineRequest'])->middleware('role:TECHNICIAN');
        Route::post('service-requests/{serviceRequest}/quotation', [ServiceController::class, 'quotation'])->middleware('role:TECHNICIAN');
        Route::post('quotations/{quotation}/accept', [ServiceController::class, 'acceptQuotation'])->middleware('role:CLIENT');
        Route::post('quotations/{quotation}/decline', [ServiceController::class, 'declineQuotation'])->middleware('role:CLIENT');
        Route::get('bookings', [ServiceController::class, 'bookings']);
        Route::patch('bookings/{booking}/status', [ServiceController::class, 'updateBookingStatus'])->middleware('role:TECHNICIAN');
        Route::post('bookings/{booking}/cancel', [ServiceController::class, 'cancelBooking']);
        Route::post('bookings/{booking}/review', [ServiceController::class, 'review'])->middleware('role:CLIENT');
        Route::get('notifications', [ServiceController::class, 'notifications']);
        Route::patch('notifications/{notification}/read', [ServiceController::class, 'readNotification']);
        Route::middleware('role:TECHNICIAN')->prefix('technician')->group(function () {
            Route::get('availability', [AvailabilityController::class, 'index']);
            Route::post('availability', [AvailabilityController::class, 'store']);
            Route::post('availability-blocks', [AvailabilityController::class, 'block']);
        });
    });

    Route::get('technicians/{user}/reviews', [SectorController::class, 'reviews']);
    Route::get('technicians/{user}', [SectorController::class, 'publicProfile']);
});
