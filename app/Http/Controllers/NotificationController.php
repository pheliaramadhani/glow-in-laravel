<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifs = Notification::with('actor')->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')->limit(50)->get();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json($notifs);
        }

        return view('notifications.index', compact('notifs'));
    }

    public function realtime(Request $request)
    {
        $count = Notification::where('user_id', $request->user()->id)->where('is_read', false)->count();
        $latest = Notification::with('actor')->where('user_id', $request->user()->id)
            ->where('is_read', false)->orderBy('id', 'desc')->first();

        return response()->json([
            'unread_count' => $count,
            'latest' => $latest ? ['id' => $latest->id, 'type' => $latest->type,
                'username' => $latest->actor?->username, 'name' => $latest->actor?->name,
                'profile_pic' => $latest->actor?->profile_pic] : null,
        ]);
    }

    public function page(Request $request)
    {
        $notifs = Notification::with('actor')->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')->limit(50)->get();

        return view('notifications.index', compact('notifs'));
    }

    public function markAllRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi ditandai sudah dibaca.',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan mengakses notifikasi ini.',
            ], 403);
        }

        $notification->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'data'    => $notification->fresh(),
        ]);
    }

    public function destroy(Request $request, Notification $notification): JsonResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan menghapus notifikasi ini.',
            ], 403);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dihapus.',
        ]);
    }
}
