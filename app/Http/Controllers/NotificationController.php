<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifs = Notification::with('actor')->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')->limit(50)->get();
        return response()->json($notifs);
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

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->update(['is_read' => true]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }

    public function page(Request $request)
    {
        $notifs = Notification::with('actor')->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')->limit(50)->get();
        return view('notifications.index', compact('notifs'));
    }
    // PUT /api/notifications/{notification}/read
    public function markRead(Request $request, Notification $notification)
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak diizinkan mengubah notifikasi ini.',
            ], 403);
        }

        $notification->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'data' => $notification,
        ]);
    }

    // DELETE /api/notifications/{notification}
    public function destroy(Request $request, Notification $notification)
    {
        if ($notification->user_id !== $request->user()->id) {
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
