<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $feed = $request->get('feed', 'foryou');
        $user = $request->user();
        $allowFeedView = $request->get('feed_view') === '1';

        // Spesialis dan Admin diarahkan ke dashboard masing-masing, kecuali saat membuka Feed & Reactions.
        if (! $allowFeedView) {
            if ($user->isSpesialis()) {
                return redirect()->route('spesialis.dashboard');
            }
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
        }

        $query = Post::with(['user', 'category'])
            ->whereHas('user', fn ($q) => $q->where('username', 'not like', 'dummy_%'))
            ->withCount(['comments', 'likes'])
            ->latest();

        if ($feed === 'following') {
            $followingIds = $user->following()->pluck('users.id')->toArray();
            $followingIds[] = $user->id;
            $query->whereIn('user_id', $followingIds);
        }

        $posts = $query->get();
        $posts = $posts->map(fn ($p) => $this->anonymizePost($p, $user));

        // Status follow per penulis post (untuk tombol Follow di feed, seperti PHP Native).
        $followingIds = $user->following()->pluck('users.id')->all();
        $posts->each(function ($post) use ($followingIds, $user) {
            $post->is_following = $post->user_id !== $user->id
                && in_array($post->user_id, $followingIds, true);
        });

        return view('home', compact('posts', 'feed'));
    }

    /**
     * Explore page: photo posts grid (same as PHP Native pages/explore.php).
     */
    public function explore(Request $request)
    {
        $user = $request->user();

        $this->seedDummyPosts();

        $posts = Post::with(['user', 'category'])
            ->withCount(['comments', 'likes'])
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->latest('id')
            ->get()
            ->map(fn ($post) => $this->anonymizePost($post, $user));

        $followingIds = $user->following()->pluck('users.id')->all();
        $posts->each(function ($post) use ($followingIds, $user) {
            $post->is_following = $post->user_id !== $user->id
                && in_array($post->user_id, $followingIds, true);
        });

        return view('explore', compact('posts'));
    }

    /**
     * Dummy posts so Explore always has clickable posts with images.
     * Dummy authors use the "dummy_" username prefix and are hidden from Home.
     */
    private function seedDummyPosts(): void
    {
        $items = [
            ['Citra Lestari', "Sore yang tenang di danau\nMenikmati angin sepoi-sepoi sebelum pulang.", 'photo-1501785888041-af3ef285b470'],
            ['Bima Pratama', "Pendakian pagi sebelum matahari terbit\nJalur lumayan berat tapi view-nya terbayar.", 'photo-1506905925346-21bda4d32df4'],
            ['Salsabila Putri', "Hutan berkabut yang bikin rileks\nCocok buat sejenak jauh dari kota.", 'photo-1470071459604-3b5ec3a7fe05'],
            ['Dimas Saputra', "Jalan setapak di tengah pepohonan\nSuasananya tenang banget.", 'photo-1441974231531-c6227db76b6e'],
            ['Nadia Rahma', "Liburan pantai akhir pekan\nPasir putih dan airnya jernih.", 'photo-1507525428034-b723cf961d3e'],
            ['Raka Aditya', "Puncak bersalju saat musim dingin\nDingin tapi pemandangannya luar biasa.", 'photo-1519681393784-d120267933ba'],
            ['Ayu Wulandari', "Lanskap hijau yang menenangkan\nBikin pikiran lebih fresh.", 'photo-1493246507139-91e8fad9978e'],
            ['Fajar Nugroho', "Padang rumput di hari cerah\nTempat favorit buat duduk santai.", 'photo-1472214103451-9374bd1c798e'],
            ['Intan Permata', "Perjalanan jauh lewat jalan sepi\nMenikmati setiap kilometer.", 'photo-1500534314209-a25ddb2bd429'],
            ['Yoga Maulana', "Ombak laut dan langit biru\nSuara ombak selalu bikin tenang.", 'photo-1518837695005-2083093ee35b'],
            ['Tari Anjani', "Gunung dan awan di ketinggian\nPendakian yang tidak akan terlupakan.", 'photo-1526772662000-3f88f10405ff'],
            ['Bayu Setiawan', "Senja hangat di ujung hari\nWarna langitnya cantik banget.", 'photo-1500530855697-b586d89ba3ee'],
        ];

        foreach ($items as [$name, $caption, $photo]) {
            $author = User::firstOrCreate(
                ['username' => 'dummy_' . Str::slug($name, '_')],
                [
                    'name' => $name,
                    'password' => Hash::make(Str::random(40)),
                    'role' => 'postinger',
                    'profile_pic' => 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=ff6b00&color=ffffff',
                ]
            );

            Post::firstOrCreate(
                ['user_id' => $author->id, 'content' => $caption],
                ['image' => 'https://images.unsplash.com/' . $photo . '?auto=format&fit=crop&w=900&q=80']
            );
        }
    }

    /**
     * User search for the right sidebar (PHP Native userController search).
     */
    public function searchUsers(Request $request)
    {
        $current = $request->user();
        $search = trim((string) $request->get('search', ''));

        $query = User::query()->select('id', 'username', 'name', 'profile_pic', 'is_anonymous')
            ->where('username', 'not like', 'dummy_%');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('username')->limit(15)->get();

        $users->each(function ($u) use ($current) {
            if ($u->is_anonymous && $u->id !== $current->id) {
                $u->username = 'anonim';
                $u->name = 'Akun Anonim';
                $u->profile_pic = 'https://ui-avatars.com/api/?name=Anonim&background=4b5563&color=ffffff';
            }
        });

        return response()->json($users);
    }

    private function anonymizePost($post, $user)
    {
        if ($post->is_anonymous || ($post->user && $post->user->is_anonymous)) {
            $post->displayName = ($post->user_id === $user->id) ? 'Anonim (Anda)' : 'Anonim';
            $post->displayPic = 'https://ui-avatars.com/api/?name=Anonim&background=4b5563&color=ffffff';
        } else {
            $post->displayName = $post->user?->name ?: $post->user?->username ?: 'User';
            $post->displayPic = $post->user?->profile_pic ?: 'https://ui-avatars.com/api/?name=User&background=ff6b00&color=ffffff';
        }
        $post->is_liked = $post->likes()->where('user_id', $user->id)->exists();
        return $post;
    }
}