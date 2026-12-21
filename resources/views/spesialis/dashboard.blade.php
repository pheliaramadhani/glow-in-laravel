@extends('layouts.app')
@section('title', 'Specialist Dashboard')
@section('content')
@php
    $statusText = [
        'pending_specialist' => 'Menunggu respons Anda',
        'pending_payment' => 'Menunggu pembayaran',
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
        'cancellation_requested' => 'Pembatalan diproses',
    ];
    $statusColors = [
        'pending_specialist' => ['#dbeafe', '#2563eb'],
        'pending_payment' => ['#fef3c7', '#d97706'],
        'confirmed' => ['#dcfce7', '#16a34a'],
        'completed' => ['#dcfce7', '#16a34a'],
    ];
@endphp
<x-top-header title="Specialist Dashboard" />

<div class="container page-stack dashboard-page">
    {{-- KARTU 1: OVERVIEW --}}
    <section class="panel-card">
        <div class="panel-head">
            <div class="panel-head-left">
                <span class="panel-icon"><i class="fa-solid fa-chart-simple"></i></span>
                <div>
                    <h2 class="panel-title">Overview</h2>
                    <p class="panel-subtitle">Ringkasan aktivitas konsultasi Anda</p>
                </div>
            </div>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-calendar-day"></i></div>
                <div>
                    <h3>Today's Bookings</h3>
                    <div class="value" id="today-count">{{ $stats['today_bookings'] ?? 0 }}</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon is-amber"><i class="fa-solid fa-hourglass-half"></i></div>
                <div>
                    <h3>Pending Requests</h3>
                    <div class="value" id="pending-count">{{ $stats['pending_requests'] ?? 0 }}</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon is-blue"><i class="fa-solid fa-calendar-check"></i></div>
                <div>
                    <h3>Total Schedules</h3>
                    <div class="value" id="schedule-count">{{ $stats['total_schedules'] ?? 0 }}</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                <div>
                    <h3>Total Bookings</h3>
                    <div class="value">{{ $stats['total_bookings'] ?? 0 }}</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon is-blue"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <h3>Confirmed</h3>
                    <div class="value">{{ $stats['confirmed'] ?? 0 }}</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon is-amber"><i class="fa-solid fa-flag-checkered"></i></div>
                <div>
                    <h3>Completed</h3>
                    <div class="value">{{ $stats['completed'] ?? 0 }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- KARTU 2: QUICK ACTIONS --}}
    <section class="panel-card">
        <div class="panel-head">
            <div class="panel-head-left">
                <span class="panel-icon"><i class="fa-solid fa-bolt"></i></span>
                <div>
                    <h2 class="panel-title">Quick Actions</h2>
                    <p class="panel-subtitle">Akses cepat ke menu utama</p>
                </div>
            </div>
        </div>

        <div class="quick-actions">
            <a href="{{ route('spesialis.schedule') }}" class="action-card">
                <i class="fa-solid fa-calendar-plus"></i>
                <div>
                    <h4>Manage Schedule</h4>
                    <p>Add or remove available time slots</p>
                </div>
            </a>
            <a href="{{ route('spesialis.bookings') }}" class="action-card">
                <i class="fa-solid fa-clipboard-list"></i>
                <div>
                    <h4>Incoming Bookings</h4>
                    <p>View and manage appointments</p>
                </div>
            </a>
            <a href="{{ route('home', ['feed_view' => 1]) }}" class="action-card">
                <i class="fa-solid fa-heart-circle-plus"></i>
                <div>
                    <h4>Feed &amp; Reactions</h4>
                    <p>Browse posts and react to community stories</p>
                </div>
            </a>
            <a href="{{ route('explore') }}" class="action-card">
                <i class="fa-solid fa-compass"></i>
                <div>
                    <h4>Explore Topics</h4>
                    <p>Filter posts by category</p>
                </div>
            </a>
        </div>
    </section>

    {{-- KARTU 3: RECENT BOOKINGS --}}
    <section class="panel-card">
        <div class="panel-head">
            <div class="panel-head-left">
                <span class="panel-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                <div>
                    <h2 class="panel-title">Recent Bookings</h2>
                    <p class="panel-subtitle">5 booking terbaru yang masuk</p>
                </div>
            </div>
            <a href="{{ route('spesialis.bookings') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </div>

        <div class="dashboard-recent">
            @forelse($recentBookings as $b)
                @php $colors = $statusColors[$b->status] ?? ['#fee2e2', '#dc2626']; @endphp
                <div class="recent-booking-row">
                    <div class="who">
                        <img src="{{ $b->postinger?->profile_pic ?: 'https://ui-avatars.com/api/?name=User&background=ff6b00&color=ffffff' }}" alt="Avatar" class="avatar-sm">
                        <div style="min-width:0;">
                            <div class="booking-name">{{ $b->postinger?->name ?: $b->postinger?->username }}</div>
                            <div class="booking-meta">{{ $b->schedule?->available_date?->format('d M Y') }} · {{ substr((string) $b->schedule?->start_time, 0, 5) }} - {{ substr((string) $b->schedule?->end_time, 0, 5) }}</div>
                        </div>
                    </div>
                    <span class="booking-status" style="background:{{ $colors[0] }};color:{{ $colors[1] }};">{{ $statusText[$b->status] ?? $b->status }}</span>
                </div>
            @empty
                <p class="empty-state">Belum ada booking.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection