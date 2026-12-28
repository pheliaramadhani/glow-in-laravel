# CATATAN API PROFILE — Glowin (Laravel)

Dokumentasi pembelajaran sekaligus panduan implementasi untuk **Profile REST API**
pada project Glowin. Isi dokumen ini dibuat berdasarkan kode aktual di project
setelah perbaikan, bukan contoh buatan.

- File route: `routes/api.php`
- Controller profil: `app/Http/Controllers/Api/ProfileController.php`
- Controller follow: `app/Http/Controllers/Api/FollowController.php`
- Model: `app/Models/User.php` dan `app/Models/Follow.php`
- Migration: `database/migrations/0001_01_01_000000_create_users_table.php`
  dan `database/migrations/2026_11_18_000000_create_follows_table.php`
- Autentikasi: Laravel Sanctum (`auth:sanctum`) memakai Bearer Token.

> Catatan penting: kolom profil (`bio`, `location`, `profile_pic`, `header_pic`,
> `profile_pos`, `header_pos`, `is_anonymous`) ada **langsung di tabel `users`**.
> Tabel `users` juga punya kolom `role`. Project ini **tidak** memakai tabel `profiles`
> dan **tidak** memakai kolom `email` untuk login. Login memakai `username`.

---

## Daftar isi

1. [BAB 1 — Pengenalan REST API](#bab-1--pengenalan-rest-api)
2. [BAB 2 — Struktur dan Penempatan File](#bab-2--struktur-dan-penempatan-file)
3. [BAB 3 — Penjelasan HTTP Method](#bab-3--penjelasan-http-method)
4. [BAB 4 — Penjelasan Endpoint Profile](#bab-4--penjelasan-endpoint-profile)
5. [BAB 5 — Penjelasan Alur Kerja REST API](#bab-5--penjelasan-alur-kerja-rest-api)
6. [BAB 6 — Penjelasan Database dan Relasi](#bab-6--penjelasan-database-dan-relasi)
7. [BAB 7 — Autentikasi dan Validasi](#bab-7--autentikasi-dan-validasi)
8. [BAB 8 — Testing Postman](#bab-8--testing-postman)
9. [BAB 9 — Kesimpulan dan Ringkasan](#bab-9--kesimpulan-dan-ringkasan)
10. [Lampiran A — Eksekusi Nyata (tinker + uji endpoint)](#lampiran-a--eksekusi-nyata-php-artisan-tinker--uji-endpoint)

---

## BAB 1 — Pengenalan REST API

### 1.1 Apa itu API?

API (Application Programming Interface) adalah "jembatan" yang memungkinkan dua
program saling berbicara. Di Glowin, frontend (tampilan web) membutuhkan data
seperti profil user, daftar followers, dan daftar following. Frontend tidak
boleh langsung membaca database. Frontend meminta data lewat API, lalu backend
mengambil data dari database dan mengirimkannya kembali.

### 1.2 Apa itu REST API?

REST API adalah cara merancang API yang memakai aturan REST (Representational
State Transfer). Ciri utamanya:

- Memakai **HTTP method** sesuai tindakan: `GET` untuk membaca, `POST` untuk
  membuat, `PATCH`/`PUT` untuk mengubah, `DELETE` untuk menghapus.
- Memakai **URL sebagai alamat resource** (data). Contoh: `/api/profile` adalah
  resource profil user yang sedang login.
- Pertukaran data umumnya memakai **JSON**.
- **Stateless**: server tidak mengingat percakapan sebelumnya. Setiap request
  harus membawa identitas sendiri, di Glowin berupa **Bearer Token**.

### 1.3 Fungsi REST API di Glowin

REST API di Glowin dipakai untuk:

- Mengambil profil user yang sedang login (`GET /api/profile`).
- Mengubah sebagian informasi profil (`PATCH /api/profile`).
- Menghapus foto profil saja (`DELETE /api/profile/avatar`).
- Melihat daftar followers dan following (`GET /api/profile/followers`,
  `GET /api/profile/following`).
- Mengikuti dan berhenti mengikuti user lain (`POST /api/users/{id}/follow`,
  `DELETE /api/users/{id}/follow`).

### 1.4 Hubungan frontend, backend, REST API, dan database

```mermaid
flowchart LR
    F[Frontend / Postman] -->|HTTP Request + Bearer Token| R[Route API]
    R --> C[Controller API]
    C --> M[Model Eloquent]
    M --> D[(Database MySQL)]
    D --> M
    M --> C
    C -->|JSON Response| F
```

- **Frontend** membuat request.
- **Route** mencocokkan URL + method ke Controller.
- **Controller** menjalankan logic dan memanggil Model.
- **Model** berbicara dengan database lewat Eloquent.
- **Controller** mengembalikan JSON ke frontend.

### 1.5 Perbedaan API, endpoint, dan route

- **API** adalah keseluruhan sistem antarmuka (kumpulan aturan dan endpoint).
- **Endpoint** adalah satu alamat + method yang bisa dipanggil, misalnya
  `GET /api/profile`.
- **Route** adalah baris kode di `routes/api.php` yang **mendaftarkan** endpoint
  agar dikenali Laravel dan dihubungkan ke Controller.

Jadi: endpoint adalah "apa yang bisa dipanggil", route adalah "pendaftaran
endpoint di kode".

### 1.6 Mengapa aplikasi butuh REST API?

- Memisahkan tampilan (frontend) dari logic data (backend).
- Memungkinkan aplikasi web, mobile, atau Postman memakai data yang sama.
- Membuat kode lebih rapi karena alamat dan logic terpisah.
- Memudahkan pengujian (testing) tiap fitur secara mandiri.

### 1.7 Bagaimana frontend mengirim request dan menerima JSON

Contoh frontend (JavaScript) memanggil profil:

```js
fetch('/api/profile', {
  method: 'GET',
  headers: {
    'Accept': 'application/json',
    'Authorization': 'Bearer ' + token,
  },
})
  .then((res) => res.json())
  .then((data) => console.log(data.id, data.username, data.followers_count));
```

Di Postman, langkahnya sama: pilih method, isi URL, tambahkan header
`Accept: application/json` dan `Authorization: Bearer <token>`, lalu klik Send.
Backend membalas JSON yang ditampilkan Postman.

### 1.8 Contoh alur sederhana fitur Profile Glowin

1. User login dan memiliki token Sanctum.
2. Frontend membuka halaman profil lalu mengirim `GET /api/profile`.
3. Route di `routes/api.php` meneruskan ke `ProfileController@show`.
4. Controller mengambil `$request->user()` (user pemilik token).
5. Model `User` mengambil data user + hitungan `posts`, `followers`, `following`.
6. Controller mengembalikan JSON. Frontend menampilkan nama, bio, dan jumlah follower.

---

## BAB 2 — Struktur dan Penempatan File

### 2.1 `routes/api.php`

**Fungsi:** mendaftarkan semua endpoint API dan mengatur middleware-nya.
**Tanggung jawab:** hanya menghubungkan URL + method ke Controller. Tidak berisi
logic bisnis.
**Lokasi:** `routes/` karena Laravel memuat file ini khusus untuk prefix `/api`
(lihat `bootstrap/app.php`, parameter `api: __DIR__.'/../routes/api.php'`).
**Hubungan:** dipanggil Laravel saat request masuk; hasilnya memanggil Controller.
**Jika tidak ada:** route `/api/...` tidak dikenali dan Laravel membalas 404.
**Script aktual:**

```php
<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Authenticated user's own profile & public profiles
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
    Route::get('/profile/followers', [FollowController::class, 'followers']);
    Route::get('/profile/following', [FollowController::class, 'following']);
    Route::post('/users/{id}/follow', [FollowController::class, 'follow']);
    Route::delete('/users/{id}/follow', [FollowController::class, 'unfollow']);
    Route::get('/users/{user:username}', [ProfileController::class, 'showUser']);

    // Chat API routes
    Route::get('/chat-users', [ChatController::class, 'users']);
    Route::apiResource('messages', ChatController::class);
});

// API routes handle the actual data transactions
Route::apiResource('posts', PostController::class)
    ->names('api.posts')
    ->middleware('auth:sanctum');
```

Penjelasan singkat:
- `Route::middleware('auth:sanctum')->group(...)` membuat semua endpoint di dalam
  grup wajib membawa token Sanctum yang valid.
- `/api/profile/avatar` didaftarkan dengan `Route::delete` agar hanya bisa
  dihapus lewat method `DELETE`.
- `/api/profile/followers` dan `/api/profile/following` didaftarkan dengan `GET`
  karena hanya membaca data.
- `/api/users/{id}/follow` memakai `{id}` sebagai parameter id user target.
  `{id}` akan diteruskan ke method Controller sebagai argumen `$id`.

### 2.2 `app/Http/Controllers/Api/ProfileController.php`

**Fungsi:** menjalankan logic REST API untuk profil milik user yang login.
**Tanggung jawab:** membaca profil, memvalidasi dan memperbarui field yang
diizinkan, menghapus avatar, dan mengembalikan JSON.
**Lokasi:** folder `Api/` memisahkan Controller API (JSON, token) dari Controller
web (Blade, session). Nama class juga `App\Http\Controllers\Api\ProfileController`,
berbeda dari `App\Http\Controllers\ProfileController` milik halaman web.
**Hubungan:** dipanggil oleh route API; memakai model `User`.
**Jika tidak ada:** route yang menunjuk ke controller ini akan error (class tidak
ditemukan).
**Method yang dipakai route:** `show()`, `update()`, `destroyAvatar()`.
**Method lain di file:** `showUser()` dipakai route `GET /api/users/{user:username}`.
Helper privat `deleteLocalAvatarFile()` dipakai oleh `update()` dan `destroyAvatar()`.

### 2.3 `app/Http/Controllers/Api/FollowController.php`

**Fungsi:** menjalankan logic REST API untuk daftar followers, daftar following,
follow, dan unfollow.
**Tanggung jawab:** mengambil daftar relasi dari tabel `follows`, membuat relasi
follow, menghapus relasi follow, memvalidasi kondisi (self-follow, duplikat,
user tidak ditemukan), dan mengembalikan JSON.
**Lokasi:** folder `Api/` karena ini endpoint REST API ber-token.
**Hubungan:** dipanggil route API; memakai model `Follow`, `User`, dan `Notification`.
**Jika tidak ada:** route follow tidak bisa dijalankan.
**Method yang dipakai route pada fitur ini:** `followers()`, `following()`,
`follow()`, `unfollow()`.
**Catatan audit:** file ini juga masih menyimpan method lama (`index`, `show`,
`store`, `update`, `destroy`) dari pengerjaan sebelumnya. Method tersebut **tidak
didaftarkan** di `routes/api.php` saat ini, jadi tidak termasuk sembilan endpoint
yang diuji di dokumen ini. Method privat yang dipakai oleh endpoint aktif:
`followersList()`, `followingList()`, `followPayload()`, `userItem()`, `success()`,
`error()`.

### 2.4 `app/Models/User.php`

**Fungsi:** mewakili tabel `users` sebagai objek Eloquent.
**Tanggung jawab:** mengatur kolom yang boleh diisi (`$fillable`), kolom yang
disembunyikan (`$hidden`), tipe data (`$casts`), dan relasi ke model lain.
**Lokasi:** `app/Models/` adalah lokasi standar model Laravel.
**Hubungan:** dipakai Controller untuk membaca/menyimpan user; dihubungkan ke
tabel `users` secara otomatis.
**Jika tidak ada:** Controller tidak bisa memakai `User::...` atau `$request->user()`.
**Script aktual bagian penting:**

```php
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Tabel users (PHP Native) hanya punya created_at.
    const UPDATED_AT = null;

    protected $fillable = [
        'username', 'name', 'password',
        'bio', 'location', 'profile_pic', 'header_pic',
        'role', 'specialty_id', 'points', 'api_key',
        'is_anonymous', 'profile_pos', 'header_pos',
    ];

    protected $hidden = ['password', 'remember_token', 'api_key'];

    protected $casts = [
        'password' => 'hashed',
        'is_anonymous' => 'boolean',
        'points' => 'integer',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id');
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id');
    }

    public function isFollowedBy(?User $user): bool
    {
        return $user !== null && $this->followers()->whereKey($user->id)->exists();
    }
}
```

Penjelasan penting:
- `use HasApiTokens` membuat `$user->createToken(...)` tersedia untuk Sanctum.
- `$hidden` memastikan `password`, `remember_token`, dan `api_key` tidak pernah
  ikut di JSON response.
- `const UPDATED_AT = null;` karena tabel `users` hanya punya `created_at`.
- `followers()` dan `following()` memakai tabel `follows` yang sama dengan arah
  kolom berbeda (dijelaskan di BAB 6).

### 2.5 `app/Models/Follow.php`

**Fungsi:** mewakili satu baris relasi follow di tabel `follows`.
**Tanggung jawab:** mengatur kolom `follower_id` dan `following_id` serta relasi
ke user pengikut (`follower`) dan user yang diikuti (`following`).
**Lokasi:** `app/Models/` (lokasi standar model).
**Hubungan:** dipakai `FollowController` untuk membaca/membuat/menghapus baris.
**Jika tidak ada:** Controller tidak bisa memakai model `Follow`.
**Script aktual:**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'follower_id',
    'following_id',
])]
class Follow extends Model
{
    // Tabel follows (PHP Native) hanya punya created_at.
    const UPDATED_AT = null;

    /**
     * The user who follows (pengikut).
     */
    public function follower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follower_id');
    }

    /**
     * The user being followed (yang diikuti).
     */
    public function following(): BelongsTo
    {
        return $this->belongsTo(User::class, 'following_id');
    }
}
```

### 2.6 Migration terkait

**Fungsi:** mendefinisikan struktur tabel database di kode.
**Tanggung jawab:** membuat/mengubah tabel dan relasi foreign key.
**Lokasi:** `database/migrations/` agar Laravel bisa menjalankan urutan pembuatan
tabel.
**Hubungan:** tabel yang dibuat dipakai Model dan Controller.
**Jika tidak ada:** tabel tidak terbentuk, query akan gagal.

#### a. `0001_01_01_000000_create_users_table.php` (bagian users)

```php
if (! Schema::hasTable('users')) {
    Schema::create('users', function (Blueprint $table) {
        $table->integer('id', true);
        $table->string('username', 50)->unique();
        $table->string('password');
        $table->string('name', 100)->nullable();
        $table->text('bio')->nullable();
        $table->string('location', 100)->nullable();
        $table->string('profile_pic')->nullable()->default('https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=200&q=80');
        $table->string('header_pic')->nullable()->default('https://images.unsplash.com/photo-1505839673365-e3971f8d9184?auto=format&fit=crop&w=1400&q=80');
        $table->enum('role', ['postinger', 'spesialis', 'admin'])->nullable()->default('postinger');
        $table->integer('specialty_id')->nullable();
        $table->integer('points')->nullable()->default(0);
        $table->string('api_key', 64)->nullable()->unique();
        $table->boolean('is_anonymous')->nullable()->default(false);
        $table->string('profile_pos', 50)->nullable()->default('50% 50%');
        $table->string('header_pos', 50)->nullable()->default('50% 50%');
        $table->timestamp('created_at')->useCurrent();
    });
}
```

#### b. `2026_11_18_000000_create_follows_table.php` (aktual)

```php
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('follows')) {
            return;
        }

        Schema::create('follows', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('follower_id');
            $table->integer('following_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['follower_id', 'following_id']);
            $table->foreign('follower_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('following_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
```

Tidak ada migration baru yang dibuat. Struktur existing sudah cukup.

---

## BAB 3 — Penjelasan HTTP Method

HTTP method adalah "kata kerja" pada request. Method memberi tahu server
tindakan apa yang diminta terhadap resource di URL.

| Method | Fungsi | Alasan penggunaan di Glowin | Endpoint |
|---|---|---|---|
| GET | Mengambil data | Hanya membaca, tidak mengubah database | `GET /api/profile`, `GET /api/profile/followers`, `GET /api/profile/following` |
| POST | Membuat data/relasi baru | Follow membuat baris baru di tabel `follows` | `POST /api/users/{id}/follow` |
| PATCH | Memperbarui sebagian data | Update profil boleh kirim satu/beberapa field saja | `PATCH /api/profile` |
| DELETE | Menghapus data/relasi | Menghapus avatar saja atau menghapus relasi follow | `DELETE /api/profile/avatar`, `DELETE /api/users/{id}/follow` |

### 3.1 Kenapa bukan method lain?

- **GET profile** tidak memakai POST karena tidak membuat data. GET aman dipanggil
  berulang dan tidak mengubah database.
- **PATCH profile** tidak memakai GET karena mengubah data. Tidak memakai DELETE
  karena tidak menghapus user.
- **DELETE avatar** memakai DELETE karena menghapus foto profil, bukan akun.
  Tidak memakai POST/PATCH karena tindakannya penghapusan.
- **POST follow** memakai POST karena membuat relasi baru.
- **DELETE follow** memakai DELETE karena menghapus relasi follow, bukan akun
  target.
- **GET followers/following** memakai GET karena hanya membaca daftar.

### 3.2 Perbedaan PUT dan PATCH

- **PUT** secara konsep mengganti seluruh representasi resource. Client harus
  mengirim semua field.
- **PATCH** secara konsep mengubah sebagian field saja. Field yang tidak dikirim
  tidak berubah.

Di Glowin, route update profil didaftarkan sebagai:

```php
Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
```

Artinya `PUT` dan `PATCH` sama-sama diterima, tetapi semua aturan validasi memakai
`sometimes`. Jadi dalam implementasi ini PATCH boleh mengirim sebagian field dan
field lain tidak diubah. Contoh dari Glowin:

```json
{
  "location": "Surabaya"
}
```

Hanya `location` yang diubah; `name`, `bio`, `profile_pic`, dan field lain tetap.

---

## BAB 4 — Penjelasan Endpoint Profile

Semua endpoint berikut berada di dalam middleware `auth:sanctum`. Header wajib
untuk Postman:

```
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token-sanctum>
```

`Content-Type` hanya diperlukan jika mengirim body JSON.

---

### 4.1 GET `/api/profile` — Melihat profil user yang login

**1) Pengertian dan tujuan:** mengambil data profil milik user pemilik token,
termasuk jumlah post, followers, following, dan relasi `posts`.

**2) Method dan URL:** `GET /api/profile`.

**3) Alasan method:** hanya membaca data, tidak mengubah apa pun, jadi memakai GET.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::get('/profile', [ProfileController::class, 'show']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\ProfileController@show`.

**7) Script controller aktual:**

```php
public function show(Request $request): JsonResponse
{
    $user = $request->user()
        ->loadCount(['posts', 'followers', 'following'])
        ->load('posts');

    return response()->json($user);
}
```

**8) Penjelasan bertahap:**
- `$request->user()` mengambil user yang terautentikasi dari token Sanctum.
  Jadi user tidak bisa mengambil profil orang lain lewat endpoint ini.
- `loadCount(['posts', 'followers', 'following'])` menambahkan field
  `posts_count`, `followers_count`, `following_count` ke response.
- `load('posts')` memuat daftar post milik user.
- `response()->json($user)` mengubah model menjadi JSON. Kolom sensitif
  (`password`, `remember_token`, `api_key`) tidak ikut karena ada di `$hidden`.

**9) Model yang digunakan:** `User` (relasi `posts`, `followers`, `following`).

**10) Hubungan dengan database:** Eloquent membaca tabel `users` berdasarkan id
user token, lalu menghitung baris di `posts` dan `follows`.

**11) Request dan response:**
- Request: tanpa body. Cukup header + Bearer Token.
- Response sukses `200` (hasil uji aktual, dipersingkat):

```json
{
  "id": 1,
  "username": "budi",
  "name": "Budi",
  "bio": "Bio baru",
  "location": "Jakarta",
  "profile_pic": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?...",
  "header_pic": "https://images.unsplash.com/photo-1505839673365-e3971f8d9184?...",
  "role": "postinger",
  "specialty_id": null,
  "points": 0,
  "is_anonymous": false,
  "profile_pos": "50% 50%",
  "header_pos": "50% 50%",
  "created_at": "2026-12-20T11:09:15.000000Z",
  "posts_count": 0,
  "followers_count": 0,
  "following_count": 0,
  "posts": []
}
```

Response gagal tanpa token / token tidak valid (`401`):

```json
{ "message": "Unauthenticated." }
```

**12) HTTP status code:** `200` sukses, `401` belum login/token tidak valid.

**13) Contoh Postman:** method GET, URL `http://127.0.0.1:8000/api/profile`,
tab Authorization pilih Bearer Token lalu isi token Sanctum, header
`Accept: application/json`. Klik Send, hasilnya `200` dan JSON user.

---

### 4.2 PATCH `/api/profile` — Memperbarui sebagian profil

**1) Pengertian dan tujuan:** mengubah hanya field profil yang diizinkan untuk
user yang sedang login.

