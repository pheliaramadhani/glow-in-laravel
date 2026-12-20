# Catatan API — Profile User

Catatan khusus endpoint **Profile User** (`App\Http\Controllers\Api\ProfileController`)
untuk tes manual di Postman dan persiapan responsi.

- File controller: `app/Http/Controllers/Api/ProfileController.php`
- File route: `routes/api.php`
- Semua endpoint di bawah wajib login (middleware `auth:sanctum`).
- `{id}` pada URL di bawah adalah **id user** (bukan id baris `profiles`).

## 1. Daftar lengkap endpoint

| Method | URL | Fungsi | Route name / method controller |
|---|---|---|---|
| GET | `/api/profile` | Profil user yang sedang login (+ relasi `posts`, hitungan posts/followers/following) | `ProfileController@show` |
| POST | `/api/profile` | Buat / isi profil baru untuk user yang sedang login | `ProfileController@store` |
| PUT atau PATCH | `/api/profile` | Update profil user yang sedang login (route lama, tetap dipertahankan) | `ProfileController@update` |
| GET | `/api/profile/{id}` | Detail user + relasi profile-nya berdasarkan id user | `ProfileController@showById` |
| PUT atau PATCH | `/api/profile/{id}` | Update profil user berdasarkan id (hanya pemiliknya) | `ProfileController@updateById` |
| DELETE | `/api/profile/{id}` | Hapus data profil user dengan menghapus akun user (hanya pemiliknya) | `ProfileController@destroy` |
| GET | `/api/users/{username}` | Profil publik user lain berdasarkan username (route lama, tetap dipertahankan) | `ProfileController@showUser` |

Di `routes/api.php`, update didaftarkan dengan satu baris yang menangani dua method sekaligus:

```php
Route::match(['put', 'patch'], '/profile/{id}', [ProfileController::class, 'updateById']);
```

Semua field validasi memakai rule `sometimes`. Artinya field **boleh tidak dikirim**.
Kalau field tidak dikirim, field itu tidak diubah. Karena itu PUT dan PATCH sama-sama
bisa dipakai untuk full update maupun partial update (mengisi sebagian field saja).

## 2. Headers wajib di Postman

Pasang header ini di tab **Headers** (atau tab **Authorization** untuk Bearer Token):

```
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token-sanctum>
```

Cara pakai Bearer Token (Sanctum):

1. User harus punya token dulu. Token dibuat dari aplikasi, misalnya lewat tinker:

   ```bash
   php artisan tinker
   ```

   ```php
   $user = \App\Models\User::find(1);
   $token = $user->createToken('postman')->plainTextToken;
   echo $token;
   ```

   Model `User` sudah memakai trait `HasApiTokens` dari Sanctum dan tabel
   `personal_access_tokens` sudah ada migrasinya, jadi cara di atas langsung bisa jalan
   asal `.env` dan database sudah siap.

2. Di Postman, buka tab **Authorization**, pilih tipe **Bearer Token**, lalu paste tokennya.
   Postman akan mengirim header `Authorization: Bearer <token>` secara otomatis.
   Kalau diisi manual lewat tab Headers, tulis persis `Bearer ` lalu tokennya.

3. Setiap request ke endpoint profile harus membawa token ini. Tanpa token, atau token
   sudah dihapus/kedaluwarsa, server membalas **401 Unauthenticated**.

4. Khusus `DELETE /api/profile/{id}`: setelah akun terhapus, semua token milik user itu
   ikut dihapus oleh controller (`$user->tokens()->delete()`), jadi token lama tidak bisa
   dipakai lagi.

## 3. Field yang ada (dari migration dan model)

Tabel `users` (field yang bisa diubah lewat API ini):

| Field | Tipe / batas | Keterangan |
|---|---|---|
| `name` | string, maks 255 | wajib diisi kalau dikirim (`sometimes` + `required`) |
| `username` | string, maks 50, unik | tidak boleh sama dengan username user lain |
| `email` | string, maks 255, unik, format email | tidak boleh sama dengan email user lain |

Tabel `profiles` (relasi 1:1 dengan user, `user_id` unik):

