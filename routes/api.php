<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\Jaki\BookingController as JakiBookingApiController;
use App\Http\Controllers\Api\Jaki\MessageController as JakiMessageApiController;
use App\Http\Controllers\Api\Jaki\ScheduleController as JakiScheduleApiController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\NotificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());

    // Profile & follow
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
    Route::delete('/profile', [ProfileController::class, 'destroyAccount']);
    Route::get('/profile/followers', [FollowController::class, 'followers']);
    Route::get('/profile/following', [FollowController::class, 'following']);
    Route::post('/users/{id}/follow', [FollowController::class, 'follow']);
    Route::delete('/users/{id}/follow', [FollowController::class, 'unfollow']);
    Route::get('/users/{id}/follow/status', [FollowController::class, 'followStatus']);
    Route::delete('/users/{id}/follower', [FollowController::class, 'removeFollower']);
    Route::get('/users/{user:username}', [ProfileController::class, 'showUser']);

    // Chat
    Route::get('/chat-users', [ChatController::class, 'users']);
    Route::apiResource('messages', ChatController::class);

    // Posts read
    Route::get('/posts', [PostController::class, 'index'])->name('api.posts.index');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('api.posts.show');

    // Categories read (opsional untuk semua role yang login)
    Route::get('/categories', [CategoryController::class, 'index'])->name('api.categories.index');

    // Comments API
    Route::get('/posts/{post}/comments', [CommentController::class, 'index'])->name('api.posts.comments.index');
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->name('api.posts.comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('api.comments.destroy');

    // Notifications API
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/realtime', [NotificationController::class, 'realtime']);
    Route::put('/notifications/read', [NotificationController::class, 'markAllRead']);
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);
});

// 3 endpoint wajib tugasmu (Role postinger)
Route::middleware(['auth:sanctum', 'role:postinger'])->group(function () {
    Route::post('/posts', [PostController::class, 'store'])->name('api.posts.store');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('api.posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('api.posts.destroy');
});

// 3 endpoint tugas Spesialis (Reaksi / Dukungan)
Route::middleware(['auth:sanctum', 'role:spesialis'])->group(function () {
    Route::post('/posts/{post}/like', [LikeController::class, 'store'])->name('api.posts.like.store');
    Route::put('/posts/{post}/like', [LikeController::class, 'update'])->name('api.posts.like.update');
    Route::delete('/posts/{post}/like', [LikeController::class, 'destroy'])->name('api.posts.like.destroy');
});

// 3 endpoint tugas Admin (Kategori Topik)
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/categories', [CategoryController::class, 'store'])->name('api.categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('api.categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('api.categories.destroy');
});

// Jaki API: explicit CRUD endpoints (registered last to select these handlers).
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