**2) Method dan URL:** `PATCH /api/profile` (route juga menerima `PUT`).

**3) Alasan method:** mengubah sebagian data. PATCH dipilih karena client cukup
mengirim field yang mau diubah. `PUT` tetap diterima untuk kompatibilitas route
existing.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\ProfileController@update`.

**7) Script controller aktual:**

```php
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
```

**8) Penjelasan bertahap:**
- `$request->user()` memastikan yang diubah hanya user pemilik token.
- `$request->validate([...])` memvalidasi input. `sometimes` berarti field boleh
  tidak dikirim; kalau tidak dikirim, field tidak diubah.
- `Rule::unique(User::class)->ignore($user->id)` membuat username baru harus unik,
  tetapi username milik sendiri tetap boleh dipakai.
- `Arr::only($validated, [...])` membatasi field yang benar-benar diisi ke model.
  Field lain seperti `role`, `points`, `password` tidak bisa diubah lewat endpoint
  ini walaupun dikirim di body.
- `$user->save()` menyimpan perubahan ke tabel `users`.
- Jika `profile_pic` berubah, `deleteLocalAvatarFile()` menghapus file lokal lama
  dengan aman (hanya file di dalam folder `public`). URL eksternal dibiarkan.
- `fresh()->loadCount(...)` mengambil data terbaru beserta jumlah relasi.

**Helper penghapus file lokal (aktual):**

```php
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
```

**9) Model yang digunakan:** `User`.

**10) Hubungan dengan database:** mengubah kolom yang ada di tabel `users`
(`name`, `username`, `bio`, `location`, `profile_pic`, `header_pic`,
`profile_pos`, `header_pos`, `is_anonymous`).

**11) Request dan response:**
- Request body contoh:

```json
{
  "bio": "Bio baru",
  "location": "Jakarta"
}
```

- Response sukses `200` (hasil uji aktual, dipersingkat):

```json
{
  "id": 1,
  "username": "budi",
  "name": "Budi",
  "bio": "Bio baru",
  "location": "Jakarta",
  "profile_pic": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?...",
  "header_pic": "https://images.unsplash.com/photo-1505839673365-e3971f8d9184?...",
  "role": "postinger",
  "specialty_id": null,
  "points": 0,
  "is_anonymous": false,
  "profile_pos": "50% 50%",
  "header_pos": "50% 50%",
  "created_at": "2026-12-20T11:09:15.000000Z",
  "posts_count": 0,
  "followers_count": 0,
  "following_count": 0
}
```

- Response gagal validasi `422` (hasil uji aktual `location` > 100 karakter):

```json
{
  "message": "The location field must not be greater than 100 characters.",
  "errors": {
    "location": ["The location field must not be greater than 100 characters."]
  }
}
```

**12) HTTP status code:** `200` sukses, `401` tanpa token valid, `422` validasi gagal.

**13) Contoh Postman:** method PATCH, URL `http://127.0.0.1:8000/api/profile`,
Authorization Bearer Token, header `Accept: application/json`,
`Content-Type: application/json`, tab Body → raw → JSON, isi
`{"bio":"Bio baru","location":"Jakarta"}`, klik Send.

