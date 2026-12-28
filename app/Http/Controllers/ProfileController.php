<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display a user's public profile.
     */
    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();
        $isOwnProfile = $viewer->is($user);

        $user->loadCount(['posts', 'followers', 'following']);

        // PHP Native: anonymous posts and anonymous accounts are hidden from other users.
        $postsQuery = $user->posts()
            ->with(['user', 'category'])
            ->withCount(['comments', 'likes'])
            ->latest();

        if (! $isOwnProfile) {
            $postsQuery->where('is_anonymous', false)
                ->whereHas('user', fn ($q) => $q->where('is_anonymous', false));
        }

        $posts = $postsQuery->get();

        // Status like post untuk user yang sedang login (ikon like di kartu post).
        $likedIds = $viewer->likes()->whereIn('post_id', $posts->pluck('id'))->pluck('post_id')->all();
        $posts->each(fn ($post) => $post->is_liked = in_array($post->id, $likedIds));

        return view('profile.show', [
            'user' => $user,
            'posts' => $posts,
            'isOwnProfile' => $isOwnProfile,
            'isFollowing' => $user->isFollowedBy($viewer),
        ]);
    }

    /**
     * Followers list of the logged-in user (PHP Native pages/followers.php).
     */
    public function followers(Request $request): View
    {
        $users = $request->user()->followers()
            ->withCount(['posts', 'followers', 'following'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('follows.index', ['users' => $users, 'type' => 'followers']);
    }

    /**
     * Following list of the logged-in user (PHP Native pages/following.php).
     */
    public function following(Request $request): View
    {
        $users = $request->user()->following()
            ->withCount(['posts', 'followers', 'following'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('follows.index', ['users' => $users, 'type' => 'following']);
    }

    /**
     * Follow a user.
     */
    public function follow(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403, 'You cannot follow yourself.');

        $attached = $request->user()->following()->syncWithoutDetaching([$user->id]);

        // Notifikasi follow (sesuai PHP Native).
        if (! empty($attached['attached'])) {
            \App\Models\Notification::create([
                'user_id' => $user->id,
                'actor_id' => $request->user()->id,
                'type' => 'follow',
            ]);
        }

        return Redirect::back()->with('status', 'followed');
    }

    /**
     * Unfollow a user.
     */
    public function unfollow(Request $request, User $user): RedirectResponse
    {
        $request->user()->following()->detach($user->id);

        return Redirect::back()->with('status', 'unfollowed');
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        // Profile fields ada langsung di tabel users (sesuai PHP Native).
        $user->fill(Arr::only($validated, [
            'name', 'username', 'bio', 'location', 'profile_pic', 'header_pic',
            'profile_pos', 'header_pos',
        ]));
        $user->is_anonymous = $request->boolean('is_anonymous');

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
