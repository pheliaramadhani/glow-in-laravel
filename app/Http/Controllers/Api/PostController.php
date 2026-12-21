<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    // 1. Create (POST)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => ['nullable', 'string', 'max:255'],
            'content'     => ['required', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $post = Post::create([
            'user_id'     => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
            'title'       => $validated['title'] ?? null,
            'content'     => $validated['content'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dibuat.',
            'data'    => $post,
        ], 201);
    }

    // 2. Update (PUT)
    public function update(Request $request, $id)
    {
        $post = Post::find($id);
        if (! $post) {
            return response()->json(['success' => false, 'message' => 'Postingan tidak ditemukan.'], 404);
        }

        if ((int) $post->user_id !== (int) $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan mengubah postingan ini.'], 403);
        }

        $validated = $request->validate([
            'title'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'content'     => ['required', 'string'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ]);

        $post->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil diperbarui.',
            'data'    => $post->fresh(),
        ], 200);
    }

    // 3. Delete (DELETE)
    public function destroy(Request $request, $id)
    {
        $post = Post::find($id);
        if (! $post) {
            return response()->json(['success' => false, 'message' => 'Postingan tidak ditemukan.'], 404);
        }

        if ((int) $post->user_id !== (int) $request->user()->id && $request->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan menghapus postingan ini.'], 403);
        }

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dihapus.',
        ], 200);
    }
}