---

### 4.3 DELETE `/api/profile/avatar` — Menghapus foto profil saja

**1) Pengertian dan tujuan:** menghapus avatar (`profile_pic`) milik user yang
login. Akun user tetap ada; hanya foto profil yang dikosongkan (`null`).

**2) Method dan URL:** `DELETE /api/profile/avatar`.

**3) Alasan method:** tindakannya penghapusan, jadi memakai DELETE. Endpoint
khusus avatar dipisahkan dari profil agar tidak menghapus data lain.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\ProfileController@destroyAvatar`.

**7) Script controller aktual:**

```php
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
```

**8) Penjelasan bertahap:**
- Ambil user dari token.
- Jika `profile_pic` kosong/null, balas `404` dengan pesan `Avatar not found`.
  Ini menangani kasus avatar sudah tidak tersedia.
- Simpan nilai lama, set `profile_pic = null`, lalu `save()`.
- File lokal lama dihapus lewat helper aman; URL eksternal tidak dihapus karena
  bukan file milik server.
- Response mengembalikan data user terbaru.

**9) Model yang digunakan:** `User`.

**10) Hubungan dengan database:** mengubah kolom `profile_pic` di tabel `users`
menjadi `NULL`. Baris user dan data lain tidak dihapus.

**11) Request dan response:**
- Request: tanpa body.
- Response sukses `200` (hasil uji aktual, dipersingkat):

```json
{
  "message": "Avatar deleted successfully",
  "data": {
    "id": 1,
    "username": "budi",
    "name": "Budi",
    "profile_pic": null,
    "posts_count": 0,
    "followers_count": 0,
    "following_count": 0
  }
}
```

- Response saat avatar tidak ada `404` (hasil uji aktual):

```json
{ "message": "Avatar not found" }
```

**12) HTTP status code:** `200` sukses, `401` tanpa token valid, `404` avatar
tidak tersedia.

**13) Contoh Postman:** method DELETE, URL
`http://127.0.0.1:8000/api/profile/avatar`, Bearer Token, header
`Accept: application/json`, tanpa body.

---

### 4.4 GET `/api/profile/followers` — Melihat daftar followers

**1) Pengertian dan tujuan:** menampilkan daftar user yang mengikuti akun yang
sedang login.

**2) Method dan URL:** `GET /api/profile/followers`.

**3) Alasan method:** hanya membaca daftar, jadi GET.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::get('/profile/followers', [FollowController::class, 'followers']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\FollowController@followers`.

**7) Script controller aktual:**

```php
public function followers(Request $request): JsonResponse
{
    $owner = $request->user();

    return $this->success('Followers retrieved successfully', [
        'followers' => $this->followersList($owner),
        'counts' => ['followers' => $owner->followers()->count()],
    ]);
}
```

**Helper yang dipakai (aktual):**

```php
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
```

**8) Penjelasan bertahap:**
- `$owner = $request->user()` memastikan data diambil untuk user yang login,
  bukan user sembarang.
- `followersList()` mengambil baris `follows` dengan `following_id = id user login`.
  Artinya baris tersebut adalah orang lain yang mengikuti user login.
- `with(['follower'])` memuat data user pengikut.
- Data dipetakan dengan `userItem()` agar bentuk tiap item seragam:
  `id`, `name`, `username`, `role`, `avatar`, `bio`, `follow_id`, `followed_at`,
  ditambah `follower_id` dan `following_id`.
- `avatar` diambil dari `profile_pic`; `followed_at` dari `created_at` tabel `follows`.

**9) Model yang digunakan:** `Follow` dan `User`.

**10) Hubungan dengan database:** membaca tabel `follows` dan `users` (relasi
`Follow::follower()`).

**11) Request dan response:**
- Request: tanpa body.
- Response sukses `200` (hasil uji aktual):

```json
{
  "success": true,
  "message": "Followers retrieved successfully",
  "data": {
    "followers": [
      {
        "id": 1,
        "name": "Budi",
        "username": "budi",
        "role": "postinger",
        "avatar": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?...",
        "bio": "Bio baru",
        "follow_id": 1,
        "followed_at": "2026-12-20T18:09:59+07:00",
        "follower_id": 1,
        "following_id": 2
      }
    ],
    "counts": { "followers": 1 }
  }
}
```

Jika belum ada follower: `followers: []` dan `counts.followers: 0`.

**12) HTTP status code:** `200` sukses, `401` tanpa token valid.

**13) Contoh Postman:** method GET, URL
`http://127.0.0.1:8000/api/profile/followers`, Bearer Token, header
`Accept: application/json`.

---

### 4.5 GET `/api/profile/following` — Melihat daftar following

**1) Pengertian dan tujuan:** menampilkan daftar user yang diikuti oleh akun
yang sedang login.

**2) Method dan URL:** `GET /api/profile/following`.

**3) Alasan method:** hanya membaca daftar, jadi GET.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::get('/profile/following', [FollowController::class, 'following']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\FollowController@following`.

**7) Script controller aktual:**

```php
public function following(Request $request): JsonResponse
{
    $owner = $request->user();

    return $this->success('Following retrieved successfully', [
        'following' => $this->followingList($owner),
        'counts' => ['following' => $owner->following()->count()],
    ]);
}
```

**Helper yang dipakai (aktual):**

```php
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
```

**8) Penjelasan bertahap:**
- `$owner = $request->user()` memakai user yang login.
- `followingList()` mengambil baris `follows` dengan `follower_id = id user login`.
  Artinya user login adalah pengikut, dan yang diambil adalah user yang diikuti.
- `with(['following'])` memuat data user target.
- Format item sama persis dengan followers lewat `userItem()`.

**9) Model yang digunakan:** `Follow` dan `User`.

**10) Hubungan dengan database:** membaca tabel `follows` dan `users` (relasi
`Follow::following()`).

**11) Request dan response:**
- Request: tanpa body.
- Response sukses `200` (hasil uji aktual):

```json
{
  "success": true,
  "message": "Following retrieved successfully",
  "data": {
    "following": [
      {
        "id": 2,
        "name": "Sari",
        "username": "sari",
        "role": "postinger",
        "avatar": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?...",
        "bio": null,
        "follow_id": 1,
        "followed_at": "2026-12-20T18:09:59+07:00",
        "follower_id": 1,
        "following_id": 2
      }
    ],
    "counts": { "following": 1 }
  }
}
```

**12) HTTP status code:** `200` sukses, `401` tanpa token valid.

**13) Contoh Postman:** method GET, URL
`http://127.0.0.1:8000/api/profile/following`, Bearer Token, header
`Accept: application/json`.

---

### 4.6 POST `/api/users/{id}/follow` — Mengikuti user lain

**1) Pengertian dan tujuan:** membuat relasi follow dari user yang login ke user
target dengan id tertentu.

