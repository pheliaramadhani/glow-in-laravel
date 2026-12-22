# Laporan Audit — Glowin (Laravel)

Tanggal audit: 22 Desember 2026  
Branch aktif saat audit: `postingan` (commit `3e903db`)  
Branch terkait: `main` (`75b2a64`), `origin/endpointjaki` (`5227c24`)

## 1. Ringkasan

Project Glowin adalah aplikasi Laravel (PHP 8.5) dengan autentikasi Sanctum,
role `postinger`, `spesialis`, `admin`, dan fitur postingan, komentar, like,
follow, chat, booking jadwal spesialis, serta admin kategori/laporan.

Audit ini mencakup empat bagian pekerjaan:

1. **Profile, Followers & Following** — pekerjaan sendiri (branch baru, berbasis `main`).
2. **Comment** — pekerjaan Rafi.
3. **Postingan** — pekerjaan Alvin (branch `postingan`).
4. **Endpoint Spesialis/Admin/Postinger** — pekerjaan Jaki (branch `endpointjaki`).

Verifikasi yang dijalankan:

- `php -l` seluruh file di `app/` → tanpa error sintaks.
- `php artisan route:list` → 107 route, tanpa method yang hilang.
- `vendor/bin/pest` → 49 test, 175 assertion, semua lulus (SQLite in-memory).
- Smoke test manual (sementara) untuk endpoint API profile, follow, posts, comments,
  likes, categories, notifications → semua lulus, lalu file test sementara dihapus.

## 2. Perbaikan yang dilakukan pada branch `postingan`

### 2.1 Method controller yang hilang (route mereferensikan method yang belum ada)

- `Api\PostController`: ditambah `index()` dan `show()`.
- `NotificationController`: ditambah `index()`, `realtime()`, `page()` (selain `markAllRead`, `markRead`, `destroy`).
- `PostController` (web): ditambah `create()`, `store()`, `listImages()`.

### 2.2 Ketidaksesuaian skema database

- Field `title` dihapus dari `Api\PostController` dan `PostController` (web) karena
  tabel `posts` tidak punya kolom `title`. Diganti dengan dukungan `image` dan
  `is_anonymous`.
- Kolom `reaction_type` ditambahkan ke tabel `likes`:
  - pada migration dasar `2026_12_19_200100_create_glowin_missing_tables.php`,
  - pada migration baru `2026_12_22_020000_add_reaction_type_to_likes_table.php`,
  - manual `ALTER TABLE` pada database lokal (MariaDB 10.4).

### 2.3 Migrasi yang crash pada MariaDB 10.4

`Schema::hasColumn()` memicu query `information_schema.columns` yang crash di
MariaDB 10.4. Migrasi berikut ditulis ulang memakai raw SQL
`ALTER TABLE ... ADD COLUMN IF NOT EXISTS`:

- `2026_12_21_015858_add_payment_deadline_to_bookings_table.php`
- `2026_12_21_160417_add_price_amount_and_timestamps_to_schedules_table.php`

### 2.4 Migrasi duplikat `personal_access_tokens`

- `2026_12_21_014111_create_personal_access_tokens_table.php` dijaga dengan
  `Schema::hasTable()` agar tidak error saat tabel sudah ada (dari migrasi lama
  `2026_11_16_072643`).

### 2.5 Perbaikan keamanan tambahan (audit ini)

- `Api\ChatController::show()` sebelumnya mengembalikan pesan apa pun berdasarkan
  id tanpa cek pemilik. Ditambah pengecekan agar hanya pengirim/penerima yang
  boleh melihat pesan (balas `403` jika bukan).

## 3. Bagian 1 — Profile, Followers & Following (pekerjaan sendiri)

### 3.1 Cakupan

- Web: halaman profil publik, edit profil, followers, following, follow/unfollow.
- API (Sanctum): `GET/PUT/PATCH /api/profile`, `DELETE /api/profile/avatar`,
  `GET /api/profile/followers`, `GET /api/profile/following`,
  `POST/DELETE /api/users/{id}/follow`, `GET /api/users/{id}/follow/status`,
  `DELETE /api/users/{id}/follower`, `GET /api/users/{user:username}`.

### 3.2 File utama

- `app/Http/Controllers/ProfileController.php` (web)
- `app/Http/Controllers/Api/ProfileController.php` (API)
- `app/Http/Controllers/Api/FollowController.php` (API)
- `app/Models/User.php`, `app/Models/Follow.php`
- `resources/views/profile/show.blade.php`, `resources/views/follows/index.blade.php`
- `resources/views/profile/edit.blade.php`
- `routes/web.php`, `routes/api.php`

### 3.3 Catatan audit