| Field | Tipe / batas | Keterangan |
|---|---|---|
| `bio` | text, nullable | boleh null / kosong |
| `location` | string, maks 100, nullable | boleh null / kosong |
| `profile_pic` | string, maks 255, nullable | URL gambar profil (bukan upload file) |
| `header_pic` | string, maks 255, nullable | URL gambar header (bukan upload file) |

Catatan penting untuk responsi: model `User::booted()` sudah membuat baris `profiles`
kosong secara otomatis setiap user baru dibuat. Karena itu `POST /api/profile` memakai
`updateOrCreate()`: kalau baris profil benar-benar baru dibuat balasannya **201**,
kalau hanya mengisi baris auto-create yang sudah ada balasannya **200**.

Kolom `password` dan `remember_token` tidak pernah ikut di response karena sudah
didaftarkan di `#[Hidden]` pada model `User`.

## 4. Contoh JSON Request Body

### 4a. Create — `POST /api/profile`

```json
{
    "name": "Budi Santoso",
    "bio": "Suka fotografi dan kopi",
    "location": "Jakarta, Indonesia",
    "profile_pic": "https://contoh.com/avatar-budi.jpg",
    "header_pic": "https://contoh.com/header-budi.jpg"
}
```

Semua field bersifat `sometimes`, jadi body kecil seperti ini juga sah:

```json
{
    "bio": "Halo, ini bio baru saya",
    "location": "Bandung"
}
```

### 4b. Update penuh — `PUT /api/profile/{id}`

```json
{
    "name": "Budi Santoso",
    "username": "budi-santoso",
    "email": "budi@example.com",
    "bio": "Suka fotografi dan kopi",
    "location": "Jakarta, Indonesia",
    "profile_pic": "https://contoh.com/avatar-budi.jpg",
    "header_pic": "https://contoh.com/header-budi.jpg"
}
```

### 4c. Update sebagian — `PATCH /api/profile/{id}`

Boleh kirim satu field saja. Field lain tidak berubah:

```json
{
    "bio": "Bio ini saja yang diubah"
}
```

Atau:

```json
{
    "location": "Surabaya, Jawa Timur"
}
```

Atau hanya ganti nama:

```json
{
    "name": "Budi Baru"
}
```

`PUT /api/profile` dan `PATCH /api/profile` (tanpa `{id}`) menerima body yang sama persis,
dan selalu berlaku untuk user yang sedang login.

### 4d. Delete — `DELETE /api/profile/{id}`

Tidak perlu body. Request dikirim kosong, cukup header di bagian 2.
Contoh: `DELETE /api/profile/1` menghapus profil (dan akun) user dengan id 1,
asal token yang dipakai memang milik user id 1.

## 5. Contoh JSON Response

### 5a. Sukses — GET profile (200)

```json
{
    "status": "success",
    "data": {
        "id": 1,
        "name": "Budi Santoso",
        "username": "budi-santoso",
        "email": "budi@example.com",
        "email_verified_at": null,
        "created_at": "2026-12-14T00:00:00.000000Z",
        "updated_at": "2026-12-14T00:00:00.000000Z",
        "bio": "Suka fotografi dan kopi",
        "location": "Jakarta, Indonesia",
        "profile_pic": "https://contoh.com/avatar-budi.jpg",
        "header_pic": "https://contoh.com/header-budi.jpg",
        "profile": {
            "id": 1,
            "user_id": 1,
            "bio": "Suka fotografi dan kopi",
            "location": "Jakarta, Indonesia",
            "profile_pic": "https://contoh.com/avatar-budi.jpg",
            "header_pic": "https://contoh.com/header-budi.jpg",
            "created_at": "2026-12-14T00:00:00.000000Z",
            "updated_at": "2026-12-14T00:00:00.000000Z"
        },
        "posts_count": 3,
        "followers_count": 10,
        "following_count": 5
    }
}
```