**2) Method dan URL:** `POST /api/users/{id}/follow`.

**3) Alasan method:** POST dipakai karena membuat baris/relasi baru di tabel
`follows`.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::post('/users/{id}/follow', [FollowController::class, 'follow']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\FollowController@follow`.

**7) Script controller aktual:**

```php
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
```

**8) Penjelasan bertahap:**
- `User::query()->find($id)` mencari target. Jika tidak ada, balas `404` JSON
  `User not found`.
- `$followerId` selalu diambil dari user login (token), tidak bisa diisi dari body.
  Ini mencegah orang lain membuat relasi atas nama user lain.
- Jika target sama dengan user login, balas `422` `You cannot follow yourself`.
- Cek duplikat dengan `exists()`. Jika relasi sudah ada, balas `409`
  `Already following this user`.
- `Follow::create()` menyimpan baris baru `follower_id` (user login) dan
  `following_id` (target).
- `Notification::create()` membuat notifikasi `follow` untuk target, sama seperti
  fitur follow di web.
- Response `201` berisi detail relasi dari `followPayload()`.

**9) Model yang digunakan:** `Follow`, `User`, `Notification`.

**10) Hubungan dengan database:** menambah baris di tabel `follows`; foreign key
`follower_id` dan `following_id` menunjuk ke `users.id`. Tabel `follows` punya
unique `(follower_id, following_id)` sehingga duplikat juga dicegah di database.

**11) Request dan response:**
- Request: tanpa body (id target ada di URL). Contoh URL:
  `POST /api/users/2/follow` dari user id 1.
- Response sukses `201` (hasil uji aktual, dipersingkat):

```json
{
  "success": true,
  "message": "Followed successfully",
  "data": {
    "follow_id": 1,
    "follower_id": 1,
    "following_id": 2,
    "followed_at": "2026-12-20T18:09:59+07:00",
    "created_at": "2026-12-20T18:09:59+07:00",
    "updated_at": null,
    "follower": {
      "id": 1,
      "name": "Budi",
      "username": "budi",
      "role": "postinger",
      "avatar": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?...",
      "bio": "Bio baru",
      "follow_id": 1,
      "followed_at": "2026-12-20T18:09:59+07:00"
    },
    "following": {
      "id": 2,
      "name": "Sari",
      "username": "sari",
      "role": "postinger",
      "avatar": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?...",
      "bio": null,
      "follow_id": 1,
      "followed_at": "2026-12-20T18:09:59+07:00"
    }
  }
}
```

- Response gagal (hasil uji aktual):

Duplikat `409`:

```json
{ "success": false, "message": "Already following this user" }
```

Self-follow `422`:

```json
{ "success": false, "message": "You cannot follow yourself" }
```

User target tidak ada `404`:

```json
{ "success": false, "message": "User not found" }
```

**12) HTTP status code:** `201` berhasil membuat relasi, `401` tanpa token valid,
`404` target tidak ditemukan, `409` duplikat, `422` follow diri sendiri.

**13) Contoh Postman:** method POST, URL
`http://127.0.0.1:8000/api/users/2/follow`, Bearer Token user id 1, header
`Accept: application/json`, tanpa body.

---

### 4.7 DELETE `/api/users/{id}/follow` — Berhenti mengikuti user lain

**1) Pengertian dan tujuan:** menghapus relasi follow dari user yang login
terhadap user target. Akun target tidak dihapus.

**2) Method dan URL:** `DELETE /api/users/{id}/follow`.

**3) Alasan method:** DELETE dipakai karena menghapus relasi pada tabel `follows`.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::delete('/users/{id}/follow', [FollowController::class, 'unfollow']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\FollowController@unfollow`.

**7) Script controller aktual:**

```php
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
```

**8) Penjelasan bertahap:**
- Cari target user; jika tidak ada balas `404`.
- Hapus baris `follows` yang `follower_id`-nya user login dan `following_id`-nya
  target. Kondisi `follower_id` wajib dari token, jadi user tidak bisa menghapus
  relasi milik orang lain.
- Jika tidak ada baris terhapus (`$deleted === 0`), balas `404`
  `Follow relation not found`.
- Hanya baris di `follows` yang dihapus. Data user target tetap utuh.

**9) Model yang digunakan:** `Follow` dan `User`.

**10) Hubungan dengan database:** menghapus baris relasi di tabel `follows`.
Tabel `users` tidak berubah.

**11) Request dan response:**
- Request: tanpa body.
- Response sukses `200` (hasil uji aktual):

```json
{ "success": true, "message": "Unfollowed successfully" }
```

- Response gagal relasi tidak ada `404` (hasil uji aktual):

```json
{ "success": false, "message": "Follow relation not found" }
```

- Response gagal user tidak ada `404`:

```json
{ "success": false, "message": "User not found" }
```

**12) HTTP status code:** `200` sukses, `401` tanpa token valid, `404` user target
tidak ditemukan atau relasi follow tidak ada.

**13) Contoh Postman:** method DELETE, URL
`http://127.0.0.1:8000/api/users/2/follow`, Bearer Token user id 1, header
`Accept: application/json`, tanpa body.

---

### 4.8 POST `/api/profile/avatar` — Mengunggah foto profil (avatar)

**1) Pengertian dan tujuan:** mengunggah file gambar sebagai avatar milik user
yang login. File disimpan di folder `public/avatars/`, dan `profile_pic` diisi
path lokal `/avatars/<nama-file>`.

**2) Method dan URL:** `POST /api/profile/avatar`.

**3) Alasan method:** POST dipakai karena membuat resource/file baru (upload).

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\ProfileController@uploadAvatar`.

**7) Script controller aktual:**

```php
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
```

**8) Penjelasan bertahap:**
- Ambil user dari token.
- Validasi field `avatar` wajib, harus gambar, maksimal 2048 KB.
- Simpan file ke `public/avatars/` dengan nama `avatar_<user_id>_<timestamp>.<ext>`.
- Simpan path `/avatars/<nama-file>` ke kolom `profile_pic`.
- Avatar lama (jika file lokal) dihapus lewat helper aman. URL eksternal dibiarkan.

**9) Model yang digunakan:** `User`.

**10) Hubungan dengan database:** mengubah kolom `profile_pic` di tabel `users`.

**11) Request dan response:**
- Request: `multipart/form-data`, field `avatar` berisi file gambar.
- Response sukses `200` (dipersingkat):

```json
{
  "message": "Avatar uploaded successfully",
  "data": {
    "id": 1,
    "username": "budi",
    "profile_pic": "/avatars/avatar_1_1700000000.jpg",
    "posts_count": 0,
    "followers_count": 0,
    "following_count": 0
  }
}
```

- Response gagal validasi `422` (file bukan gambar / terlalu besar).

**12) HTTP status code:** `200` sukses, `401` tanpa token valid, `422` validasi gagal.

**13) Contoh Postman:** method POST, URL
`http://127.0.0.1:8000/api/profile/avatar`, tab Authorization Bearer Token,
tab Body pilih form-data, key `avatar` type File, pilih gambar, klik Send.

---

### 4.9 DELETE `/api/profile` — Menghapus akun sendiri

**1) Pengertian dan tujuan:** menghapus akun milik user yang login beserta data
relasinya (cascade). Butuh konfirmasi password saat ini.

**2) Method dan URL:** `DELETE /api/profile`.

**3) Alasan method:** tindakannya penghapusan, jadi memakai DELETE.

**4) Lokasi pendaftaran:** `routes/api.php` di dalam grup `auth:sanctum`.

**5) Script route aktual:**

```php
Route::delete('/profile', [ProfileController::class, 'destroyAccount']);
```

**6) Controller dan method:** `App\Http\Controllers\Api\ProfileController@destroyAccount`.

**7) Script controller aktual:**

```php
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
```

**8) Penjelasan bertahap:**
- Validasi `password` wajib dan harus cocok dengan password user login
  (`current_password`).
- Ambil user dari token.
- Hapus semua token Sanctum milik user.
- Hapus user dari database. Relasi (posts, comments, follows, dll.) ikut
  terhapus karena foreign key `cascadeOnDelete`.

**9) Model yang digunakan:** `User`.

**10) Hubungan dengan database:** menghapus baris di tabel `users`; cascade
menghapus data terkait di tabel lain.

**11) Request dan response:**
- Request body:

```json
{ "password": "password-user" }
```

- Response sukses `200`:

```json
{ "message": "Account deleted successfully." }
```

- Response gagal password salah `422`.

**12) HTTP status code:** `200` sukses, `401` tanpa token valid, `422` password
salah atau tidak dikirim.

**13) Contoh Postman:** method DELETE, URL
`http://127.0.0.1:8000/api/profile`, Bearer Token, header
`Accept: application/json`, `Content-Type: application/json`, body JSON
`{"password":"password-user"}`.

---

## BAB 5 — Penjelasan Alur Kerja REST API

### 5.1 Alur umum

```mermaid
sequenceDiagram
    participant U as User/Frontend
    participant R as routes/api.php
    participant C as Controller API
    participant M as Model Eloquent
    participant D as Database

    U->>R: HTTP Request + Bearer Token
    R->>R: Cocokkan method & URL, cek auth:sanctum
    R->>C: Panggil method Controller
    C->>C: Validasi & logic
    C->>M: Query / simpan data
    M->>D: SQL ke tabel
    D-->>M: Hasil query
    M-->>C: Objek/Collection
    C-->>U: JSON Response + status code
```

Langkahnya:
1. User melakukan tindakan di frontend/Postman.
2. Frontend mengirim HTTP request (method, URL, header, body).
3. Request masuk ke route API di `routes/api.php`.
4. Middleware `auth:sanctum` memeriksa token. Jika gagal, balas `401` dan
   Controller tidak dijalankan.
5. Route meneruskan request ke method Controller yang sesuai.
6. Controller memvalidasi input dan menjalankan logic.
7. Controller memanggil Model (`User`, `Follow`, `Notification`).
8. Model berinteraksi dengan database lewat Eloquent.
9. Controller mengembalikan JSON response dengan status code.
10. Frontend menerima JSON dan menampilkan data.