- Relasi `followers()`/`following()` di `User` memakai satu tabel `follows`
  dengan arah kolom berbeda (tidak perlu dua tabel).
- `isFollowedBy()` dipakai untuk status follow di halaman profil publik.
- API `followers()`/`following()` saat ini hanya untuk user yang login (sesuai
  route `/profile/followers` dan `/profile/following`). Untuk melihat followers
  user lain via API belum ada route; jika diperlukan, tambahkan route
  `/users/{user:username}/followers`.

### 3.4 Verifikasi

- Test `ProfileTest` (6 test) lulus.
- Test `GlowinBehaviorTest` (follow/unfollow, anonymize) lulus.
- Smoke test API profile/followers/following/follow/unfollow lulus.

## 4. Bagian 2 — Comment (pekerjaan Rafi)

### 4.1 Cakupan

- API: `GET /api/posts/{post}/comments`, `POST /api/posts/{post}/comments`,
  `GET /api/comments/{comment}`, `PUT /api/comments/{comment}`,
  `DELETE /api/comments/{comment}`, plus `GET /api/comments?post_id=`.
- Web: halaman detail post dengan thread komentar (`comments.detail`).

### 4.2 File utama

- `app/Http/Controllers/Api/CommentController.php`
- `app/Models/Comment.php`
- `resources/views/comments/detail.blade.php`
- `tests/Feature/Api/CommentApiTest.php`
- `tests/Feature/CommentFrontendTest.php`

### 4.3 Catatan audit

- `CommentController::index` menyamarkan identitas user anonim (nama/username/
  avatar diganti) untuk viewer yang bukan pemilik komentar.
- `CommentController::store` mengambil `user_id` dari user login (bukan input),
  dan membuat notifikasi `comment` ke pemilik post jika berbeda.
- `update`/`destroy` memeriksa kepemilikan atau role admin.
- Bug yang ditemukan dan diperbaiki: tidak ada bug fungsional; semua test lulus.

### 4.4 Verifikasi

- `CommentApiTest` (7 test) lulus.
- `CommentFrontendTest` (3 test) lulus.

## 5. Bagian 3 — Postingan (pekerjaan Alvin, branch `postingan`)

### 5.1 Cakupan

- Web postinger: buat/edit/hapus post, daftar gambar.
- API (role postinger): `POST/PUT/DELETE /api/posts`, read `GET /api/posts`,
  `GET /api/posts/{post}`.
- Anonim post, kategori, gambar, feed for-you/following.

### 5.2 File utama

- `app/Http/Controllers/PostController.php` (web)
- `app/Http/Controllers/Api/PostController.php` (API)
- `app/Models/Post.php`
- `resources/views/posts/create.blade.php`, `posts/edit.blade.php`
- `resources/views/home.blade.php`, `explore.blade.php`
- `resources/views/partials/feed-scripts.blade.php`

### 5.3 Catatan audit

- Field `title` dihapus karena tidak ada di skema `posts`; diganti `image` dan
  `is_anonymous`.
- `HomeController::index` mendukung feed `following` dan menyembunyikan post
  anonim dari viewer lain.
- `seedDummyPosts()` membuat author `dummy_*` yang disembunyikan dari feed home.
- Endpoint API `update`/`destroy` memeriksa kepemilikan atau role admin.

### 5.4 Verifikasi

- `GlowinBehaviorTest` (anonim, following feed, role middleware) lulus.
- Smoke test API posts (index/show/store/update/destroy) lulus.

## 6. Bagian 4 — Endpoint Spesialis/Admin/Postinger (pekerjaan Jaki, branch `endpointjaki`)

### 6.1 Cakupan

- Spesialis: dashboard, jadwal (CRUD), booking list, accept/reject/complete.
- Postinger: daftar spesialis, booking, pembayaran simulasi, pembatalan.
- Admin: dashboard, laporan, kategori (web + API).
- Chat (web + API), messages, notifications.

### 6.2 File utama

- `app/Http/Controllers/SpecialistController.php`
- `app/Http/Controllers/BookingController.php`
- `app/Http/Controllers/ScheduleController.php`
- `app/Http/Controllers/AdminController.php`
- `app/Http/Controllers/Admin/CategoryController.php`
- `app/Http/Controllers/Api/CategoryController.php`
- `app/Http/Controllers/ChatController.php`, `app/Http/Controllers/Api/ChatController.php`
- `app/Services/BookingPolicy.php`
- `app/Models/Booking.php`, `Schedule.php`, `Message.php`, `Report.php`, `Category.php`, `Specialty.php`
- `resources/views/spesialis/*`, `admin/*`, `bookings/*`, `my-bookings.blade.php`, `schedules/*`, `specialists/*`, `chat/*`

