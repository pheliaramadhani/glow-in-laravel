<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function show(Request $request, $post)
    {
        $postModel = Post::with(['user', 'comments.user', 'likes'])
            ->withCount(['comments', 'likes'])
            ->findOrFail($post);

        if (view()->exists('posts.show')) {
            return view('posts.show', ['post' => $postModel]);
        }

        if (view()->exists('comments.detail')) {
            return view('comments.detail', ['post' => $postModel]);
        }

        $posts = Post::with(['user', 'likes'])
            ->withCount(['comments', 'likes'])
            ->latest()
            ->get();

        return view('home', [
            'post'  => $postModel,
            'posts' => $posts,
        ]);
    }

    public function edit(Request $request, $post)
    {
        $postModel = Post::findOrFail($post);

        $user = $request->user();
        if ((int) $postModel->user_id !== (int) $user->id && ($user->role ?? null) !== 'admin') {
            abort(403, 'Tidak diizinkan mengedit postingan ini.');
        }

        if (view()->exists('posts.edit')) {
            return view('posts.edit', ['post' => $postModel]);
        }

        $posts = Post::with(['user', 'likes'])
            ->withCount(['comments', 'likes'])
            ->latest()
            ->get();

        return view('home', [
            'posts'       => $posts,
            'editingPost' => $postModel,
        ]);
    }

    public function update(Request $request, $post)
    {
        $postModel = Post::findOrFail($post);

        $user = $request->user();
        if ((int) $postModel->user_id !== (int) $user->id && ($user->role ?? null) !== 'admin') {
            abort(403, 'Tidak diizinkan mengubah postingan ini.');
        }

        $validated = $request->validate([
            'title'       => ['nullable', 'string', 'max:255'],
            'content'     => ['required', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $postModel->update($validated);

        return redirect()
            ->route('posts.show', $postModel->id)
            ->with('success', 'Postingan berhasil diperbarui.');
    }

    public function destroy(Request $request, $post)
    {
        $postModel = Post::findOrFail($post);

        $user = $request->user();
        if ((int) $postModel->user_id !== (int) $user->id && ($user->role ?? null) !== 'admin') {
            abort(403, 'Tidak diizinkan menghapus postingan ini.');
        }

        $postModel->delete();

        return redirect('/')
            ->with('success', 'Postingan berhasil dihapus.');
    }
}