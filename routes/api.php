<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ListingController;
use App\Http\Controllers\Api\V1\OfferController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\StateController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/google', [AuthController::class, 'google'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:5,1');
        Route::get('/user', [AuthController::class, 'user'])->middleware('throttle:5,1');
        Route::get('/states', [StateController::class, 'index'])->middleware('throttle:5,1');
        Route::get('/states/{state}/cities', [StateController::class, 'city'])->middleware('throttle:5,1');
        Route::get('/profile', [ProfileController::class, 'show'])->middleware('throttle:5,1');
        Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:5,1');
        Route::post('/listings', [ListingController::class, 'store']);

        Route::prefix('my-listings')->group(function () {

            Route::get('/', [ListingController::class, 'myListings']);

            Route::get('/{slug}', [ListingController::class, 'myListing']);

            Route::put('/{slug}', [ListingController::class, 'update']);

            Route::delete('/{slug}', [ListingController::class, 'destroy']);

            Route::patch('/{slug}/publish', [ListingController::class, 'publish']);

            Route::patch('/{slug}/unpublish', [ListingController::class, 'unpublish']);

            Route::patch('/{slug}/status', [ListingController::class, 'updateStatus']);
        });

        Route::prefix('offers')->controller(OfferController::class)->group(function () {
            Route::post('/{listingId}', 'store');
            Route::get('/sent', 'sent');
            Route::get('/received', 'received');
            Route::get('/{offer}', 'show');
            Route::post('/{offer}/accept', 'accept');
            Route::post('/{offer}/reject', 'reject');
            Route::post('/{offer}/counter', 'counter');
            Route::post('/{offer}/withdraw', 'withdraw');
        });

        Route::prefix('transactions')
            ->controller(TransactionController::class)
            ->group(function () {
                Route::get('/', 'index');
                Route::get('/buying', 'buying');
                Route::get('/selling', 'selling');
                Route::get('/{transactionId}', 'show');
                Route::patch('/{transactionId}/start', 'start');
                Route::patch('/{transactionId}/confirm-receipt', 'confirmReceipt');
                Route::patch('/{transactionId}/cancel', 'cancel');
                Route::post('/{transactionId}/dispute', 'dispute');
            });

        Route::prefix('admin/transactions')
            ->middleware('admin')
            ->controller(TransactionController::class)
            ->group(function () {
                Route::patch('/{transactionId}/dispute/resolve', 'resolveDispute');
            });
    });
});

Route::prefix('v1')->group(function () {
    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
        Route::get('/listings/{listing:slug}', [ListingController::class, 'show']);
        Route::get(
            '/listings/{slug}/related',
            [ListingController::class, 'related']
        );

        Route::get(
            '/listings/recommendations/browsing',
            [ListingController::class, 'browsingRecommendations']
        );
    });
});

Route::prefix('v1')->group(function () {
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/listings', [ListingController::class, 'index']);
    // Route::get('/listings/{listing:slug}', [ListingController::class, 'show']);
});