Field `bio`, `location`, `profile_pic`, `header_pic` di level atas adalah salinan dari
relasi `profile` (model `User` memakai `$appends` + accessor), jadi isinya sama dengan
objek `profile`. Khusus `GET /api/profile` (punya sendiri) dan `GET /api/users/{username}`,
data juga memuat relasi `posts`. `GET /api/profile/{id}` tidak memuat `posts`.

### 5b. Sukses — POST profile (201 bila baru, 200 bila sudah ada)

```json
{
    "status": "success",
    "message": "Profile created successfully",
    "data": { }
}
```

Isi `data` sama bentuknya dengan contoh 5a. Kalau baris profil sudah ada sejak user dibuat
(jadi POST hanya mengisinya), `message` menjadi `"Profile filled successfully"` dan statusnya **200**.

### 5c. Sukses — PUT / PATCH profile (200)

```json
{
    "status": "success",
    "message": "Profile updated successfully",
    "data": { }
}
```

Isi `data` sama bentuknya dengan contoh 5a.

### 5d. Sukses — DELETE profile (200)

```json
{
    "status": "success",
    "message": "Profile deleted successfully"
}
```

### 5e. Gagal — 404 tidak ditemukan

Terjadi saat `{id}` tidak ada di tabel `users` (GET/PUT/PATCH/DELETE by id):

```json
{
    "status": "error",
    "message": "User not found"
}
```

### 5f. Gagal — 403 bukan pemiliknya

Terjadi saat user yang login mencoba mengupdate/menghapus profil milik user lain:

```json
{
    "status": "error",
    "message": "Unauthorized"
}
```

### 5g. Gagal — 422 validasi gagal

Contoh: `location` lebih dari 100 karakter, `username` sudah dipakai user lain,
atau format `email` salah. Bentuk balasannya standar Laravel:

```json
{
    "message": "The location field must not be greater than 100 characters.",
    "errors": {
        "location": [
            "The location field must not be greater than 100 characters."
        ]
    }
}
```

### 5h. Gagal — 401 belum login / token tidak valid

Dijawab oleh middleware `auth:sanctum` sebelum controller jalan, bentuk standar Laravel:

```json
{
    "message": "Unauthenticated."
}
```

## 6. Alur kode (untuk persiapan responsi)

1. **Masuk lewat middleware dulu.** Semua route profile ada di dalam
   `Route::middleware('auth:sanctum')`. Tanpa token yang valid, request berhenti di
   status 401 dan controller tidak pernah dijalankan.

2. **Read.** `show()` mengambil `$request->user()` (user dari token).
   `showById($id)` mencari user dengan `User::find($id)`; kalau tidak ketemu, controller
   membalas 404 manual lewat helper `notFound()`. Keduanya menyusun data lewat
   `profilePayload()`: memuat ulang user (`fresh()`), menambah hitungan
   posts/followers/following (`loadCount`), dan memuat relasi `profile`.
   Relasi `profile` selalu ikut karena model `User` punya `protected $with = ['profile']`.

3. **Create.** `store()` memvalidasi gabungan rule user (`userUpdateRules()`) dan rule
   profile (`profileRules()`), lalu memanggil `applyProfileUpdate()`.
   Di dalamnya, field users diisi ke model `User` (`fill` + `save`, dan
   `email_verified_at` direset hanya kalau email berubah), sedangkan field profiles
   disimpan lewat `$user->profile()->updateOrCreate([], ...)`.
   Karena `User::booted()` sudah membuat baris profil kosong saat user dibuat,
   `wasRecentlyCreated` hampir selalu false, jadi balasannya 200 ("Profile filled");
   status 201 hanya keluar bila baris profil benar-benar belum ada.

4. **Update.** `update()` (punya sendiri) dan `updateById($id)` memakai kode yang sama:
   cek user ada (404), khusus `updateById` cek juga pemiliknya (403 kalau id token
   berbeda), validasi dengan `sometimes`, lalu `applyProfileUpdate()`.
   Karena semua rule memakai `sometimes`, PATCH dengan satu field sah, dan PUT juga
   boleh dikirim sebagian — tidak ada field yang wajib lengkap.
   `username` dan `email` memakai `Rule::unique(...)->ignore($id)` supaya nilai lama
   milik sendiri tetap lolos, tapi nilai milik user lain ditolak (422).

