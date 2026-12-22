<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * Display a listing of posts.
     */
    public function index(Request $request): JsonResponse
    {
        $posts = Post::with('user')
            ->with('category')
            ->withCount(['comments', 'likes'])
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => $posts,
        ]);
    }

    /**
     * Display the specified post.
     */
    public function show(Post $post): JsonResponse
    {
        $post->load(['user', 'category', 'comments.user'])
            ->loadCount(['comments', 'likes']);

        return response()->json([
            'success' => true,
            'data'    => $post,
        ]);
    }

    // 1. Create (POST)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content'     => ['required', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'image'       => ['nullable', 'string', 'max:255'],
            'is_anonymous'=> ['sometimes', 'boolean'],
        ]);

        $post = Post::create([
            'user_id'      => $request->user()->id,
            'category_id'  => $validated['category_id'] ?? null,
            'content'      => $validated['content'],
            'image'        => $validated['image'] ?? null,
            'is_anonymous' => $validated['is_anonymous'] ?? false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dibuat.',
            'data'    => $post->load('user'),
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
            'content'     => ['sometimes', 'required', 'string'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'image'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_anonymous'=> ['sometimes', 'boolean'],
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
