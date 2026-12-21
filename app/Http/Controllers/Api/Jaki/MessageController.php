<?php

namespace App\Http\Controllers\Api\Jaki;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['receiver_id' => ['required', 'integer', 'exists:users,id'], 'message' => ['required', 'string', 'max:5000']]);
        $message = Message::create(['sender_id' => $request->user()->id, 'receiver_id' => $data['receiver_id'], 'message' => trim($data['message']), 'is_read' => false]);
        return response()->json(['data' => $message->load(['sender:id,name,username', 'receiver:id,name,username'])], 201);
    }

    public function update(Request $request, int $id)
    {
        $message = Message::find($id);
        if (!$message) return response()->json(['message' => 'Pesan tidak ditemukan.'], 404);
        if ((int) $message->sender_id !== (int) $request->user()->id && (int) $message->receiver_id !== (int) $request->user()->id) return response()->json(['message' => 'Tidak berhak mengubah pesan ini.'], 403);
        $data = $request->validate(['message' => ['sometimes', 'required', 'string', 'max:5000'], 'is_read' => ['sometimes', 'boolean']]);
        if (array_key_exists('message', $data) && (int) $message->sender_id !== (int) $request->user()->id) return response()->json(['message' => 'Hanya pengirim dapat mengedit isi pesan.'], 403);
        $message->update($data);
        return response()->json(['data' => $message->fresh()]);
    }

    public function destroy(Request $request, int $id)
    {
        $message = Message::find($id);
        if (!$message) return response()->json(['message' => 'Pesan tidak ditemukan.'], 404);
        if ((int) $message->sender_id !== (int) $request->user()->id) return response()->json(['message' => 'Hanya pengirim dapat menghapus pesan.'], 403);
        $message->delete();
        return response()->json(['message' => 'Pesan dihapus.']);
    }
}
