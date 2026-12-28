<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SpecialistController;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman pembuka (publik) -> dari sini ke login. Yang sudah login dilewatkan ke halaman utama.
Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::get('/home', [HomeController::class, 'index'])
    ->middleware(['auth', 'role:postinger,spesialis,admin'])
    ->name('home');

Route::middleware('auth')->group(function () {
    // === API endpoints (JSON) ===
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/notifications/realtime', [NotificationController::class, 'realtime'])->name('notifications.realtime');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::put('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
        Route::get('/images', [PostController::class, 'listImages'])->name('images');
        Route::get('/users', [HomeController::class, 'searchUsers'])->name('users');
    });

    // Halaman buat post. ?post_id=... dipakai semua role untuk menulis komentar;
    // membuat post baru tetap hanya untuk postinger (dicek di controller).
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');

    // === Postinger-only routes ===
    Route::middleware('role:postinger')->group(function () {
        // Post routes
        Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
        Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

        // Specialists & Bookings (postinger only)
        Route::get('/specialists', [SpecialistController::class, 'index'])->name('specialists');
        Route::get('/my-bookings', [BookingController::class, 'myBookings'])->name('my-bookings');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::put('/bookings/{id}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::put('/bookings/{id}/pay', [BookingController::class, 'simulatePayment'])->name('bookings.pay');
    });

    // === Reactions / Like (postinger & spesialis) ===
    Route::middleware('role:postinger,spesialis')->group(function () {
        Route::post('/posts/{post}/like', [LikeController::class, 'toggle'])->name('posts.like');
    });

    // Report (all authenticated roles, same as PHP Native pages/report.php)
    Route::get('/report', [ReportController::class, 'create'])->name('report.create');
    Route::post('/report', [ReportController::class, 'store'])->name('report.store');

    // === Comments API (session + CSRF, sesuai PHP Native checkApiKey) ===
    Route::apiResource('api/comments', \App\Http\Controllers\Api\CommentController::class)
        ->names('comments');

    // === Shared routes (all roles) ===
    Route::get('/explore', [HomeController::class, 'explore'])->name('explore');
    Route::get('/leaderboard', [LeaderboardController::class, 'page'])->name('leaderboard.page');
    Route::get('/notifications', [NotificationController::class, 'page'])->name('notifications.page');

    // Post detail (semua role bisa lihat)
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');

    // Detail alias (legacy)
    Route::get('/detail', function (Request $request) {
        $postId = $request->query('id', $request->query('post_id', 1));
        $post = Post::with(['user', 'comments.user'])->withCount(['comments', 'likes'])->find($postId);
        if (! $post) {
            abort(404);
        }

        return view('comments.detail', compact('post'));
    })->name('detail');

    // Public profile pages
    Route::get('/u/{user:username}', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/followers', [ProfileController::class, 'followers'])->name('followers');
    Route::get('/following', [ProfileController::class, 'following'])->name('following');
    Route::post('/u/{user:username}/follow', [ProfileController::class, 'follow'])->name('profile.follow');
    Route::delete('/u/{user:username}/follow', [ProfileController::class, 'unfollow'])->name('profile.unfollow');

    // Breeze default profile settings routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Chat routes
    Route::get('/chat-contacts', [ChatController::class, 'contactsJson'])->name('chat.contacts');
    Route::get('/chat/{userId}/messages', [ChatController::class, 'messagesJson'])->name('chat.messages');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{userId}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{userId}', [ChatController::class, 'store'])->name('chat.store');
    Route::put('/chat/message/{id}', [ChatController::class, 'update'])->name('chat.update');
    Route::delete('/chat/message/{id}', [ChatController::class, 'destroy'])->name('chat.destroy');

    // === Spesialis routes ===
    Route::prefix('spesialis')->middleware('role:spesialis')->name('spesialis.')->group(function () {
        Route::get('/dashboard', [SpecialistController::class, 'dashboard'])->name('dashboard');
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule');
        Route::post('/schedule', [ScheduleController::class, 'store'])->name('schedule.store');
        Route::delete('/schedule/{id}', [ScheduleController::class, 'destroy'])->name('schedule.destroy');
        Route::get('/bookings', [BookingController::class, 'specialistBookings'])->name('bookings');
        Route::put('/bookings/{id}/accept', [BookingController::class, 'accept'])->name('bookings.accept');
        Route::put('/bookings/{id}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
        Route::put('/bookings/{id}/complete', [BookingController::class, 'complete'])->name('bookings.complete');
    });

    // === Admin routes ===
    Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
        Route::put('/reports/{id}', [AdminController::class, 'updateReport'])->name('reports.update');
        Route::delete('/reports/{id}', [AdminController::class, 'destroyReport'])->name('reports.destroy');
        Route::delete('/reports/{id}/content', [AdminController::class, 'destroyReportedContent'])->name('reports.destroy-content');

        // Category management (Web CRUD)
        Route::resource('categories', AdminCategoryController::class)
            ->except(['create', 'show', 'edit']);
    });
});

Route::redirect('/dashboard', '/')->name('dashboard');

require __DIR__.'/auth.php';
// Jaki pages and session-backed actions.
use App\Http\Controllers\Jaki\PagesController as JakiPagesController;
use App\Http\Controllers\Api\Jaki\BookingController as JakiBookingApiController;
use App\Http\Controllers\Api\Jaki\MessageController as JakiMessageApiController;
use App\Http\Controllers\Api\Jaki\ScheduleController as JakiScheduleApiController;

Route::middleware('auth')->prefix('jaki')->name('jaki.')->group(function () {
    Route::get('/messages', [JakiPagesController::class, 'messages'])->name('messages.index');
    Route::post('/messages', [JakiMessageApiController::class, 'store'])->name('messages.store');
    Route::put('/messages/{id}', [JakiMessageApiController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{id}', [JakiMessageApiController::class, 'destroy'])->name('messages.destroy');
    Route::get('/schedules', [JakiPagesController::class, 'schedules'])->name('schedules.index');
    Route::post('/schedules', [JakiScheduleApiController::class, 'store'])->name('schedules.store');
    Route::put('/schedules/{id}', [JakiScheduleApiController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{id}', [JakiScheduleApiController::class, 'destroy'])->name('schedules.destroy');
    Route::get('/bookings', [JakiPagesController::class, 'bookings'])->name('bookings.index');
    Route::post('/bookings', [JakiBookingApiController::class, 'store'])->name('bookings.store');
    Route::put('/bookings/{id}', [JakiBookingApiController::class, 'update'])->name('bookings.update');
    Route::delete('/bookings/{id}', [JakiBookingApiController::class, 'destroy'])->name('bookings.destroy');
});