### 6.3 Catatan audit

- `endpointjaki` branch (commit `5227c24`) di-merge ke `main` via PR #1.
- Branch `postingan` (Alvin) bercabang dari sebelum merge tersebut, sehingga
  `postingan` tidak memuat controller `Api\Jaki\*` (Booking/Message/Schedule API).
  Jika fitur API khusus Jaki diperlukan di `postingan`, perlu cherry-pick/merge
  dari `endpointjaki`.
- Booking memakai transaksi DB dan lock; `BookingPolicy::expirePendingBookings()`
  dipanggil di dashboard/schedule/booking list.
- Migrasi schedules/bookings diperbaiki agar tidak crash di MariaDB 10.4
  (lihat 2.3).

### 6.4 Verifikasi

- `BookingFlowTest` (6 test) lulus.
- Smoke test API categories (store/update/destroy oleh admin) lulus.
- Smoke test API notifications lulus.

## 7. Ringkasan verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `php -l` seluruh `app/` | Tanpa error |
| `php artisan route:list` | 107 route, tanpa method hilang |
| `vendor/bin/pest` | 49 test, 175 assertion, semua lulus |
| Smoke API (profile, follow, posts, comments, likes, categories, notifications) | Lulus |

## 8. Item yang belum diuji manual

- Smoke test HTTP penuh dengan token Sanctum pada endpoint Jaki (schedule/booking/chat) di environment lokal.
- Tampilan blade di berbagai ukuran layar (belum diinspeksi visual).
- Migrasi pada database MariaDB produksi (hanya diuji SQLite in-memory + MariaDB lokal).

## 9. Rekomendasi lanjut

1. Jika ingin menyatukan, merge `postingan` ke `main` setelah review, lalu
   cherry-pick perbaikan migrasi.
2. Tambahkan route API untuk followers/following user lain jika diperlukan.
3. Tambahkan test untuk endpoint chat dan booking (saat ini hanya BookingFlowTest).
4. Pertimbangkan optimasi N+1 pada `follows/index.blade.php` (query per baris).

## 10. Alur MVC (Flow) Aplikasi

Route → Middleware (auth/role) → Controller → Model (Eloquent) → Database → Controller mengembalikan View/JSON.

### 10.1 Postingan (web)
- `GET /posts/create` → `PostController@create` (form + kategori + gambar).
- `POST /posts` → `PostController@store` (validasi, simpan `posts`, redirect home).
- `GET /posts/{post}` → `PostController@show` (load post, komentar, likes, samarkan anonim).
- `GET/PUT/DELETE /posts/{post}` → `edit/update/destroy` (cek pemilik atau admin).

### 10.2 Postingan (API, role postinger)
- `GET /api/posts` → `Api\PostController@index` (daftar paginasi).
- `GET /api/posts/{post}` → `show`.
- `POST/PUT/DELETE /api/posts` → `store/update/destroy` (cek pemilik atau admin).

### 10.3 Komentar
- Web: detail post memuat `comments.user`.
- API: `GET/POST /api/posts/{post}/comments` → `Api\CommentController@index/store`.
- `DELETE /api/comments/{comment}` → `destroy` (cek pemilik/admin). Store membuat notifikasi ke pemilik post.

### 10.4 Like/Reaksi (API, role spesialis)
- `POST/PUT/DELETE /api/posts/{post}/like` → `LikeController@store/update/destroy` (buat/ubah/hapus like, buat notifikasi ke pemilik post).

### 10.5 Profile & Follow
- Web: `ProfileController@show` (profil publik, post anonim disembunyikan untuk non-pemilik); `followers()/following()` (daftar via relasi `User`).
- Follow: `ProfileController@follow/unfollow` (attach/detach relasi `following`, buat notifikasi follow).
- API: `Api\ProfileController` dan `Api\FollowController` (Sanctum) untuk profil, followers, following, follow, unfollow, upload avatar, hapus akun.

### 10.6 Booking Jadwal
- Spesialis buat jadwal: `ScheduleController@store` (validasi waktu, cek bentrok).
- Postinger booking: `BookingController@store` (transaksi DB + lock, buat booking pending, jadwal jadi held).
- Spesialis accept/reject/complete; postinger bayar (simulasi) atau batal.
- `BookingPolicy::expirePendingBookings()` membersihkan yang kedaluwarsa.

### 10.7 Chat
- Web: `ChatController` (kontak, pesan, kirim/edit/hapus, hanya kontak yang diikuti/booking terbayar).
- API: `Api\ChatController` (Sanctum).

### 10.8 Admin
- `AdminController` (dashboard, laporan, hapus konten), `Admin\CategoryController` (CRUD kategori web + API).