5. **Delete.** `destroy($id)` mengecek user ada (404) dan pemiliknya (403), lalu menghapus
   semua token Sanctum milik user itu dan menghapus akun usernya (`$user->delete()`).
   Baris `profiles` ikut hilang karena foreign key-nya `cascadeOnDelete` di migration.
   Sengaja tidak hanya menghapus baris `profiles`, karena relasi 1:1 akan membuat profil
   tampak hilang lalu dibuat ulang oleh `updateOrCreate()` berikutnya.

6. **Format response.** Semua aksi sukses membalas JSON berbentuk
   `{ "status": "success", "message": "...", "data": ... }` (message tidak ada pada GET)
   dengan status 200, khusus create baru 201. Error 403/404 memakai bentuk
   `{ "status": "error", "message": "..." }`. Error 422 datang dari validator Laravel
   (`$request->validate(...)` melempar `ValidationException` yang otomatis diubah
   Laravel menjadi JSON bila header `Accept: application/json` dipasang).

## 7. Relasi Follow — Followers & Following (Fitur 2)

File: `app/Http/Controllers/Api/FollowController.php`, model `app/Models/Follow.php`,
route di `routes/api.php` (semua di dalam `auth:sanctum`, header sama seperti Bagian 2).

Kolom `follows` sesuai migration existing `2026_11_18_000000_create_follows_table.php`:
`id`, `follower_id` (pengikut, FK ke `users`), `following_id` (yang diikuti, FK ke `users`),
`created_at`, `updated_at`, unik untuk pasangan `(follower_id, following_id)`.
**Perhatian — tidak ada migration baru dan tidak ada kolom buatan** untuk Fitur 2:
`status`, `is_muted`, atau kolom tambahan lain **tidak dibuat**, sesuai struktur asli
tabel. Karena itu update hanya bisa mengubah `following_id` (satu-satunya kolom bisnis
yang tersedia selain `id` dan timestamps). Jangan jalankan `php artisan migrate` khusus
untuk fitur ini; tabel `follows` sudah dibuat oleh migration existing.

Format JSON disamakan di semua endpoint follow:

- Wrapper sukses: `{ "success": true, "message": "...", "data": ... }`.
  Gagal: `{ "success": false, "message": "..." }` (422 dari validator memakai bentuk standar Laravel).
- Setiap item user di `followers` maupun `following` selalu urutan/nama field yang sama:
  `id`, `name`, `username`, `role`, `avatar`, `bio`, `follow_id`, `followed_at`
  (ditambah `follower_id` dan `following_id` di daftar).
  `follow_id` = id baris `follows`, `followed_at` = `follows.created_at`.
  Catatan: tabel `users` tidak punya kolom `role`/`avatar` — `role` selalu `null`
  dan `avatar` diambil dari `profiles.profile_pic`. `bio` dari `profiles.bio`.
- `ProfileController` tidak mengembalikan daftar followers/following, hanya
  `followers_count`/`following_count` di payload profile (Bagian 5a). Daftar resminya
  lewat endpoint di bagian ini, dengan format item di atas.

### 7a. Daftar endpoint Follow

| Method | URL | Fungsi | Status sukses |
|---|---|---|---|
| GET | `/api/follows` | followers + following user login (atau `?user_id=1`, `?type=followers\|following\|all`) | 200 |
| GET | `/api/followers` | daftar followers user login (atau `?user_id=1`) | 200 |
| GET | `/api/following` | daftar following user login (atau `?user_id=1`) | 200 |
| GET | `/api/follows/{id}` | detail satu relasi follow (id baris `follows`) | 200 |
| POST | `/api/follows` | follow user lain | 201 |
| PUT atau PATCH | `/api/follows/{id}` | update `following_id` milik sendiri (`sometimes`, hanya kolom yang ada) | 200 |
| DELETE | `/api/follows/{id}` | unfollow — hapus relasi milik sendiri | 200 |

