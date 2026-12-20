<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /**
     * Aturan PHP Native: hanya bisa chat dengan user yang diikuti,
     * atau lawan booking yang sudah confirmed/completed dan sudah dibayar.
     */
    private function canMessageUser(int $userId, int $targetId): bool
    {
        if ($targetId < 1 || $targetId === $userId) {
            return false;
        }

        $result = DB::selectOne(
            "SELECT (
                EXISTS(SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?) OR
                EXISTS(SELECT 1 FROM bookings b JOIN schedules s ON s.id = b.schedule_id
                    WHERE b.postinger_id = ? AND s.spesialis_id = ?
                      AND b.status IN ('confirmed', 'completed') AND b.payment_status = 'paid') OR
                EXISTS(SELECT 1 FROM bookings b JOIN schedules s ON s.id = b.schedule_id
                    WHERE b.postinger_id = ? AND s.spesialis_id = ?
                      AND b.status IN ('confirmed', 'completed') AND b.payment_status = 'paid')
            ) AS can_message",
            [$userId, $targetId, $userId, $targetId, $targetId, $userId]
        );

        return $result && (int) $result->can_message === 1;
    }

    /**
     * Daftar kontak chat (following + lawan booking yang sudah dibayar).
     */
    private function getContacts(int $userId)
    {
        return collect(DB::select(
            "SELECT DISTINCT u.id, u.username, u.name, u.profile_pic,
                    CASE WHEN pb.postinger_id IS NULL THEN 0 ELSE 1 END AS is_booking_contact
                FROM users u
                LEFT JOIN (
                    SELECT b.postinger_id, s.spesialis_id
                    FROM bookings b JOIN schedules s ON s.id = b.schedule_id
                    WHERE b.status IN ('confirmed', 'completed') AND b.payment_status = 'paid'
                ) pb ON (pb.postinger_id = ? AND pb.spesialis_id = u.id)
                    OR (pb.postinger_id = u.id AND pb.spesialis_id = ?)
                WHERE u.id IN (SELECT following_id FROM follows WHERE follower_id = ?)
                    OR pb.postinger_id IS NOT NULL
                ORDER BY u.name, u.username",
            [$userId, $userId, $userId]
        ));
    }

    /**
     * JSON: daftar kontak chat (untuk halaman Messages, sama seperti PHP Native).
     */
    public function contactsJson()
    {
        return response()->json($this->getContacts(Auth::id()));
    }

    /**
     * JSON: riwayat pesan dengan satu kontak (sama seperti PHP Native).
     */
    public function messagesJson($userId)
    {
        $userId = (int) $userId;

        if (! $this->canMessageUser(Auth::id(), $userId)) {
            return response()->json(['error' => 'Chat hanya tersedia untuk kontak yang diikuti atau booking yang sudah terbayar.'], 403);
        }

        $messages = Message::where(function ($query) use ($userId) {
                $query->where('sender_id', Auth::id())->where('receiver_id', $userId);
            })
            ->orWhere(function ($query) use ($userId) {
                $query->where('sender_id', $userId)->where('receiver_id', Auth::id());
            })
            ->orderBy('created_at', 'asc')
            ->get(['sender_id', 'receiver_id', 'message', 'created_at']);

        // Tandai pesan masuk sebagai sudah dibaca.
        Message::where('sender_id', $userId)
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    public function index()
    {
        $contacts = $this->getContacts(Auth::id());

        return view('chat.index', [
            'contacts' => $contacts,
            'activeUser' => null,
            'messages' => collect(),
        ]);
    }

    public function show($userId)
    {
        $userId = (int) $userId;

        if (! $this->canMessageUser(Auth::id(), $userId)) {
            abort(403, 'Chat hanya tersedia untuk kontak yang diikuti atau booking yang sudah terbayar.');
        }

        $activeUser = User::findOrFail($userId);
        $contacts = $this->getContacts(Auth::id());

        $messages = Message::where(function ($query) use ($userId) {
                $query->where('sender_id', Auth::id())->where('receiver_id', $userId);
            })
            ->orWhere(function ($query) use ($userId) {
                $query->where('sender_id', $userId)->where('receiver_id', Auth::id());
            })
            ->orderBy('created_at', 'asc')
            ->get();

        // Tandai pesan masuk sebagai sudah dibaca.
        Message::where('sender_id', $userId)
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('chat.index', compact('contacts', 'activeUser', 'messages'));
    }

    public function store(Request $request, $userId)
    {
        $userId = (int) $userId;
        $validated = $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        if (! $this->canMessageUser(Auth::id(), $userId)) {
            abort(403, 'Chat hanya tersedia untuk kontak yang diikuti atau booking yang sudah terbayar.');
        }

        Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $userId,
            'message' => trim($validated['message']),
        ]);

        // Halaman Messages (JS fetch) memanggil endpoint ini sebagai JSON, sama seperti PHP Native.
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Message sent']);
        }

        return redirect()->route('chat.show', $userId);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        $message = Message::where('id', $id)
            ->where('sender_id', Auth::id())
            ->firstOrFail();

        $message->update(['message' => trim($validated['message'])]);

        return back()->with('success', 'Pesan berhasil diubah.');
    }

    public function destroy($id)
    {
        $message = Message::where('id', $id)
            ->where('sender_id', Auth::id())
            ->firstOrFail();

        $message->delete();

        return back()->with('success', 'Pesan berhasil dihapus.');
    }
}
