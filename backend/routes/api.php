<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\BidController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;

Broadcast::routes(['middleware' => ['api', 'auth:sanctum']]);

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public Routes
Route::get('/auctions', [AuctionController::class, 'index']);
Route::get('/auctions/{auction}', [AuctionController::class, 'show']);
Route::get('/auctions/{auction}/bids', [BidController::class, 'index']);

// Protected Routes (Sanctum Auth)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Seller's specific listing list
    Route::get('/my-auctions', [AuctionController::class, 'myAuctions']);

    // Auction CRUD
    Route::post('/auctions', [AuctionController::class, 'store']);
    Route::put('/auctions/{auction}', [AuctionController::class, 'update']);
    Route::delete('/auctions/{auction}', [AuctionController::class, 'destroy']);

    // Bid Placement
    Route::post('/auctions/{auction}/bids', [BidController::class, 'store']);

    // Buy Now
    Route::post('/auctions/{auction}/buy-now', [AuctionController::class, 'buyNow']);
});