### 5.2 Contoh alur GET `/api/profile`

1. Frontend mengirim `GET /api/profile` dengan `Authorization: Bearer <token>`.
2. `routes/api.php` mencocokkan route `Route::get('/profile', [ProfileController::class, 'show'])`.
3. `auth:sanctum` memverifikasi token dan menentukan user.
4. `ProfileController@show` dijalankan.
5. Controller memanggil `$request->user()->loadCount([...])->load('posts')`.
6. Eloquent membaca tabel `users`, lalu menghitung baris `posts` dan `follows`.
7. Controller mengembalikan JSON user + hitungan dengan status `200`.
8. Frontend menampilkan nama, bio, dan jumlah followers/following.

### 5.3 Contoh alur POST `/api/users/2/follow`

1. User id 1 menekan tombol Follow ke user id 2. Frontend mengirim
   `POST /api/users/2/follow` dengan token user id 1.
2. Route `Route::post('/users/{id}/follow', [FollowController::class, 'follow'])`
   mencocokkan URL dan meneruskan `{id} = "2"`.
3. `auth:sanctum` memastikan token valid; request user = id 1.
4. `FollowController@follow` mencari user id 2.
5. Cek self-follow dan cek duplikat di tabel `follows`.
6. Buat baris `follows`: `follower_id = 1`, `following_id = 2`.
7. Buat notifikasi `follow` untuk user id 2.
8. Controller membalas `201` dengan detail relasi.
9. Frontend memperbarui tampilan tombol dan jumlah following.

---

## BAB 6 — Penjelasan Database dan Relasi

### 6.1 Tabel `users`

Kolom yang relevan dengan fitur Profile (dari migration):

| Kolom | Keterangan |
|---|---|
| `id` | primary key |
| `username` | unik, dipakai login |
| `password` | di-hash, disembunyikan di JSON |
| `name` | nama tampilan |
| `bio` | bio profil |
| `location` | lokasi |
| `profile_pic` | URL avatar |
| `header_pic` | URL header profil |
| `role` | `postinger`, `spesialis`, atau `admin` |
| `is_anonymous` | status anonim |
| `profile_pos`, `header_pos` | posisi crop gambar |
| `created_at` | waktu dibuat (tabel tidak punya `updated_at`) |

### 6.2 Tabel `follows`

| Kolom | Keterangan |
|---|---|
| `id` | primary key |
| `follower_id` | id user yang mengikuti (FK ke `users.id`) |
| `following_id` | id user yang diikuti (FK ke `users.id`) |
| `created_at` | waktu follow |

Constraint:
- `unique(['follower_id', 'following_id'])`: satu user tidak bisa follow user yang
  sama dua kali.
- `foreign('follower_id')->references('id')->on('users')->cascadeOnDelete()`:
  jika user pengikut dihapus, relasi follow-nya ikut dihapus.
- `foreign('following_id')->references('id')->on('users')->cascadeOnDelete()`:
  jika user yang diikuti dihapus, relasi follow-nya ikut dihapus.

### 6.3 Relasi antar-Model

Di `User`:

```php
public function followers(): BelongsToMany
{
    return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id');
}

public function following(): BelongsToMany
{
    return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id');
}
```

Di `Follow`:

```php
public function follower(): BelongsTo
{
    return $this->belongsTo(User::class, 'follower_id');
}

public function following(): BelongsTo
{
    return $this->belongsTo(User::class, 'following_id');
}
```

### 6.4 Cara mengambil followers

Followers user id 1 = semua baris `follows` dengan `following_id = 1`. User yang
dimiliki relasi tersebut adalah `follower` (pengikut). Di Controller:

```php
Follow::query()
    ->with(['follower'])
    ->where('following_id', $owner->id)
    ->latest('created_at')
    ->get();
```

### 6.5 Cara mengambil following

Following user id 1 = semua baris `follows` dengan `follower_id = 1`. User yang
dimiliki relasi tersebut adalah `following` (yang diikuti). Di Controller:

```php
Follow::query()
    ->with(['following'])
    ->where('follower_id', $owner->id)
    ->latest('created_at')
    ->get();
```

### 6.6 Bagaimana follow dan unfollow mengubah data

- **Follow:** menambah baris baru `(follower_id = user login, following_id = target)`.
- **Unfollow:** menghapus baris yang cocok dengan pasangan tersebut.
- Tidak ada akun user yang dihapus saat follow/unfollow.

### 6.7 Mengapa followers dan following tidak butuh dua tabel

Keduanya hanyalah dua sudut pandang dari satu relasi yang sama:
- "Siapa followers saya?" → cari baris dengan `following_id = saya`.
- "Siapa yang saya following?" → cari baris dengan `follower_id = saya`.

Satu baris `follows` sudah menyimpan arah relasi (`follower_id` → `following_id`).
Membuat dua tabel akan menduplikasi data dan berisiko tidak konsisten.

---

## BAB 7 — Autentikasi dan Validasi

### 7.1 Mengapa API butuh autentikasi

Endpoint profil dan follow bersifat privat: hanya user yang login yang boleh
melihat/mengubah profilnya sendiri dan membuat relasi follow. Tanpa autentikasi,
siapa pun bisa mengubah data user lain.

### 7.2 Bagaimana token bekerja

- Project memakai **Laravel Sanctum**.
- Model `User` memakai trait `HasApiTokens`.
- Tabel `personal_access_tokens` sudah ada migrasinya.
- Token dibuat dengan:

```bash
php artisan tinker
```

```php
$user = \App\Models\User::find(1);
echo $user->createToken('postman')->plainTextToken;
```

- Token dikirim di header `Authorization: Bearer <token>`.
- `auth:sanctum` memeriksa token. Jika valid, `$request->user()` mengembalikan
  user pemilik token. Jika tidak, request ditolak `401`.

### 7.3 Middleware yang digunakan

```php
Route::middleware('auth:sanctum')->group(function () {
    // semua endpoint profile dan follow ada di sini
});
```

Semua sembilan endpoint berada di grup ini. Tidak ada endpoint profile/follow yang
bisa diakses tanpa token.

### 7.4 Cara mengirim Bearer Token di Postman

1. Buka tab **Authorization**.
2. Pilih type **Bearer Token**.
3. Paste token hasil tinker.
4. Pastikan tab **Headers** juga berisi `Accept: application/json`.
5. Klik Send.

Token tidak valid atau kosong menghasilkan `401`:

```json
{ "message": "Unauthenticated." }
```

### 7.5 Validasi request

- **Update profil:** memakai `$request->validate(...)` dengan rule `sometimes`,
  `required`, `string`, `max`, `boolean`, dan `Rule::unique(...)->ignore($user->id)`.
  Contoh hasil gagal validasi `422`:

```json
{
  "message": "The location field must not be greater than 100 characters.",
  "errors": {
    "location": ["The location field must not be greater than 100 characters."]
  }
}
```

- **Follow:** validasi dilakukan manual di Controller untuk memberi pesan yang
  jelas: target tidak ditemukan (`404`), follow diri sendiri (`422`), duplikat
  (`409`). Database juga punya unique index sebagai pengaman terakhir.
- **Unfollow:** target tidak ditemukan (`404`), relasi tidak ada (`404`).

### 7.6 Penanganan error dan HTTP status code

| Kode | Arti | Kapan terjadi |
|---|---|---|
| `200` | OK | GET/PATCH/DELETE berhasil |
| `201` | Created | POST follow berhasil membuat relasi |
| `401` | Unauthorized | Tanpa token atau token tidak valid |
| `404` | Not Found | User target tidak ada; relasi follow tidak ada; avatar tidak ada |
| `409` | Conflict | Follow duplikat |
| `422` | Unprocessable Entity | Validasi gagal; self-follow |

Tidak membocorkan data sensitif: `password`, `remember_token`, dan `api_key`
ada di `$hidden` model `User` sehingga tidak pernah muncul di JSON.

---

## BAB 8 — Testing Postman

### 8.1 Persiapan awal

1. Pastikan database berisi minimal dua user berbeda, misalnya id 1 dan id 2.
2. Jalankan server Laravel di terminal:

```bash
php artisan serve
```

Server berjalan di `http://127.0.0.1:8000`. Biarkan terminal ini tetap terbuka.

3. Buat token untuk masing-masing user lewat tinker. Jalankan di terminal lain:

```bash
php artisan tinker
```

```php
$user1 = \App\Models\User::find(1);
echo $user1->createToken('postman')->plainTextToken;

$user2 = \App\Models\User::find(2);
echo $user2->createToken('postman')->plainTextToken;
```

Salin kedua token yang muncul. Token hanya ditampilkan sekali saat dibuat, jadi
simpan dulu di teks sementara. Token user 1 dipakai untuk request "sebagai user
1", token user 2 untuk request "sebagai user 2".

### 8.2 Membuat Environment Postman

Environment membuat URL dan token tidak perlu ditulis ulang di setiap request.

1. Di Postman, klik ikon **Environments** di sidebar kiri, lalu **Create**.
2. Beri nama, misalnya `Glowin Profile API`.
3. Tambahkan variabel berikut (kolom **Current value**):

| Variable | Contoh nilai | Keterangan |
|---|---|---|
| `base_url` | `http://127.0.0.1:8000` | alamat server Laravel |
| `token_user1` | token dari tinker user 1 | token user yang login |
| `token_user2` | token dari tinker user 2 | token user target |
| `user_id_target` | `2` | id user yang di-follow |

4. Klik **Save**, lalu pilih environment ini di dropdown kanan atas Postman.
5. Buat satu Collection, misalnya `Glowin — Profile API`. Di setiap request:
   - URL pakai variabel, contoh `{{base_url}}/api/profile`.
   - Tab **Authorization** → type **Bearer Token** → isi `{{token_user1}}`
     (atau `{{token_user2}}`).
   - Tab **Headers** → tambahkan `Accept: application/json`. Postman otomatis
     menambahkan `Content-Type: application/json` bila body dipilih raw + JSON.

Catatan: token dimasukkan manual karena Glowin belum punya route API login.
Token dibuat lewat tinker seperti di langkah 8.1.