Status gagal yang berlaku untuk endpoint di atas: **401** belum login/token tidak valid,
**403** mencoba mengubah/menghapus relasi milik orang lain, **404** relasi tidak ditemukan,
**422** validasi gagal (follow diri sendiri, duplikat, `following_id` tidak ada di `users`).

### 7b. Contoh request body

POST `/api/follows` — body hanya `following_id`. `follower_id` tidak boleh dikirim
karena selalu diambil dari user yang login (token):

```json
{
    "following_id": 2
}
```

PUT `/api/follows/7` (penuh) / PATCH `/api/follows/7` (sebagian saja juga boleh,
rule `sometimes`):

```json
{
    "following_id": 3
}
```

Catatan update: hanya `following_id` yang bisa diubah karena hanya itu satu-satunya
kolom bisnis di tabel `follows`. Kolom `status`, `is_muted`, atau kolom buatan lain
**tidak ada** dan tidak boleh ditambah lewat migration baru. PATCH sebagian contohnya
cukup `{ "following_id": 3 }`. DELETE tidak perlu body:

```
DELETE /api/follows/7
Headers: Accept: application/json, Authorization: Bearer <token-sanctum>
```

### 7c. Contoh response sukses

GET `/api/followers` (200) — `following` memakai struktur item yang persis sama:

```json
{
    "success": true,
    "message": "Followers retrieved successfully",
    "data": {
        "followers": [
            {
                "id": 2,
                "name": "Sari Dewi",
                "username": "sari-dewi",
                "role": null,
                "avatar": "https://contoh.com/avatar-sari.jpg",
                "bio": "Pecinta buku",
                "follow_id": 7,
                "followed_at": "2026-12-14T01:00:00+07:00",
                "follower_id": 2,
                "following_id": 1
            }
        ],
        "counts": { "followers": 1 }
    }
}
```

GET `/api/follows` (200): `data` berisi `followers`, `following`, dan
`counts: { followers, following }` — kecuali bila `?type=followers`/`following`,
hanya key itu yang dikembalikan. POST (201) / PUT|PATCH (200) `data`-nya detail relasi:

```json
{
    "success": true,
    "message": "Followed successfully",
    "data": {
        "follow_id": 7,
        "follower_id": 1,
        "following_id": 2,
        "followed_at": "2026-12-14T01:00:00+07:00",
        "created_at": "2026-12-14T01:00:00+07:00",
        "updated_at": "2026-12-14T01:00:00+07:00",
        "follower": {
            "id": 1, "name": "Budi Santoso", "username": "budi-santoso",
            "role": null, "avatar": "https://contoh.com/avatar-budi.jpg",
            "bio": "Suka fotografi dan kopi", "follow_id": 7,
            "followed_at": "2026-12-14T01:00:00+07:00"
        },
        "following": {
            "id": 2, "name": "Sari Dewi", "username": "sari-dewi",
            "role": null, "avatar": "https://contoh.com/avatar-sari.jpg",
            "bio": "Pecinta buku", "follow_id": 7,
            "followed_at": "2026-12-14T01:00:00+07:00"
        }
    }
}
```

DELETE (200): `{ "success": true, "message": "Unfollowed successfully" }`.

### 7d. Contoh response gagal

404 relasi tidak ada: `{ "success": false, "message": "Follow relation not found" }`
403 bukan milik sendiri: `{ "success": false, "message": "Unauthorized" }`
422 (follow diri sendiri, duplikat, `following_id` tidak ada di users): bentuk standar Laravel:

```json
{
    "message": "The following id field must be a valid ...",
    "errors": { "following_id": ["..."] }
}
```

### 7e. Alur kode Follow (responsi)

1. Semua route di dalam `auth:sanctum`; `{id}` adalah id baris `follows`.
2. `index/followers/following`: pemilik = user dari token, atau user `?user_id=` bila dikirim
   (divalidasi `exists:users,id`). Daftar diambil dari tabel `follows` langsung lewat model
   `Follow` (`where following_id = pemilik` untuk followers, sebaliknya untuk following),
   diurutkan terbaru, lalu dipetakan satu per satu lewat `userItem()` — satu-satunya tempat
   format item dibuat, jadi followers/following/detail tidak bisa beda bentuk.
