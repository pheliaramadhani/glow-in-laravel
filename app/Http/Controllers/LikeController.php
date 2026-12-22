<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Notification;
use App\Models\Post;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    // POST /posts/{post}/like (Web feed toggle / set / remove)
    public function toggle(Request $request, Post $post)
    {
        $user = $request->user();
        $reactionType = $request->input('type', 'like');
        $action = $request->input('action');
        $mode = $request->input('mode');

        $existing = Like::where('user_id', $user->id)
            ->where('post_id', $post->id)
            ->first();

        if ($action === 'remove') {
            if ($existing) {
                $existing->delete();
            }

            return response()->json([
                'success'       => true,
                'liked'         => false,
                'reaction_type' => null,
                'count'         => Like::where('post_id', $post->id)->count(),
            ]);
        }

        if ($existing && $mode === 'set') {
            $existing->update(['reaction_type' => $reactionType]);
            $liked = true;

            if ($post->user_id !== $user->id) {
                Notification::create([
                    'user_id'      => $post->user_id,
                    'actor_id'     => $user->id,
                    'type'         => 'like',
                    'reference_id' => $post->id,
                    'is_read'      => false,
                ]);
            }
        } elseif ($existing) {
            $existing->delete();
            $liked = false;
            $reactionType = null;
        } else {
            Like::create([
                'user_id'       => $user->id,
                'post_id'       => $post->id,
                'reaction_type' => $reactionType,
            ]);
            $liked = true;

            if ($post->user_id !== $user->id) {
                Notification::create([
                    'user_id'      => $post->user_id,
                    'actor_id'     => $user->id,
                    'type'         => 'like',
                    'reference_id' => $post->id,
                    'is_read'      => false,
                ]);
            }
        }

        return response()->json([
            'success'       => true,
            'liked'         => $liked,
            'reaction_type' => $liked ? $reactionType : null,
            'count'         => Like::where('post_id', $post->id)->count(),
        ]);
    }

    // POST /api/posts/{post}/like
    public function store(Request $request, Post $post)
    {
        $user = $request->user();
        $validated = $request->validate([
            'type' => 'nullable|string|max:30',
        ]);
        $reactionType = $validated['type'] ?? 'like';

        $existing = Like::where('user_id', $user->id)
            ->where('post_id', $post->id)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Reaksi sudah ada. Gunakan PUT untuk mengubah jenis reaksi.',
                'data'    => $existing,
            ], 409);
        }

        $like = Like::create([
            'user_id'       => $user->id,
            'post_id'       => $post->id,
            'reaction_type' => $reactionType,
        ]);

        if ($post->user_id !== $user->id) {
            Notification::create([
                'user_id'      => $post->user_id,
                'actor_id'     => $user->id,
                'type'         => 'like',
                'reference_id' => $post->id,
                'is_read'      => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reaksi berhasil ditambahkan.',
            'data'    => $like,
            'liked'   => true,
            'count'   => Like::where('post_id', $post->id)->count(),
        ], 201);
    }

    // PUT /api/posts/{post}/like
    public function update(Request $request, Post $post)
    {
        $validated = $request->validate([
            'type' => 'required|string|max:30',
        ]);

        $like = Like::where('user_id', $request->user()->id)
            ->where('post_id', $post->id)
            ->first();

        if (! $like) {
            return response()->json([
                'success' => false,
                'message' => 'Reaksi belum ada pada postingan ini.',
            ], 404);
        }

        $like->update([
            'reaction_type' => $validated['type'],
        ]);

        if ($post->user_id !== $request->user()->id) {
            Notification::create([
                'user_id'      => $post->user_id,
                'actor_id'     => $request->user()->id,
                'type'         => 'like',
                'reference_id' => $post->id,
                'is_read'      => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jenis reaksi berhasil diperbarui.',
            'data'    => $like->fresh(),
        ]);
    }

    // DELETE /api/posts/{post}/like
    public function destroy(Request $request, Post $post)
    {
        $like = Like::where('user_id', $request->user()->id)
            ->where('post_id', $post->id)
            ->first();

        if (! $like) {
            return response()->json([
                'success' => false,
                'message' => 'Reaksi tidak ditemukan.',
            ], 404);
        }

        $like->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reaksi berhasil dihapus.',
            'liked'   => false,
            'count'   => Like::where('post_id', $post->id)->count(),
        ]);
    }
}