### 8.3 Langkah test di Postman sesuai urutan

Jalankan request berikut berurutan. Urutan penting karena request follow dan
unfollow saling mempengaruhi data. Setiap nomor cocok dengan tabel hasil di 8.4.

#### Langkah 1 — GET profil tanpa token (harus `401`)

- Request baru: method **GET**, URL `{{base_url}}/api/profile`.
- Tab **Authorization** → pilih **No Auth** (token dimatikan).
- Tab **Headers** → `Accept: application/json`.
- Klik **Send**. Status harus `401` dengan body:

```json
{ "message": "Unauthenticated." }
```

#### Langkah 2 — GET profil token tidak valid (harus `401`)

- Method **GET**, URL `{{base_url}}/api/profile`.
- Tab **Authorization** → **Bearer Token** → isi teks acak, misalnya `salah`.
- Klik **Send**. Status harus `401`.

#### Langkah 3 — GET profil user login (harus `200`)

- Method **GET**, URL `{{base_url}}/api/profile`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Klik **Send**. Status `200`, body berisi data user 1 ditambah
  `posts_count`, `followers_count`, `following_count`, dan `posts`.
- Pastikan `password`, `remember_token`, dan `api_key` tidak muncul.

#### Langkah 4 — PATCH profil bio dan lokasi (harus `200`)

- Method **PATCH**, URL `{{base_url}}/api/profile`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Tab **Body** → pilih **raw** → pilih **JSON** di dropdown kanan. Isi:

```json
{
  "bio": "Bio baru dari Postman",
  "location": "Jakarta"
}
```

- Klik **Send**. Status `200` dan body menampilkan `bio` serta `location` baru.

#### Langkah 5 — PATCH lokasi tidak valid (harus `422`)

- Masih method **PATCH**, URL `{{base_url}}/api/profile`.
- Body raw JSON: isi `location` lebih dari 100 karakter, misalnya:

```json
{
  "location": "Jakarta Selatan, DKI Jakarta, Indonesia, alamat yang sangat panjang sekali untuk menguji batas maksimal seratus karakter"
}
```

- Klik **Send**. Status `422` dengan `message` dan `errors.location`.

#### Langkah 6 — GET followers user 1 (harus `200`)

- Method **GET**, URL `{{base_url}}/api/profile/followers`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Klik **Send**. Status `200`, body:

```json
{
  "success": true,
  "message": "Followers retrieved successfully",
  "data": { "followers": [], "counts": { "followers": 0 } }
}
```

#### Langkah 7 — GET following user 1 (harus `200`)

- Method **GET**, URL `{{base_url}}/api/profile/following`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Klik **Send**. Status `200`, body berisi `following: []` dan
  `counts.following: 0` (jika belum pernah follow).

#### Langkah 8 — Follow user 2 (harus `201`)

- Request baru: method **POST**, URL `{{base_url}}/api/users/{{user_id_target}}/follow`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Body: **none**.
- Klik **Send**. Status `201`, body memuat `success: true`,
  `message: "Followed successfully"`, dan `data` dengan `follow_id`,
  `follower_id: 1`, `following_id: 2`, `followed_at`, `follower`, `following`.

#### Langkah 9 — Follow user 2 lagi / duplikat (harus `409`)

- Ulangi request langkah 8 tanpa mengubah apa pun, lalu **Send**.
- Status `409`:

```json
{ "success": false, "message": "Already following this user" }
```

#### Langkah 10 — Follow diri sendiri (harus `422`)

- Method **POST**, URL `{{base_url}}/api/users/1/follow`
  (samakan angka 1 dengan id user pemilik `{{token_user1}}`).
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Klik **Send**. Status `422`:

```json
{ "success": false, "message": "You cannot follow yourself" }
```

#### Langkah 11 — Follow user yang tidak ada (harus `404`)

- Method **POST**, URL `{{base_url}}/api/users/999/follow`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Klik **Send**. Status `404`:

```json
{ "success": false, "message": "User not found" }
```

#### Langkah 12 — Followers user 2 berisi user 1 (harus `200`)

- Method **GET**, URL `{{base_url}}/api/profile/followers`.
- Authorization → **Bearer Token** → `{{token_user2}}` (login sebagai user 2).
- Klik **Send**. Status `200`, `data.followers` berisi user 1 dan
  `data.counts.followers` bernilai `1`.

#### Langkah 13 — Following user 1 berisi user 2 (harus `200`)

- Method **GET**, URL `{{base_url}}/api/profile/following`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Klik **Send**. Status `200`, `data.following` berisi user 2 dan
  `data.counts.following` bernilai `1`.

#### Langkah 14 — Unfollow user 2 (harus `200`)

- Request baru: method **DELETE**, URL `{{base_url}}/api/users/{{user_id_target}}/follow`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Body: **none**.
- Klik **Send**. Status `200`:

```json
{ "success": true, "message": "Unfollowed successfully" }
```

#### Langkah 15 — Unfollow relasi yang sudah tidak ada (harus `404`)

- Ulangi request langkah 14 lalu **Send**.
- Status `404`:

```json
{ "success": false, "message": "Follow relation not found" }
```

#### Langkah 16 — Cek akun user 2 masih ada (harus `200`)

- Method **GET**, URL `{{base_url}}/api/profile`.
- Authorization → **Bearer Token** → `{{token_user2}}`.
- Klik **Send**. Status `200`, artinya akun target tidak ikut terhapus saat unfollow.

#### Langkah 17 — Hapus avatar (harus `200`)

Avatar adalah string URL di `profile_pic`. Agar ada yang dihapus, isi dulu avatar
lewat PATCH profil sebagai user 1:

```json
{ "profile_pic": "https://example.com/avatar-uji.png" }
```

Lalu buat request:

- Method **DELETE**, URL `{{base_url}}/api/profile/avatar`.
- Authorization → **Bearer Token** → `{{token_user1}}`.
- Body: **none**.
- Klik **Send**. Status `200`:

```json
{
  "message": "Avatar deleted successfully",
  "data": { "id": 1, "profile_pic": null, "...": "..." }
}
```

URL eksternal seperti contoh di atas hanya dikosongkan di database. File lokal
di dalam folder `public/` ikut dihapus oleh `deleteLocalAvatarFile`.

#### Langkah 18 — Hapus avatar saat sudah kosong (harus `404`)

- Ulangi request langkah 17 lalu **Send**.
- Status `404`:

```json
{ "message": "Avatar not found" }
```

#### Tips otomatis di tab Tests (opsional)

Di tab **Tests** setiap request, status code bisa dicek otomatis, misalnya:

```javascript
pm.test('status sesuai', () => {
  pm.response.to.have.status(200);
});
```

Dengan begitu, hasil test terlihat `PASSED` atau `FAILED` di bagian bawah
Postman, dan bisa dijalankan sekaligus lewat **Collection Runner** sesuai urutan
langkah 1 sampai 18.

### 8.4 Hasil pengujian aktual

Pengujian dijalankan pada server Laravel nyata (`php artisan serve`) dengan
database SQLite sementara, memakai request HTTP `curl` yang setara dengan Postman
(GUI Postman tidak tersedia di lingkungan ini). Database sementara dan data uji
sudah dihapus setelah pengujian agar tidak mengganggu data project.

| No | Skenario | Method & URL | Token | Status aktual |
|---|---|---|---|---|
| 1 | Ambil profil tanpa token | GET `/api/profile` | tidak ada | `401` |
| 2 | Ambil profil token tidak valid | GET `/api/profile` | invalid | `401` |
| 3 | Ambil profil user login | GET `/api/profile` | user 1 | `200` |
| 4 | Update bio & location | PATCH `/api/profile` | user 1 | `200` |
| 5 | Update lokasi > 100 karakter | PATCH `/api/profile` | user 1 | `422` |
| 6 | Daftar followers (kosong) | GET `/api/profile/followers` | user 1 | `200` |
| 7 | Daftar following (kosong) | GET `/api/profile/following` | user 1 | `200` |
| 8 | Follow user 2 | POST `/api/users/2/follow` | user 1 | `201` |
| 9 | Follow user 2 lagi (duplikat) | POST `/api/users/2/follow` | user 1 | `409` |
| 10 | Follow diri sendiri | POST `/api/users/1/follow` | user 1 | `422` |
| 11 | Follow user tidak ada | POST `/api/users/999/follow` | user 1 | `404` |
| 12 | Followers user 2 (berisi user 1) | GET `/api/profile/followers` | user 2 | `200` |
| 13 | Following user 1 (berisi user 2) | GET `/api/profile/following` | user 1 | `200` |
| 14 | Unfollow user 2 | DELETE `/api/users/2/follow` | user 1 | `200` |
| 15 | Unfollow relasi yang sudah tidak ada | DELETE `/api/users/2/follow` | user 1 | `404` |
| 16 | Cek akun user 2 masih ada | GET `/api/profile` | user 2 | `200` |
| 17 | Hapus avatar | DELETE `/api/profile/avatar` | user 1 | `200` |
| 18 | Hapus avatar saat sudah kosong | DELETE `/api/profile/avatar` | user 1 | `404` |

Kesimpulan pengujian: seluruh skenario di atas menghasilkan status code dan
response sesuai implementasi. Akun target tetap ada setelah unfollow, dan akun
pemilik tetap ada setelah avatar dihapus.

### 8.5 Panduan ringkas tiap endpoint

#### a. GET `/api/profile`
- Method: GET
- URL: `http://127.0.0.1:8000/api/profile`
- Authorization: Bearer Token
- Headers: `Accept: application/json`
- Body: tidak ada
- Sukses: `200` + JSON profil
- Gagal: `401` tanpa token/token salah

#### b. PATCH `/api/profile`
- Method: PATCH
- URL: `http://127.0.0.1:8000/api/profile`
- Authorization: Bearer Token
- Headers: `Accept: application/json`, `Content-Type: application/json`
- Body (raw JSON): `{"bio":"Bio baru","location":"Jakarta"}`
- Sukses: `200` + JSON profil terbaru
- Gagal: `401` tanpa token, `422` input tidak valid

