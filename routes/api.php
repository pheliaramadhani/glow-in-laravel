<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\NotificationController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Authenticated user's own profile & public profiles
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
    Route::get('/profile/followers', [FollowController::class, 'followers']);
    Route::get('/profile/following', [FollowController::class, 'following']);
    Route::post('/users/{id}/follow', [FollowController::class, 'follow']);
    Route::delete('/users/{id}/follow', [FollowController::class, 'unfollow']);
    Route::get('/users/{user:username}', [ProfileController::class, 'showUser']);

    // Chat API routes
    Route::get('/chat-users', [ChatController::class, 'users']);
    Route::apiResource('messages', ChatController::class);
});


// Baca feed/detail tetap jalan (jangan dihapus kalau dipakai halaman lain)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/posts', [PostController::class, 'index'])->name('api.posts.index');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('api.posts.show');
});

// 3 endpoint tugasmu (Role postinger)
Route::middleware(['auth:sanctum', 'role:postinger'])->group(function () {
    Route::post('/posts', [PostController::class, 'store'])->name('api.posts.store');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('api.posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('api.posts.destroy');
});

// Fase 2: Role spesialis (Reaksi/Dukungan & Notifikasi)
Route::middleware(['auth:sanctum', 'role:spesialis'])->group(function () {
    // Reaksi / Dukungan
    Route::post('/posts/{post}/like', [LikeController::class, 'store']);
    Route::put('/posts/{post}/like', [LikeController::class, 'update']);
    Route::delete('/posts/{post}/like', [LikeController::class, 'destroy']);

    // Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/realtime', [NotificationController::class, 'realtime']);
    Route::put('/notifications/read', [NotificationController::class, 'markAllRead']);
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);
});