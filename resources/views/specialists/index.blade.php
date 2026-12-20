@extends('layouts.app')
@section('title', 'Specialists')
@section('content')
<x-top-header>
    <div class="main-nav-tabs">
        <a href="{{ route('specialists') }}" class="tab active">Find Specialist</a>
        <a href="{{ route('my-bookings') }}" class="tab">My Bookings</a>
    </div>
</x-top-header>

<div class="container page-stack specialists-page">
    {{-- KARTU ATAS: DAFTAR SPESIALIS --}}
    <section class="panel-card">
        <div class="panel-head">
            <div class="panel-head-left">
                <span class="panel-icon"><i class="fa-solid fa-user-doctor"></i></span>
                <div>
                    <h2 class="panel-title">List of Specialists</h2>
                    <p class="panel-subtitle">Pilih spesialis untuk melihat profil lengkap</p>
                </div>
            </div>
            <span class="panel-count">{{ $spesialisUsers->count() }} spesialis</span>
        </div>

        <div class="specialist-list">
            @forelse($spesialisUsers as $sp)
                @php
                    $spName = $sp->name ?: $sp->username;
                    $spAvatar = $sp->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($spName) . '&background=ff6b00&color=ffffff';
                @endphp
                <div class="specialist-row">
                    <img src="{{ $spAvatar }}" alt="Avatar {{ $spName }}">
                    <div class="specialist-info">
                        <div class="specialist-name">{{ $spName }}</div>
                        <div class="specialist-meta">
                            <span>{{ '@' . $sp->username }}</span>
                            @if($sp->specialty)
                                <span class="dot">·</span>
                                <span class="specialty">{{ $sp->specialty->name }}</span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('profile.show', $sp->username) }}" class="btn btn-secondary btn-sm">Lihat Profil</a>
                </div>
            @empty
                <p class="empty-state">Belum ada spesialis.</p>
            @endforelse
        </div>
    </section>

    {{-- KARTU BAWAH: JADWAL TERSEDIA --}}
    <section class="panel-card">
        <div class="panel-head">
            <div class="panel-head-left">
                <span class="panel-icon"><i class="fa-solid fa-calendar-check"></i></span>
                <div>
                    <h2 class="panel-title">Available Schedule</h2>
                    <p class="panel-subtitle">Pilih jadwal lalu ajukan booking</p>
                </div>
            </div>
            <span class="panel-count">{{ $schedules->count() }} jadwal</span>
        </div>

        <div class="schedule-list">
            @forelse($schedules as $s)
                @php
                    $ownerName = $s->spesialis?->name ?: ($s->spesialis?->username ?: 'Spesialis');
                    $ownerAvatar = $s->spesialis?->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($ownerName) . '&background=ff6b00&color=ffffff';
                @endphp
                <div class="booking-item schedule-card">
                    <div class="booking-item-head">
                        <div class="who">
                            <img src="{{ $ownerAvatar }}" alt="Avatar {{ $ownerName }}" class="avatar-sm">
                            <div style="min-width:0;">
                                <div class="booking-name">{{ $ownerName }}</div>
                                <div class="booking-meta">{{ '@' . ($s->spesialis?->username ?? 'spesialis') }}</div>
                            </div>
                        </div>
                        <span class="schedule-price">Rp {{ number_format($s->price_amount, 0, ',', '.') }}</span>
                    </div>

                    <div class="booking-meta schedule-time">
                        <span><i class="fa-regular fa-calendar"></i>{{ $s->available_date?->format('d M Y') }}</span>
                        <span><i class="fa-regular fa-clock"></i>{{ substr((string) $s->start_time, 0, 5) }} - {{ substr((string) $s->end_time, 0, 5) }}</span>
                    </div>

                    <form method="POST" action="{{ route('bookings.store') }}" class="schedule-book-form">
                        @csrf
                        <input type="hidden" name="schedule_id" value="{{ $s->id }}">
                        <input type="text" name="notes" placeholder="Catatan untuk spesialis (opsional)">
                        <button type="submit" class="btn btn-primary">Book Sesi</button>
                    </form>
                </div>
            @empty
                <p class="empty-state">Belum ada jadwal tersedia.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