## 11. Daftar File per Anggota (untuk upload sesuai pengerjaan)

### 11.1 Profile, Followers & Following (pekerjaan sendiri)

Catatan: file-file ini menangani profil publik, edit profil, followers/following, follow/unfollow (web + API) dan dokumentasi endpoint API profile.

- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/Api/ProfileController.php`
- `app/Http/Controllers/Api/FollowController.php`
- `app/Models/User.php`
- `app/Models/Follow.php`
- `resources/views/profile/show.blade.php`
- `resources/views/profile/edit.blade.php`
- `resources/views/follows/index.blade.php`
- `routes/web.php`
- `routes/api.php`
- `tests/Feature/ProfileTest.php`
- `CATATAN_API_PROFILE.md`

### 11.2 Comment (pekerjaan Rafi)

Catatan: file-file ini menangani thread komentar pada post (API) dan halaman detail komentar (web).

- `app/Http/Controllers/Api/CommentController.php`
- `app/Models/Comment.php`
- `resources/views/comments/detail.blade.php`
- `tests/Feature/Api/CommentApiTest.php`
- `tests/Feature/CommentFrontendTest.php`

### 11.3 Postingan (pekerjaan Alvin, branch `postingan`)

Catatan: file-file ini menangani pembuatan/edit/hapus post, feed home/explore, dan API post (role postinger).

- `app/Http/Controllers/PostController.php`
- `app/Http/Controllers/Api/PostController.php`
- `app/Models/Post.php`
- `resources/views/posts/create.blade.php`
- `resources/views/posts/edit.blade.php`
- `resources/views/home.blade.php`
- `resources/views/explore.blade.php`
- `resources/views/partials/feed-scripts.blade.php`
- `app/Http/Controllers/HomeController.php`
- `tests/Feature/GlowinBehaviorTest.php`

### 11.4 Endpoint Spesialis/Admin/Postinger (pekerjaan Jaki, branch `endpointjaki`)

Catatan: file-file ini menangani jadwal, booking, chat, admin kategori/laporan, dan model terkait.

- `app/Http/Controllers/SpecialistController.php`
- `app/Http/Controllers/BookingController.php`
- `app/Http/Controllers/ScheduleController.php`
- `app/Http/Controllers/AdminController.php`
- `app/Http/Controllers/Admin/CategoryController.php`
- `app/Http/Controllers/Api/CategoryController.php`
- `app/Http/Controllers/ChatController.php`
- `app/Http/Controllers/Api/ChatController.php`
- `app/Services/BookingPolicy.php`
- `app/Models/Booking.php`
- `app/Models/Schedule.php`
- `app/Models/Message.php`
- `app/Models/Report.php`
- `app/Models/Category.php`
- `app/Models/Specialty.php`
- `resources/views/spesialis/*`
- `resources/views/admin/*`
- `resources/views/bookings/*`
- `resources/views/my-bookings.blade.php`
- `resources/views/schedules/*`
- `resources/views/specialists/*`
- `resources/views/chat/*`
- `tests/Feature/BookingFlowTest.php`

### 11.5 Perbaikan audit (bersama, di branch `postingan`)

Catatan: file-file ini adalah perbaikan bug controller, migrasi, dan resolusi merge yang dilakukan saat audit.

- `app/Http/Controllers/Api/PostController.php` (index/show)
- `app/Http/Controllers/NotificationController.php` (index/realtime/page)
- `app/Http/Controllers/PostController.php` (create/store/listImages)
- `app/Http/Controllers/Api/ChatController.php` (cek pemilik di show)
- `database/migrations/2026_12_19_200100_create_glowin_missing_tables.php`
- `database/migrations/2026_12_21_014111_create_personal_access_tokens_table.php`
- `database/migrations/2026_12_21_015858_add_payment_deadline_to_bookings_table.php`
- `database/migrations/2026_12_21_160417_add_price_amount_and_timestamps_to_schedules_table.php`
- `database/migrations/2026_12_22_020000_add_reaction_type_to_likes_table.php`
- `routes/api.php` (resolusi merge)

---
Laporan ini dibuat berdasarkan kode aktual pada branch `postingan`. Tidak ada
commit, push, merge, atau perubahan destructive database yang dilakukan selain
perbaikan yang tercantum. Branch aktif tetap `postingan`; file tidak terlacak
(`.postman/`, `postman/`) dipertahankan.
 Tidak ada
commit, push, merge, atau perubahan destructive database yang dilakukan selain
perbaikan yang tercantum. Branch aktif tetap `postingan`; file tidak terlacak
(`.postman/`, `postman/`) dipertahankan.