3. `store`: `follower_id` selalu user login (tidak bisa dikirim orang lain). Validasi melarang
   follow diri sendiri (`Rule::notIn([id sendiri])`), user tujuan tidak ada, dan duplikat
   pasangan yang sama (`Rule::unique('follows','following_id')->where('follower_id', ...)`),
   selaras dengan unique index migration. Sukses 201.
4. `update`: hanya follower pemilik relasi (403 bila bukan), semua field `sometimes`
   (PATCH sebagian boleh), aturan duplikat diabaikan untuk baris ini sendiri
   (`->ignore($id)`). Field yang boleh diupdate hanya `following_id` karena hanya itu
   kolom bisnis di tabel `follows` — tidak ada `status`, `is_muted`, atau kolom buatan.
   `destroy` memakai cek pemilik yang sama lalu menghapus baris (unfollow).

**Integrasi tampilan (halaman profil web):** angka Followers/Following di halaman profil
sudah dari database (`followers_count`/`following_count`). Klik angka tersebut membuka
modal berisi daftar followers/following dari relasi Eloquent yang sama sumbernya dengan
API (bukan dummy). Status tombol Follow/Followed berdasarkan daftar `following` milik
user yang sedang login. Klik **Followed** selalu minta konfirmasi dulu, lalu unfollow;
angka statistik diperbarui tanpa reload; tombol dinonaktifkan selama request berjalan
dan muncul pesan sukses/gagal. Di browser web tidak ada Bearer token Sanctum, jadi
tombol di modal memakai route web existing `profile.follow`/`profile.unfollow`
(session auth) yang menulis ke tabel `follows` yang sama dengan API — bukan data dummy.

### 7f. Catatan pengujian Fitur 2 (untuk Postman)

Urutan tes yang disarankan:

1. Siapkan environment dulu: `composer install`, buat `.env`, lalu jalankan **hanya
   migration existing** yang belum dijalankan (jangan buat migration baru, jangan
   jalankan migrate khusus untuk Fitur 2).
2. Buat token: `php artisan tinker` → `$user->createToken('postman')->plainTextToken`,
   pasang header `Accept: application/json` dan `Authorization: Bearer <token>`
   (detail header ada di Bagian 2).
3. `POST /api/follows` dengan `{ "following_id": 2 }` → harus balas **201**.
   Kirim lagi data yang sama → **422** (duplikat). Follow diri sendiri → **422**.
4. `GET /api/follows`, `/api/followers`, `/api/following`, `/api/follows/{id}` → **200**.
5. `PUT`/`PATCH /api/follows/{id}` ubah `following_id` → **200**. Ubah relasi milik
   orang lain → **403**. Id tidak ada → **404**.
6. `DELETE /api/follows/{id}` → **200**, lalu kirim lagi → **404**.
7. Buka halaman profil di browser: klik angka Followers/Following, coba Follow,
   klik Followed (minta konfirmasi), pastikan jumlah berubah tanpa reload
   dan status sesuai akun yang login.

## 8. Laporan akhir Fitur 2 — Follow

### 8a. File yang dibuat

- `app/Http/Controllers/Api/FollowController.php` — controller REST Follow (belum commit).
- `app/Models/Follow.php` — model dengan `fillable` hanya `follower_id`, `following_id`
  dan relasi `follower()` / `following()`.
- `CATATAN_API_PROFILE.md` Bagian 7 dan 8 — dokumentasi endpoint Follow.

### 8b. File yang diubah

- `routes/api.php` — tambah route follows/followers/following di grup `auth:sanctum`;
  route Profile tidak diubah.
- `resources/views/profile/show.blade.php` — angka Followers/Following jadi tombol
  pembuka modal; tambah modal dan JavaScript Follow/Unfollow.
- `public/assets/CSS/profile.css` — style tombol statistik dan modal Followers/Following.

