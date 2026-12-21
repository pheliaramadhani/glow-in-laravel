<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Authenticated user's own profile & public profiles
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
    Route::delete('/profile', [ProfileController::class, 'destroyAccount']);
    Route::get('/profile/followers', [FollowController::class, 'followers']);
    Route::get('/profile/following', [FollowController::class, 'following']);
    Route::post('/users/{id}/follow', [FollowController::class, 'follow']);
    Route::delete('/users/{id}/follow', [FollowController::class, 'unfollow']);
    Route::get('/users/{user:username}', [ProfileController::class, 'showUser']);

    // Chat API routes
    Route::get('/chat-users', [ChatController::class, 'users']);
    Route::apiResource('messages', ChatController::class);
});

// API routes handle the actual data transactions
Route::apiResource('posts', PostController::class)
    ->names('api.posts')
    ->middleware('auth:sanctum');

// Jaki API: explicit CRUD endpoints (registered last to select these handlers).
use App\Http\Controllers\Api\Jaki\BookingController as JakiBookingApiController;
use App\Http\Controllers\Api\Jaki\MessageController as JakiMessageApiController;
use App\Http\Controllers\Api\Jaki\ScheduleController as JakiScheduleApiController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/messages', [JakiMessageApiController::class, 'store']);
    Route::put('/messages/{id}', [JakiMessageApiController::class, 'update']);
    Route::delete('/messages/{id}', [JakiMessageApiController::class, 'destroy']);
    Route::post('/schedules', [JakiScheduleApiController::class, 'store']);
    Route::put('/schedules/{id}', [JakiScheduleApiController::class, 'update']);
    Route::delete('/schedules/{id}', [JakiScheduleApiController::class, 'destroy']);
    Route::post('/bookings', [JakiBookingApiController::class, 'store']);
    Route::put('/bookings/{id}', [JakiBookingApiController::class, 'update']);
    Route::delete('/bookings/{id}', [JakiBookingApiController::class, 'destroy']);
});
