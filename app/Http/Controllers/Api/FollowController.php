<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class FollowController extends Controller
{
    /**
     * Daftar relasi follow milik user yang login, atau milik user lain
     * bila query ?user_id= dikirim.
     *
     * GET /api/follows?user_id=1&type=followers|following|all
     *
     * Response wrapper selalu {success, message, data} dan setiap item user
     * selalu {id, name, username, role, avatar, bio, follow_id, followed_at}
     * — sama persis untuk followers maupun following.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'type' => ['sometimes', 'string', Rule::in(['followers', 'following', 'all'])],
        ]);

        $owner = isset($validated['user_id'])
            ? User::query()->findOrFail($validated['user_id'])
            : $request->user();

        $type = $validated['type'] ?? 'all';

        $data = [];

        if ($type === 'followers' || $type === 'all') {
            $data['followers'] = $this->followersList($owner);
        }

        if ($type === 'following' || $type === 'all') {
            $data['following'] = $this->followingList($owner);
        }

        $data['counts'] = [
            'followers' => $owner->followers()->count(),
            'following' => $owner->following()->count(),
        ];

        return $this->success('Follow relations retrieved successfully', $data);
    }

    /**
     * Daftar followers dari user login atau ?user_id=.
     *
     * GET /api/followers
     */
    public function followers(Request $request): JsonResponse
    {
        $owner = $request->user();

        return $this->success('Followers retrieved successfully', [
            'followers' => $this->followersList($owner),
            'counts' => ['followers' => $owner->followers()->count()],
        ]);
    }

    /**
     * Daftar following dari user login atau ?user_id=.
     *
     * GET /api/following
     */
    public function following(Request $request): JsonResponse
    {
        $owner = $request->user();

        return $this->success('Following retrieved successfully', [
            'following' => $this->followingList($owner),
            'counts' => ['following' => $owner->following()->count()],
        ]);
    }

    /**
     * Follow user lain berdasarkan id user target.
     *
     * POST /api/users/{id}/follow
     */
    public function follow(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $followerId = (int) $request->user()->id;

        if ((int) $target->id === $followerId) {
            return $this->error('You cannot follow yourself', 422);
        }

        $exists = Follow::query()
            ->where('follower_id', $followerId)
            ->where('following_id', $target->id)
            ->exists();

        if ($exists) {
            return $this->error('Already following this user', 409);
        }

        $follow = Follow::query()->create([
            'follower_id' => $followerId,
            'following_id' => (int) $target->id,
        ]);

        Notification::create([
            'user_id' => $target->id,
            'actor_id' => $followerId,
            'type' => 'follow',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Followed successfully',
            'data' => $this->followPayload($follow->load(['follower', 'following'])),
        ], 201);
    }

    /**
     * Unfollow user lain berdasarkan id user target.
     *
     * DELETE /api/users/{id}/follow
     */
    public function unfollow(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $deleted = Follow::query()
            ->where('follower_id', (int) $request->user()->id)
            ->where('following_id', $target->id)
            ->delete();

        if ($deleted === 0) {
            return $this->error('Follow relation not found', 404);
        }

        return $this->success('Unfollowed successfully');
    }

    /**
     * Cek status follow antara user login dan target.
     *
     * GET /api/users/{id}/follow/status
     */
    public function followStatus(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $me = (int) $request->user()->id;
        $targetId = (int) $target->id;

        $iFollow = Follow::query()
            ->where('follower_id', $me)
            ->where('following_id', $targetId)
            ->exists();

        $followsMe = Follow::query()
            ->where('follower_id', $targetId)
            ->where('following_id', $me)
            ->exists();

        return $this->success('Follow status retrieved successfully', [
            'user_id' => $targetId,
            'is_following' => $iFollow,
            'is_followed_by' => $followsMe,
            'is_mutual' => $iFollow && $followsMe,
        ]);
    }

    /**
     * Hapus follower dari sisi user yang login (target berhenti mengikuti Anda).
     *
     * DELETE /api/users/{id}/follower
     */
    public function removeFollower(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $me = (int) $request->user()->id;
        $targetId = (int) $target->id;

        $deleted = Follow::query()
            ->where('follower_id', $targetId)
            ->where('following_id', $me)
            ->delete();

        if ($deleted === 0) {
            return $this->error('Follower relation not found', 404);
        }

        return $this->success('Follower removed successfully');
    }

    /**
     * Detail satu relasi follow berdasarkan id baris follows.
     *
     * GET /api/follows/{id}
     */
    public function show(string $id): JsonResponse
    {
        $follow = Follow::query()
            ->with(['follower', 'following'])
            ->find($id);

        if (! $follow) {
            return $this->notFound();
        }

        return $this->success('Follow relation retrieved successfully', $this->followPayload($follow));
    }

    /**
     * Follow user lain. follower_id selalu user yang login.
     *
     * POST /api/follows
     * Body: { "following_id": 2 }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->storeRules((int) $request->user()->id));

        $follow = Follow::query()->create([
            'follower_id' => (int) $request->user()->id,
            'following_id' => (int) $validated['following_id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Followed successfully',
            'data' => $this->followPayload($follow->load(['follower', 'following'])),
        ], 201);
    }

    /**
     * Update following_id relasi follow milik sendiri.
     *
     * PUT|PATCH /api/follows/{id}
     * Hanya following_id yang ada di tabel follows (migration asli),
     * semua sometimes: kirim sebagian saja boleh (PATCH).
     * Hanya follower (pemilik relasi) yang boleh mengubah.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $follow = Follow::query()->find($id);

        if (! $follow) {
            return $this->notFound();
        }

        if ((int) $follow->follower_id !== (int) $request->user()->id) {
            return $this->error('Unauthorized', 403);
        }

        $validated = $request->validate($this->updateRules($follow));

        $follow->fill(Arr::only($validated, ['following_id']));
        $follow->save();

        return $this->success(
            'Follow relation updated successfully',
            $this->followPayload($follow->load(['follower', 'following']))
        );
    }

    /**
     * Unfollow: hapus relasi follow milik sendiri.
     *
     * DELETE /api/follows/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $follow = Follow::query()->find($id);

        if (! $follow) {
            return $this->notFound();
        }

        if ((int) $follow->follower_id !== (int) $request->user()->id) {
            return $this->error('Unauthorized', 403);
        }

        $follow->delete();

        return $this->success('Unfollowed successfully');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function storeRules(int $followerId): array
    {
        return [
            'following_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([$followerId]),
                Rule::unique('follows', 'following_id')
                    ->where('follower_id', $followerId),
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function updateRules(Follow $follow): array
    {
        $followerId = (int) $follow->follower_id;

        return [
            'following_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([$followerId]),
                Rule::unique('follows', 'following_id')
                    ->where('follower_id', $followerId)
                    ->ignore($follow->id),
            ],
        ];
    }

    private function resolveOwner(Request $request): User|JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
        ]);

        return isset($validated['user_id'])
            ? User::query()->findOrFail($validated['user_id'])
            : $request->user();
    }

    /**
     * Satu format item untuk followers: user = follower, pivot = follows.
     *
     * @return list<array<string, mixed>>
     */
    private function followersList(User $owner): array
    {
        $follows = Follow::query()
            ->with(['follower'])
            ->where('following_id', $owner->id)
            ->latest('created_at')
            ->get();

        return $follows->map(fn (Follow $follow) => $this->userItem(
            $follow->follower,
            $follow->id,
            $follow->created_at?->toIso8601String(),
            [
                'follower_id' => $follow->follower_id,
                'following_id' => $follow->following_id,
            ]
        ))->all();
    }

    /**
     * Satu format item untuk following: user = yang diikuti, pivot = follows.
     *
     * @return list<array<string, mixed>>
     */
    private function followingList(User $owner): array
    {
        $follows = Follow::query()
            ->with(['following'])
            ->where('follower_id', $owner->id)
            ->latest('created_at')
            ->get();

        return $follows->map(fn (Follow $follow) => $this->userItem(
            $follow->following,
            $follow->id,
            $follow->created_at?->toIso8601String(),
            [
                'follower_id' => $follow->follower_id,
                'following_id' => $follow->following_id,
            ]
        ))->all();
    }

    /**
     * Payload detail satu baris follows.
     *
     * @return array<string, mixed>
     */
    private function followPayload(Follow $follow): array
    {
        $follow->loadMissing(['follower', 'following']);

        return [
            'follow_id' => $follow->id,
            'follower_id' => $follow->follower_id,
            'following_id' => $follow->following_id,
            'followed_at' => $follow->created_at?->toIso8601String(),
            'created_at' => $follow->created_at?->toIso8601String(),
            'updated_at' => $follow->updated_at?->toIso8601String(),
            'follower' => $this->userItem($follow->follower, $follow->id, $follow->created_at?->toIso8601String()),
            'following' => $this->userItem($follow->following, $follow->id, $follow->created_at?->toIso8601String()),
        ];
    }

    /**
     * Format SATU item user yang dipakai di semua list followers/following
     * dan di detail follow — field selalu sama urutan dan namanya.
     * avatar = profiles.profile_pic (kolom avatar tidak ada di users),
     * role = null (kolom role tidak ada di migration users saat ini).
     *
     * @return array<string, mixed>
     */
    private function userItem(User $user, int|string|null $followId, ?string $followedAt, array $extra = []): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
            'avatar' => $user->profile_pic,
            'bio' => $user->bio,
            'follow_id' => $followId,
            'followed_at' => $followedAt,
        ] + $extra;
    }

    /**
     * @param  mixed  $data
     */
    private function success(string $message, mixed $data = null): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        return response()->json($payload);
    }

    private function error(string $message, int $status, array $errors = []): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    private function notFound(): JsonResponse
    {
        return $this->error('Follow relation not found', 404);
    }
}
