<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class PostController extends Controller
{
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $images = $this->getImageList();
        return view('posts.create', compact('categories', 'images'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_anonymous' => ['boolean'],
        ]);
        $request->user()->posts()->create([
            'category_id' => $validated['category_id'] ?? null,
            'content' => $validated['content'],
            'image' => $validated['image'] ?? null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);
        return redirect()->route('home')->with('status', 'Post created');
    }

    public function show(Post $post)
    {
        $post->load(['user', 'category', 'comments.user'])->loadCount(['comments', 'likes']);
        $user = request()->user();
        $post->is_liked = $post->likes()->where('user_id', $user->id)->exists();

        // Samarkan identitas untuk post/akun anonim (sesuai PHP Native).
        if ($post->is_anonymous || ($post->user && $post->user->is_anonymous)) {
            $post->displayName = $post->user_id === $user->id ? 'Anonim (Anda)' : 'Anonim';
            $post->displayPic = 'https://ui-avatars.com/api/?name=Anonim&background=4b5563&color=ffffff';
        } else {
            $post->displayName = $post->user?->name ?: ($post->user?->username ?: 'User');
            $post->displayPic = $post->user?->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($post->displayName) . '&background=ff6b00&color=ffffff';
        }

        return view('comments.detail', compact('post'));
    }

    public function edit(Post $post)
    {
        abort_unless(auth()->id() === $post->user_id || auth()->user()->isAdmin(), 403);
        $categories = Category::orderBy('name')->get();
        $images = $this->getImageList();
        return view('posts.edit', compact('post', 'categories', 'images'));
    }

    public function update(Request $request, Post $post)
    {
        abort_unless(auth()->id() === $post->user_id || auth()->user()->isAdmin(), 403);
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'string', 'max:255'],
            'is_anonymous' => ['boolean'],
        ]);
        $post->update([
            'category_id' => $validated['category_id'] ?? null,
            'content' => $validated['content'],
            'image' => $validated['image'] ?? null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);
        return redirect()->route('posts.show', $post)->with('status', 'Post updated');
    }

    public function destroy(Post $post)
    {
        abort_unless(auth()->id() === $post->user_id || auth()->user()->isAdmin(), 403);
        $post->delete();
        return redirect()->route('home')->with('status', 'Post deleted');
    }

    public function listImages()
    {
        return response()->json($this->getImageList());
    }

    private function getImageList(): array
    {
        $dir = public_path('assets/IMG');
        if (!File::isDirectory($dir)) return [];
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