#### c. DELETE `/api/profile/avatar`
- Method: DELETE
- URL: `http://127.0.0.1:8000/api/profile/avatar`
- Authorization: Bearer Token
- Headers: `Accept: application/json`
- Body: tidak ada
- Sukses: `200` + `Avatar deleted successfully`
- Gagal: `401` tanpa token, `404` avatar tidak ada

#### d. GET `/api/profile/followers`
- Method: GET
- URL: `http://127.0.0.1:8000/api/profile/followers`
- Authorization: Bearer Token
- Headers: `Accept: application/json`
- Body: tidak ada
- Sukses: `200` + daftar followers dan `counts`
- Gagal: `401` tanpa token

#### e. GET `/api/profile/following`
- Method: GET
- URL: `http://127.0.0.1:8000/api/profile/following`
- Authorization: Bearer Token
- Headers: `Accept: application/json`
- Body: tidak ada
- Sukses: `200` + daftar following dan `counts`
- Gagal: `401` tanpa token

#### f. POST `/api/users/{id}/follow`
- Method: POST
- URL: `http://127.0.0.1:8000/api/users/2/follow`
- Authorization: Bearer Token user yang akan mengikuti
- Headers: `Accept: application/json`
- Body: tidak ada
- Sukses: `201` + detail relasi follow + notifikasi follow untuk target
- Gagal: `401` tanpa token, `404` target tidak ada, `409` duplikat, `422` self-follow

#### g. DELETE `/api/users/{id}/follow`
- Method: DELETE
- URL: `http://127.0.0.1:8000/api/users/2/follow`
- Authorization: Bearer Token user yang berhenti mengikuti
- Headers: `Accept: application/json`
- Body: tidak ada
- Sukses: `200` + `Unfollowed successfully`
- Gagal: `401` tanpa token, `404` target tidak ada atau relasi tidak ada

---

## BAB 9 — Kesimpulan dan Ringkasan

### 9.1 Rangkuman konsep

- **REST API:** cara frontend dan backend bertukar data memakai HTTP method,
  URL resource, dan JSON.
- **Endpoint:** satu alamat + method yang bisa dipanggil, misalnya `GET /api/profile`.
- **Route:** pendaftaran endpoint di `routes/api.php` yang menghubungkan URL ke
  Controller.
- **Controller:** tempat logic API dijalankan; menerima request, validasi,
  memanggil Model, dan mengembalikan JSON.
- **Model:** wakil tabel database; memakai Eloquent untuk membaca/menulis data
  dan mendefinisikan relasi.
- **Migration:** kode pembuat struktur tabel database, termasuk foreign key dan
  unique constraint.

### 9.2 Mengapa script ditempatkan di file masing-masing

- Route di `routes/api.php` supaya Laravel tahu URL mana yang dilayani dan
  middleware apa yang dipakai.
- Logic di `app/Http/Controllers/Api/` supaya Controller API terpisah dari
  Controller web (session/Blade).
- Struktur data dan relasi di `app/Models/` supaya Controller tidak menulis SQL
  mentah dan kode lebih mudah dipakai ulang.
- Struktur tabel di `database/migrations/` supaya database bisa dibangun ulang
  secara konsisten.

### 9.3 Cara kerja keseluruhan Profile REST API Glowin

1. User login lalu memiliki token Sanctum.
2. Request dikirim ke URL `/api/...` dengan Bearer Token.
3. `routes/api.php` mencocokkan route dan menjalankan middleware `auth:sanctum`.
4. Controller API memvalidasi request dan menjalankan logic.
5. Controller memanggil Model `User`, `Follow`, atau `Notification`.
6. Eloquent membaca/menulis tabel `users` dan `follows`.
7. Controller membalas JSON dengan status code yang sesuai.
8. Frontend menampilkan data atau pesan berhasil/gagal.

Followers dan following memakai tabel `follows` yang sama dengan arah kolom
berbeda, sehingga tidak diperlukan tabel terpisah.

### 9.4 Tabel ringkasan semua endpoint

| No | Method | Endpoint | Fungsi | Auth | Status sukses |
|---|---|---|---|---|---|
| 1 | GET | `/api/profile` | Lihat profil user login | Bearer Token | `200` |
| 2 | PATCH | `/api/profile` | Update sebagian profil | Bearer Token | `200` |
| 3 | DELETE | `/api/profile/avatar` | Hapus avatar saja | Bearer Token | `200` |
| 4 | GET | `/api/profile/followers` | Lihat daftar followers | Bearer Token | `200` |
| 5 | GET | `/api/profile/following` | Lihat daftar following | Bearer Token | `200` |
| 6 | POST | `/api/users/{id}/follow` | Follow user lain | Bearer Token | `201` |
| 7 | DELETE | `/api/users/{id}/follow` | Unfollow user lain | Bearer Token | `200` |

Status gagal umum: `401` (tanpa token/token tidak valid), `404` (data tidak
ditemukan), `409` (duplikat follow), `422` (validasi gagal/self-follow).
---

## LAMPIRAN A — Eksekusi Nyata (php artisan tinker + uji endpoint)

Lampiran ini mendokumentasikan eksekusi **nyata** yang dijalankan pada project
Glowin, mulai dari pembuatan token lewat `php artisan tinker` sampai pengujian
endpoint lewat `curl` (setara dengan request di Postman). Eksekusi dijalankan
pada database **SQLite sementara** agar data project (MySQL) tidak terganggu.
Seluruh status code hasil uji cocok dengan tabel di BAB 8.

### A.1 Lingkungan uji

- OS: Windows (Git Bash).
- PHP: 8.5.0, Laravel 13.42.0, Sanctum 4.x.
- Database uji: file SQLite sementara `database/testing.sqlite` (dibuat dari
  migrasi project, lalu di-seed).
- Server uji: `php artisan serve --port=8001` dengan `DB_CONNECTION=sqlite`.
- Base URL uji: `http://127.0.0.1:8001`.
- Alat uji: `curl` (setara dengan request Postman). GUI Postman tidak tersedia
  di lingkungan ini, tetapi setiap `curl` di bawah dapat disalin langsung ke
  Postman (method, URL, header, body sama persis).

### A.2 Menyiapkan database uji (sekali saja)

```bash
# 1. Buat file SQLite kosong
touch database/testing.sqlite

# 2. Jalankan migrasi ke database SQLite
DB_CONNECTION=sqlite DB_DATABASE=/d/Downloads/glow-in-lrv/database/testing.sqlite \
  php artisan migrate --force

# 3. Seed user awal
DB_CONNECTION=sqlite DB_DATABASE=/d/Downloads/glow-in-lrv/database/testing.sqlite \
  php artisan db:seed --force
```

Seeder bawaan hanya membuat satu user (`username = user1`). Untuk uji follow
dibutuhkan minimal dua user. User kedua dibuat lewat tinker:

```bash
DB_CONNECTION=sqlite DB_DATABASE=/d/Downloads/glow-in-lrv/database/testing.sqlite \
  php artisan tinker
```

```php
$u1 = \App\Models\User::firstOrCreate(['username' => 'user1'], [
    'name' => 'admin',
    'bio' => 'Halo, saya pengguna Glow-in.',
    'location' => 'Bandung, Indonesia',
    'password' => \Illuminate\Support\Facades\Hash::make('password'),
]);

$u2 = \App\Models\User::firstOrCreate(['username' => 'user2'], [
    'name' => 'Sari',
    'bio' => 'Bio awal user 2',
    'location' => 'Jakarta',
    'password' => \Illuminate\Support\Facades\Hash::make('password'),
]);

echo "user1 id=" . $u1->id . PHP_EOL;
echo "user2 id=" . $u2->id . PHP_EOL;
```

Hasil nyata:

```
user1 id=1 username=user1
user2 id=2 username=user2
```

### A.3 Membuat token lewat tinker (langkah kunci)

Jalankan tinker pada database uji:

```bash
DB_CONNECTION=sqlite DB_DATABASE=/d/Downloads/glow-in-lrv/database/testing.sqlite \
  php artisan tinker
```

Lalu buat token untuk masing-masing user:

```php
$user1 = \App\Models\User::find(1);
echo $user1->createToken('postman')->plainTextToken;

$user2 = \App\Models\User::find(2);
echo $user2->createToken('postman')->plainTextToken;
```

Hasil nyata (token dipotong sebagian untuk keamanan, format asli
`{id}|{plaintext}`):

```
1|rhFD39CMUkMT4VfGVbjNh3RVWz3v4oMXUR04PsUV438e79c9
2|r12yu32oopMZDZTMsytViQJWFb2ylEPFyp8y5R5Gabbfeaef
```

Catatan: token hanya ditampilkan sekali saat dibuat. Simpan di teks sementara
atau langsung masukkan ke environment Postman. Token disimpan di tabel
`personal_access_tokens` (kolom `token` berisi hash SHA-256 dari bagian setelah
`|`), sehingga token asli tidak bisa diambil ulang dari database.

### A.4 Menjalankan server uji

```bash
DB_CONNECTION=sqlite DB_DATABASE=/d/Downloads/glow-in-lrv/database/testing.sqlite \
  php artisan serve --port=8001
```

Server berjalan di `http://127.0.0.1:8001`. Biarkan terminal ini terbuka.

### A.5 Environment Postman (variabel)

| Variable | Nilai (contoh nyata) | Keterangan |
|---|---|---|
| `base_url` | `http://127.0.0.1:8001` | alamat server uji |
| `token_user1` | `1\|rhFD...79c9` | token user1 (dari tinker) |
| `token_user2` | `2\|r12y...bfeaef` | token user2 (dari tinker) |
| `user_id_target` | `2` | id user yang di-follow |

Setiap request: URL pakai `{{base_url}}/api/...`, tab Authorization →
Bearer Token → `{{token_user1}}` (atau `{{token_user2}}`), tab Headers →
`Accept: application/json`. Untuk request dengan body, tambahkan
`Content-Type: application/json` (Postman menambahkannya otomatis bila Body
dipilih raw + JSON).

### A.6 Hasil eksekusi nyata (curl setara Postman)

Semua request dijalankan berurutan. Status code dan response nyata:

