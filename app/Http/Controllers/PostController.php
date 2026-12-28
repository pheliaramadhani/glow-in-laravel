<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class PostController extends Controller
{
    public function create(Request $request)
    {
        // Mode komentar (?post_id=...): halaman ini dipakai untuk membalas postingan, semua role boleh.
        $commentPost = null;
        if ($request->filled('post_id')) {
            $commentPost = Post::findOrFail($request->query('post_id'));
        } elseif (! $request->user()->isPostinger()) {
            // Tanpa post_id berarti membuat post baru: tetap hanya untuk postinger.
            // Arahkan sama seperti RoleMiddleware (ke halaman sesuai role).
            return redirect($request->user()->isSpesialis() ? route('spesialis.dashboard') : route('admin.dashboard'));
        }

        $categories = Category::orderBy('name')->get();
        $images = $this->getImageList();

        return view('posts.create', compact('categories', 'images', 'commentPost'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'content'      => ['required', 'string', 'max:10000'],
            'category_id'  => ['nullable', 'exists:categories,id'],
            'image'        => ['nullable', 'string', 'max:255'],
            'is_anonymous' => ['boolean'],
        ]);

        $request->user()->posts()->create([
            'category_id'  => $validated['category_id'] ?? null,
            'content'      => $validated['content'],
            'image'        => $validated['image'] ?? null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);

        return redirect()->route('home')->with('status', 'Post created');
    }

    public function show(Request $request, $post)
    {
        $postModel = Post::with(['user', 'category', 'comments.user'])
            ->withCount(['comments', 'likes'])
            ->findOrFail($post);

        $user = $request->user();
        $postModel->is_liked = $postModel->likes()->where('user_id', $user->id)->exists();

        // Samarkan identitas untuk post/akun anonim (sesuai PHP Native).
        if ($postModel->is_anonymous || ($postModel->user && $postModel->user->is_anonymous)) {
            $postModel->displayName = $postModel->user_id === $user->id ? 'Anonim (Anda)' : 'Anonim';
            $postModel->displayPic = 'https://ui-avatars.com/api/?name=Anonim&background=4b5563&color=ffffff';
        } else {
            $postModel->displayName = $postModel->user?->name ?: ($postModel->user?->username ?: 'User');
            $postModel->displayPic = $postModel->user?->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($postModel->displayName) . '&background=ff6b00&color=ffffff';
        }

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

        $this->authorizeOwner($request, $postModel);

        $categories = Category::orderBy('name')->get();
        $images = $this->getImageList();

        if (view()->exists('posts.edit')) {
            return view('posts.edit', ['post' => $postModel, 'categories' => $categories, 'images' => $images]);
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

        $this->authorizeOwner($request, $postModel);

        $validated = $request->validate([
            'content'      => ['required', 'string', 'max:10000'],
            'category_id'  => ['nullable', 'exists:categories,id'],
            'image'        => ['nullable', 'string', 'max:255'],
            'is_anonymous' => ['boolean'],
        ]);

        $postModel->update([
            'category_id'  => $validated['category_id'] ?? null,
            'content'      => $validated['content'],
            'image'        => $validated['image'] ?? null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);

        return redirect()
            ->route('posts.show', $postModel->id)
            ->with('success', 'Postingan berhasil diperbarui.');
    }

    public function destroy(Request $request, $post)
    {
        $postModel = Post::findOrFail($post);

        $this->authorizeOwner($request, $postModel);

        $postModel->delete();

        // Dari halaman detail post, kembali ke home (post sudah tidak ada). Dari halaman lain, tetap di halaman itu.
        $fromDetail = url()->previous() === route('posts.show', $postModel->id);

        return ($fromDetail ? redirect()->route('home') : redirect()->back())
            ->with('success', 'Postingan berhasil dihapus.');
    }

    /**
     * Hanya user yang membuat postingan sendiri yang boleh mengubah/menghapusnya.
     */
    private function authorizeOwner(Request $request, Post $post): void
    {
        $user = $request->user();

        if (! $user || ! $user->isPostinger() || (int) $post->user_id !== (int) $user->id) {
            abort(403, 'Tidak diizinkan mengubah postingan ini.');
        }
    }

    public function listImages()
    {
        return response()->json($this->getImageList());
    }

    private function getImageList(): array
    {
        $dir = public_path('assets/IMG');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $files = File::files($dir);
        $images = [];
        foreach ($files as $f) {
            $ext = strtolower($f->getExtension());
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $images[] = asset('assets/IMG/' . $f->getFilename());
            }
        }

        return $images;
    }
}
