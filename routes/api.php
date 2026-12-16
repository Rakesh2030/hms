
<?php

use Illuminate\Support\Facades\Route;

// OLD API CONTROLLERS
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\BedAllotmentController;
use App\Http\Controllers\Api\BedController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\SettingController;

// V1 API CONTROLLERS
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DoctorScheduleController;
use App\Http\Controllers\Api\V1\PatientPortalController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PdfExportController;
use App\Http\Controllers\Api\V1\DoctorController as V1DoctorController;
use App\Http\Controllers\Api\V1\PatientController as V1PatientController;
use App\Http\Controllers\Api\V1\AppointmentController as V1AppointmentController;
use App\Http\Controllers\Api\V1\PrescriptionController as V1PrescriptionController;
use App\Http\Controllers\Api\V1\RoomController as V1RoomController;
use App\Http\Controllers\Api\V1\BedController as V1BedController;
use App\Http\Controllers\Api\V1\BedAllotmentController as V1BedAllotmentController;
use App\Http\Controllers\Api\V1\BillingController as V1BillingController;
use App\Http\Controllers\Api\V1\SettingController as V1SettingController;


// ========================================
// OLD API RESOURCE REGISTRATION
// ========================================

$registerHmsResources = function (string $namePrefix): void {

    Route::middleware('role:Admin')->group(function () use ($namePrefix) {

        Route::apiResource('doctors', DoctorController::class)
            ->names("{$namePrefix}doctors");

        Route::apiResource('patients', PatientController::class)
            ->names("{$namePrefix}patients");

        Route::apiResource('rooms', RoomController::class)
            ->names("{$namePrefix}rooms");

        Route::apiResource('beds', BedController::class)
            ->names("{$namePrefix}beds");

        Route::apiResource('bed-allotments', BedAllotmentController::class)
            ->names("{$namePrefix}bed-allotments");

        Route::apiResource('billings', BillingController::class)
            ->names("{$namePrefix}billings");

        Route::get('settings', [SettingController::class, 'index']);
        Route::post('settings', [SettingController::class, 'update']);
    });

    Route::middleware('role:Admin|Doctor')->group(function () use ($namePrefix) {

        Route::apiResource('appointments', AppointmentController::class)
            ->names("{$namePrefix}appointments");

        Route::apiResource('prescriptions', PrescriptionController::class)
            ->names("{$namePrefix}prescriptions");
    });
};


// ========================================
// OLD API (/api/*)
// Backward compatibility for Blade AJAX
// ========================================

Route::middleware(['auth:sanctum'])->group(function () use ($registerHmsResources) {

    $registerHmsResources('api.');
});


// ========================================
// VERSIONED API (/api/v1/*)
// ========================================

Route::prefix('v1')->group(function () {

    // Authentication routes
    Route::prefix('auth')->group(function () {

        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1');

        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {

            Route::get('me', [AuthController::class, 'me']);

            Route::post('logout', [AuthController::class, 'logout']);
        });
    });

    // Public payment gateway webhooks (signature verified inside controller)
    Route::post('webhooks/payment/{provider}', [PaymentController::class, 'webhook'])
        ->whereIn('provider', ['stripe', 'razorpay'])
        ->middleware('throttle:60,1');

    // Protected V1 API routes
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

        // Admin routes
        Route::middleware('role:Admin')->group(function () {

            Route::apiResource('doctors', V1DoctorController::class)
                ->names('api.v1.doctors');

            Route::apiResource('patients', V1PatientController::class)
                ->names('api.v1.patients');

            Route::apiResource('rooms', V1RoomController::class)
                ->names('api.v1.rooms');

            Route::apiResource('beds', V1BedController::class)
                ->names('api.v1.beds');

            Route::apiResource('bed-allotments', V1BedAllotmentController::class)
                ->names('api.v1.bed-allotments');

            Route::apiResource('billings', V1BillingController::class)
                ->names('api.v1.billings');

            Route::get('settings', [V1SettingController::class, 'index']);

            Route::match(['post', 'put'], 'settings', [V1SettingController::class, 'update']);
        });

        // Available doctor slots for any authenticated user
        Route::get('doctors/{doctor}/available-slots', [DoctorScheduleController::class, 'availableSlots']);

        // PDF downloads & Payment checkout (authorized by BillingPolicy / PrescriptionPolicy)
        Route::get('billings/{billing}/pdf', [PdfExportController::class, 'billingInvoice']);
        Route::get('prescriptions/{prescription}/pdf', [PdfExportController::class, 'prescriptionSheet']);
        Route::post('billings/{billing}/checkout', [PaymentController::class, 'checkout']);
        Route::post('billings/{billing}/verify-payment', [PaymentController::class, 'verify']);

        // Admin and Doctor routes
        Route::middleware('role:Admin|Doctor')->group(function () {

            Route::apiResource('doctor-schedules', DoctorScheduleController::class)
                ->names('api.v1.doctor-schedules');

            Route::apiResource('appointments', V1AppointmentController::class)
                ->names('api.v1.appointments');

            Route::apiResource('prescriptions', V1PrescriptionController::class)
                ->names('api.v1.prescriptions');
        });

        // Patient Portal
        Route::middleware('role:Patient')->prefix('patient')->group(function () {

            Route::get('doctors', [PatientPortalController::class, 'doctors']);

            Route::get('appointments', [PatientPortalController::class, 'appointments']);

            Route::post('appointments', [PatientPortalController::class, 'bookAppointment']);

            Route::patch('appointments/{appointment}/cancel', [PatientPortalController::class, 'cancelAppointment']);

            Route::get('prescriptions', [PatientPortalController::class, 'prescriptions']);

            Route::get('billings', [PatientPortalController::class, 'billings']);
        });
    });
});