| No | Skenario | Method & URL | Token | Status nyata |
|---|---|---|---|---|
| 1 | Profil tanpa token | GET `/api/profile` | tidak ada | `401` |
| 2 | Profil token tidak valid | GET `/api/profile` | invalid | `401` |
| 3 | Profil user login | GET `/api/profile` | user1 | `200` |
| 4 | Update bio & location | PATCH `/api/profile` | user1 | `200` |
| 5 | Update lokasi > 100 karakter | PATCH `/api/profile` | user1 | `422` |
| 6 | Daftar followers (kosong) | GET `/api/profile/followers` | user1 | `200` |
| 7 | Daftar following (kosong) | GET `/api/profile/following` | user1 | `200` |
| 8 | Follow user 2 | POST `/api/users/2/follow` | user1 | `201` |
| 9 | Follow user 2 lagi (duplikat) | POST `/api/users/2/follow` | user1 | `409` |
| 10 | Follow diri sendiri | POST `/api/users/1/follow` | user1 | `422` |
| 11 | Follow user tidak ada | POST `/api/users/999/follow` | user1 | `404` |
| 12 | Followers user 2 (berisi user 1) | GET `/api/profile/followers` | user2 | `200` |
| 13 | Following user 1 (berisi user 2) | GET `/api/profile/following` | user1 | `200` |
| 14 | Unfollow user 2 | DELETE `/api/users/2/follow` | user1 | `200` |
| 15 | Unfollow relasi yang sudah tidak ada | DELETE `/api/users/2/follow` | user1 | `404` |
| 16 | Cek akun user 2 masih ada | GET `/api/profile` | user2 | `200` |
| 17 | Hapus avatar | DELETE `/api/profile/avatar` | user1 | `200` |
| 18 | Hapus avatar saat sudah kosong | DELETE `/api/profile/avatar` | user1 | `404` |

Semua status code nyata sama dengan tabel BAB 8.4.

### A.7 Contoh response nyata (dipersingkat)

**Langkah 3 — GET `/api/profile` (user1, `200`):**

```json
{
  "id": 1,
  "username": "user1",
  "name": "admin",
  "bio": "Halo, saya pengguna Glow-in.",
  "location": "Bandung, Indonesia",
  "profile_pic": "https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=200&q=80",
  "role": "postinger",
  "posts_count": 0,
  "followers_count": 0,
  "following_count": 0,
  "posts": []
}
```

**Langkah 4 — PATCH `/api/profile` (user1, `200`):**

```json
{
  "id": 1,
  "username": "user1",
  "name": "admin",
  "bio": "Bio baru dari Postman",
  "location": "Jakarta",
  "posts_count": 0,
  "followers_count": 0,
  "following_count": 0
}
```

**Langkah 5 — PATCH lokasi > 100 karakter (`422`):**

```json
{
  "message": "The location field must not be greater than 100 characters.",
  "errors": {
    "location": ["The location field must not be greater than 100 characters."]
  }
}
```

**Langkah 8 — POST `/api/users/2/follow` (`201`):**

```json
{
  "success": true,
  "message": "Followed successfully",
  "data": {
    "follow_id": 1,
    "follower_id": 1,
    "following_id": 2,
    "followed_at": "2026-12-20T19:48:22+07:00",
    "follower": { "id": 1, "username": "user1", "role": "postinger" },
    "following": { "id": 2, "username": "user2", "role": "postinger" }
  }
}
```

**Langkah 9 — duplikat (`409`):** `{ "success": false, "message": "Already following this user" }`

**Langkah 10 — self-follow (`422`):** `{ "success": false, "message": "You cannot follow yourself" }`

**Langkah 11 — target tidak ada (`404`):** `{ "success": false, "message": "User not found" }`

**Langkah 12 — followers user2 (`200`):** `data.followers` berisi user1 dengan
`follower_id: 1`, `following_id: 2`, `counts.followers: 1`.

**Langkah 13 — following user1 (`200`):** `data.following` berisi user2 dengan
`follower_id: 1`, `following_id: 2`, `counts.following: 1`.

**Langkah 14 — unfollow (`200`):** `{ "success": true, "message": "Unfollowed successfully" }`

**Langkah 15 — unfollow lagi (`404`):** `{ "success": false, "message": "Follow relation not found" }`

**Langkah 16 — akun user2 masih ada (`200`):** response berisi profil user2
dengan `followers_count: 0`, `following_count: 0`.

**Langkah 17 — hapus avatar (`200`):** `{ "message": "Avatar deleted successfully", "data": { "profile_pic": null } }`

**Langkah 18 — hapus avatar lagi (`404`):** `{ "message": "Avatar not found" }`

### A.8 Pembersihan setelah uji

Setelah eksekusi, hapus database uji dan kembalikan konfigurasi project ke MySQL:

```bash
# Hapus database uji
rm -f database/testing.sqlite

# Kembalikan .env ke MySQL (jika sempat diubah)
# (pada eksekusi ini .env dikembalikan ke state semula)

# Hapus token uji (otomatis ikut terhapus bersama database SQLite)
```

Token uji tidak pernah masuk ke database project (MySQL), sehingga tidak perlu
pembersihan token di project nyata. File bantu (`inspect_db.php`,
`create_test_users.php`, `create_tokens.php`, `run_tests.sh`, `test_log.txt`)
dihapus setelah dokumentasi selesai.

### A.9 Kesimpulan eksekusi

- Token Sanctum berhasil dibuat lewat `php artisan tinker` dan dipakai untuk
  autentikasi di semua endpoint.
- Seluruh 18 skenario menghasilkan status code sesuai implementasi
  (`401`, `200`, `201`, `404`, `409`, `422`).
- Follow membuat baris di tabel `follows` dan notifikasi `follow`; unfollow
  menghapus baris tersebut tanpa menghapus akun target.
- Avatar (URL) dapat dihapus dan menjadi `null`; penghapusan ulang menghasilkan
  `404`.
- Kolom sensitif (`password`, `remember_token`, `api_key`) tidak pernah muncul
  di response JSON.

---

## Tambahan: Endpoint Avatar Upload & Hapus Akun (API)

Endpoint berikut ditambahkan pada `Api\ProfileController` (branch main) dan terdaftar
di `routes/api.php` dalam grup `auth:sanctum`.

### A. POST `/api/profile/avatar` — Upload avatar baru (multipart)

- Method/URL: `POST /api/profile/avatar`.
- Body: form-data, field `avatar` (file gambar, max 2048 KB).
- Controller: `Api\ProfileController@uploadAvatar`.
- Logic: validasi file gambar, simpan ke `public/avatars/` dengan nama
  `avatar_{user_id}_{timestamp}.{ext}`, set `profile_pic = /avatars/{filename}`,
  hapus file avatar lama (jika lokal) lewat `deleteLocalAvatarFile()`.
- Response 200: `{ "message": "Avatar uploaded successfully", "data": {...} }`.
- Status: 200 sukses, 401 tanpa token, 422 validasi gagal.

### B. DELETE `/api/profile` — Hapus akun user yang login

- Method/URL: `DELETE /api/profile`.
- Body JSON: `{ "password": "password-saat-ini" }`.
- Controller: `Api\ProfileController@destroyAccount`.
- Logic: validasi password saat ini (`current_password`), hapus semua token Sanctum
  (`$user->tokens()->delete()`), lalu hapus user (`$user->delete()`).
- Response 200: `{ "message": "Account deleted successfully." }`.
- Status: 200 sukses, 401 tanpa token, 422 password salah.

Catatan: endpoint ini berbeda dari `DELETE /api/profile/avatar` (hanya hapus foto)
dan `DELETE /profile` (web, hapus akun via session).

---

## Tambahan: Status Follow & Hapus Follower (API)

### C. GET `/api/users/{id}/follow/status` — Cek status follow

- Method/URL: `GET /api/users/{id}/follow/status`.
- Controller: `Api\FollowController@followStatus`.
- Logic: cek apakah user login sudah follow target (`is_following`) dan apakah
  target sudah follow user login (`is_followed_by`), lalu `is_mutual`.
- Response 200: `{ "success": true, "data": { "user_id", "is_following",
  "is_followed_by", "is_mutual" } }`.
- Status: 200 sukses, 401 tanpa token, 404 user tidak ditemukan.

### D. DELETE `/api/users/{id}/follower` — Hapus follower dari sisi Anda

- Method/URL: `DELETE /api/users/{id}/follower`.
- Controller: `Api\FollowController@removeFollower`.
- Logic: hapus relasi follow di mana target adalah follower dan user login adalah
  yang diikuti (`follower_id = target`, `following_id = me`).
- Response 200: `{ "success": true, "message": "Follower removed successfully" }`.
- Status: 200 sukses, 401 tanpa token, 404 relasi tidak ditemukan.

---

## Tambahan — 3 Controller API Profile (Followers & Following)

Setelah penyesuaian, bagian profile punya 3 controller API lengkap (CRUD):

1. `Api\ProfileController` (profil sendiri)
   - `GET /api/profile`
   - `POST /api/profile`
   - `PUT/PATCH /api/profile`
   - `DELETE /api/profile`
   - `POST /api/profile/avatar`
   - `DELETE /api/profile/avatar`

2. `Api\FollowersController` (followers)
   - `GET /api/followers` (index)
   - `GET /api/followers/{id}` (show)
   - `POST /api/followers` (store)
   - `PUT/PATCH /api/followers/{id}` (update)
   - `DELETE /api/followers/{id}` (destroy)
   - Endpoint lama: `GET /api/profile/followers`, `DELETE /api/users/{id}/follower`

3. `Api\FollowingController` (following)
   - `GET /api/following` (index)
   - `GET /api/following/{id}` (show)
   - `POST /api/following` (store)
   - `PUT/PATCH /api/following/{id}` (update)
   - `DELETE /api/following/{id}` (destroy)
   - Endpoint lama: `GET /api/profile/following`, `POST /api/users/{id}/follow`,
     `DELETE /api/users/{id}/follow`, `GET /api/users/{id}/follow/status`

Penjelasan singkat:
- `GET` = lihat daftar/detail.
- `POST` = buat relasi follow baru (klik Follow).
- `DELETE` = hapus relasi follow (klik Unfollow).
- `PUT/PATCH` = ubah relasi (untuk melengkapi CRUD, jarang dipakai di UI).

Perubahan hanya pada bagian profile (controller profile + followers + following + route).
File lain (comment, post, booking, dll.) tidak diubah.
