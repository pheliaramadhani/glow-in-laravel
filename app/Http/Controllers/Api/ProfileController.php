<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Display a listing of profiles (users).
     */
    public function index(Request $request): JsonResponse
    {
        $profiles = User::query()
            ->select(['id', 'username', 'name', 'bio', 'location', 'profile_pic', 'header_pic', 'role', 'is_anonymous', 'created_at'])
            ->orderBy('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $profiles,
        ]);
    }

    /**
     * Display the specified user's public profile.
     */
    public function show(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();

        $target->loadCount(['posts', 'followers', 'following'])->load('posts');

        return response()->json($target);
    }

    /**
     * Store a newly created profile (user) in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
            'name' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:100'],
            'role' => ['sometimes', 'string', 'in:postinger,spesialis,admin'],
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'name' => $validated['name'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'location' => $validated['location'] ?? null,
            'role' => $validated['role'] ?? 'postinger',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil dibuat.',
            'data' => $user,
        ], 201);
    }

    /**
     * Delete the authenticated user's account (alias for destroyAccount).
     */
    public function destroy(Request $request): JsonResponse
    {
        return $this->destroyAccount($request);
    }

    /**
     * Display another user's public profile.
     */
    public function showUser(User $user): JsonResponse
    {
        $user->loadCount(['posts', 'followers', 'following'])->load('posts');

        return response()->json($user);
    }

    /**
     * Update the authenticated user's profile.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'bio' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:100'],
            'profile_pic' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'header_pic' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'profile_pos' => ['sometimes', 'nullable', 'string', 'max:50'],
            'header_pos' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_anonymous' => ['sometimes', 'boolean'],
        ]);

        // Simpan URL avatar lama untuk dihapus bila diganti dengan avatar lain.
        $oldProfilePic = $user->profile_pic;

        // Profile fields ada langsung di tabel users (sesuai PHP Native).
        $user->fill(Arr::only($validated, [
            'name', 'username', 'bio', 'location', 'profile_pic', 'header_pic',
            'profile_pos', 'header_pos', 'is_anonymous',
        ]));

        $user->save();

        if (array_key_exists('profile_pic', $validated) && $oldProfilePic !== $user->profile_pic) {
            $this->deleteLocalAvatarFile($oldProfilePic);
        }

        return response()->json(
            $user->fresh()->loadCount(['posts', 'followers', 'following'])
        );
    }

    /**
     * Delete only the authenticated user's profile picture (avatar).
     */
    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if (empty($user->profile_pic)) {
            return response()->json([
                'message' => 'Avatar not found',
            ], 404);
        }

        $oldProfilePic = $user->profile_pic;

        $user->profile_pic = null;
        $user->save();

        $this->deleteLocalAvatarFile($oldProfilePic);

        return response()->json([
            'message' => 'Avatar deleted successfully',
            'data' => $user->fresh()->loadCount(['posts', 'followers', 'following']),
        ]);
    }

    /**
     * Upload avatar baru untuk user yang login (file multipart).
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'max:2048'],
        ]);

        $file = $request->file('avatar');
        $dir = public_path('avatars');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        $oldProfilePic = $user->profile_pic;

        $user->profile_pic = '/avatars/' . $filename;
        $user->save();

        $this->deleteLocalAvatarFile($oldProfilePic);

        return response()->json([
            'message' => 'Avatar uploaded successfully',
            'data' => $user->fresh()->loadCount(['posts', 'followers', 'following']),
        ]);
    }

    /**
     * Hapus akun user yang login. Butuh password saat ini untuk konfirmasi.
     */
    public function destroyAccount(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Account deleted successfully.',
        ]);
    }

    /**
     * Hapus file avatar lokal dengan aman. URL eksternal dibiarkan.
     */
    private function deleteLocalAvatarFile(?string $path): void
    {
        if (empty($path) || filter_var($path, FILTER_VALIDATE_URL)) {
            return;
        }

        $relative = ltrim(str_replace('\\', '/', $path), '/');
        $publicPath = realpath(public_path());

        if ($publicPath === false) {
            return;
        }

        $fullPath = realpath(public_path($relative));

        // Hanya hapus file yang benar-benar berada di dalam folder public.
        if ($fullPath === false || ! is_file($fullPath)) {
            return;
        }

        $publicPath = rtrim($publicPath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        if (! str_starts_with($fullPath, $publicPath)) {
            return;
        }

        @unlink($fullPath);
    }
}
