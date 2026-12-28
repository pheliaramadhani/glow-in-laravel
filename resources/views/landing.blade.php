{{-- Halaman pembuka Glow-in (publik). Dari sini pengunjung diarahkan ke login / daftar akun. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Glow-in — Berbagi cerita, bertemu spesialis</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/CSS/landing.css') }}">
</head>
<body>
    <header class="landing-nav">
        <a href="{{ route('landing') }}" class="landing-logo">
            <span class="landing-logo-icon"><i class="fa-solid fa-message"></i></span>
            <span>Glow-in</span>
        </a>

        <nav class="landing-nav-links">
            <a href="#fitur">Fitur</a>
            <a href="#tentang">Tentang</a>
        </nav>

        <div class="landing-nav-actions">
            <a href="{{ route('login') }}" class="landing-btn landing-btn-outline">Masuk</a>
            <a href="{{ route('register') }}" class="landing-btn landing-btn-primary">Daftar</a>
        </div>
    </header>

    <main>
        <section class="landing-hero">
            <div class="landing-container landing-hero-inner">
                <div class="landing-hero-text">
                    <span class="landing-badge">Selamat datang di Glow-in</span>
                    <h1>Berbagi cerita, <span class="landing-accent">bertemu spesialis</span> favoritmu.</h1>
                    <p>
                        Tulis postingan, komentar, dan ikuti akun lain di satu tempat.
                        Butuh saran dari ahlinya? Cari spesialis dan buat janji temu dengan mudah.
                    </p>

                    <div class="landing-hero-actions">
                        <a href="{{ route('login') }}" class="landing-btn landing-btn-primary landing-btn-lg">
                            <i class="fa-solid fa-right-to-bracket"></i> Masuk
                        </a>
                        <a href="{{ route('register') }}" class="landing-btn landing-btn-outline landing-btn-lg">Buat akun</a>
                    </div>

                    <p class="landing-hero-note">Belum punya akun? Daftar dulu, lalu masuk pakai username dan password.</p>
                </div>

                <div class="landing-hero-card">
                    <div class="landing-card-post">
                        <div class="landing-card-user">
                            <img src="https://ui-avatars.com/api/?name=Glow-in&background=ff6b00&color=ffffff" alt="Avatar">
                            <div>
                                <strong>@glowin <i class="fa-solid fa-circle-check"></i></strong>
                                <small>Baru saja</small>
                            </div>
                            <span class="landing-card-tag">Perawatan</span>
                        </div>

                        <div class="landing-card-photo">
                            <i class="fa-solid fa-droplet"></i>
                            <span>Self care hari ini</span>
                        </div>

                        <p>Hari ini coba perawatan baru dan hasilnya lumayan banget! Ada yang mau tukar tips?</p>

                        <div class="landing-card-actions">
                            <span><i class="fa-solid fa-heart"></i> 128</span>
                            <span><i class="fa-regular fa-comment"></i> 36</span>
                            <span><i class="fa-regular fa-bookmark"></i> 12</span>
                        </div>
                    </div>

                    <ul class="landing-card-list">
                        <li><i class="fa-solid fa-pen"></i> Posting & komentar</li>
                        <li><i class="fa-solid fa-user-doctor"></i> Spesialis terpercaya</li>
                        <li><i class="fa-solid fa-calendar-check"></i> Booking janji temu</li>
                    </ul>
                </div>
            </div>
        </section>

        <section id="fitur" class="landing-section">
            <div class="landing-container">
                <h2>Apa saja yang bisa kamu lakukan?</h2>
                <div class="landing-features">
                    <div class="landing-feature">
                        <i class="fa-solid fa-pen"></i>
                        <h3>Berbagi cerita</h3>
                        <p>Tulis postingan, unggah foto, dan berkomentar di postingan orang lain.</p>
                    </div>
                    <div class="landing-feature">
                        <i class="fa-solid fa-user-doctor"></i>
                        <h3>Temukan spesialis</h3>
                        <p>Lihat profil spesialis dan pilih yang paling sesuai dengan kebutuhanmu.</p>
                    </div>
                    <div class="landing-feature">
                        <i class="fa-solid fa-calendar-check"></i>
                        <h3>Booking janji temu</h3>
                        <p>Buat janji temu dengan spesialis dan pantau statusnya di My Bookings.</p>
                    </div>
                    <div class="landing-feature">
                        <i class="fa-solid fa-chart-simple"></i>
                        <h3>Naik peringkat</h3>
                        <p>Ikuti leaderboard dan kumpulkan poin dari aktivitasmu.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="tentang" class="landing-section landing-section-muted">
            <div class="landing-container landing-about">
                <div>
                    <h2>Gabung bareng komunitas Glow-in</h2>
                    <p>Masuk untuk mulai berbagi dan terhubung dengan orang lain.</p>
                </div>
                <a href="{{ route('login') }}" class="landing-btn landing-btn-primary landing-btn-lg">Masuk sekarang</a>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container">
            <span><i class="fa-solid fa-message"></i> Glow-in</span>
            <span>Berbagi cerita, bertemu spesialis</span>
            <span>&copy; {{ date('Y') }} Glow-in</span>
        </div>
    </footer>
</body>
</html>