File yang **tidak** diubah: migration existing, `app/Http/Controllers/Api/ProfileController.php`,
`routes/web.php`, `PostController`, `CommentController`, `ChatController`, dan
Fitur 3 (Admin User / Specialist). File migration baru
`2026_11_18_020000_add_is_muted_and_status_to_follows_table.php` dari pengerjaan sebelumnya
dihapus dan tidak dibuat ulang. Tidak ada `git commit` dan tidak ada `git push`.

### 8c. Fungsi endpoint

| Method | URL | Fungsi | Status sukses |
|---|---|---|---|
| GET | `/api/follows` | followers + following user login (atau `?user_id=`, `?type=followers\|following\|all`) | 200 |
| GET | `/api/followers` | daftar followers | 200 |
| GET | `/api/following` | daftar following | 200 |
| GET | `/api/follows/{id}` | detail satu relasi follow | 200 |
| POST | `/api/follows` | follow user lain (`{ "following_id": 2 }`) | 201 |
| PUT atau PATCH | `/api/follows/{id}` | update `following_id` milik sendiri (`sometimes`) | 200 |
| DELETE | `/api/follows/{id}` | unfollow — hapus relasi milik sendiri | 200 |

PUT/PATCH didaftarkan dengan `Route::match(['put', 'patch'], ...)`.
Satu-satunya kolom bisnis di `follows` adalah `following_id`, jadi hanya itu yang
bisa diupdate. Kolom `status`/`is_muted` tidak dibuat dan tidak ada migration baru.
Semua response memakai wrapper `{ "success": true/false, "message": ..., "data": ... }`;
error 422 memakai bentuk standar Laravel. Item user seragam:
`id`, `name`, `username`, `role`, `avatar`, `bio`, `follow_id`, `followed_at`
(`avatar` = `profiles.profile_pic`, `role` = `null` karena kolom `role` memang
tidak ada di tabel `users`).

### 8d. Alur Follow dan Unfollow

- **Follow:** `POST /api/follows` — `follower_id` selalu user yang login. Validasi
  melarang follow diri sendiri, duplikat, dan `following_id` yang tidak ada (422). Sukses 201.
- **Update:** hanya pemilik relasi yang boleh (403 bila bukan), validasi `sometimes`
  dan `Rule::unique(...)->ignore()` untuk baris sendiri.
- **Unfollow:** `DELETE /api/follows/{id}` — hanya pemilik relasi (403 bila bukan),
  404 bila relasi tidak ditemukan.

### 8e. Integrasi tampilan

Klik angka Followers/Following di halaman profil membuka modal berisi daftar dari
database (relasi `$user->followers` / `$user->following`, bukan dummy; bila kosong
tampil empty state). Tiap item menampilkan avatar, nama, username, dan tombol
Follow/Followed berdasarkan akun yang login. Klik Followed selalu minta konfirmasi
dulu, lalu unfollow. Di daftar Following, akun langsung terhapus dari daftar dan
jumlah statistik diperbarui tanpa reload. Tombol dinonaktifkan selama request
berjalan dan ada pesan sukses/gagal.

Catatan: halaman web memakai login session (bukan Bearer token) dan `routes/web.php`
tidak boleh diubah, jadi tombol di modal memakai route web existing
`profile.follow` / `profile.unfollow` yang menulis ke tabel `follows` yang sama
dengan API.

### 8f. Pengujian yang sudah dilakukan

- `php -l` bersih untuk `FollowController.php`, `Follow.php`, `routes/api.php`,
  `ProfileController.php` (web dan API).
- Pencarian teks: tidak ada referensi `is_muted` / migration lama di kode; hanya
  kalimat penjelasan di dokumen ini bahwa kolom itu tidak dibuat.
- `git status` / `git diff`: tidak ada perubahan pada migration, `routes/web.php`,
  `PostController`, `CommentController`, `ChatController`.
- Tes runtime belum bisa dilakukan: file `.env` tidak ada dan `vendor/autoload.php`
  hilang (`composer` tidak ada di PATH), jadi server/Postman tidak bisa dijalankan.

### 8g. Pengujian yang perlu dilakukan sendiri

Lihat urutan tes di Bagian 7f.
