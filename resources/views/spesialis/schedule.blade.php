@extends('layouts.app')
@section('title', 'Schedule')
@section('content')
<x-top-header title="Schedule" />

<div class="container page-stack">
    <div class="schedule-form-card">
        <h2 class="section-title">Tambah Jadwal</h2>
        <form method="POST" action="{{ route('spesialis.schedule.store') }}" class="schedule-form">@csrf
            <div class="form-group">
                <label for="available_date">Tanggal</label>
                <input id="available_date" type="date" name="available_date" required>
            </div>
            <div class="form-group">
                <label for="start_time">Jam Mulai</label>
                <input id="start_time" type="time" name="start_time" required>
            </div>
            <div class="form-group">
                <label for="end_time">Jam Selesai</label>
                <input id="end_time" type="time" name="end_time" required>
            </div>
            <div class="form-group">
                <label for="price_amount">Harga (Rp)</label>
                <input id="price_amount" type="number" name="price_amount" required min="1">
            </div>
            <button type="submit" class="btn btn-primary">Tambah</button>
        </form>
    </div>

    <h2 class="section-title">Jadwal Saya</h2>
    @forelse($schedules as $s)
    <div class="schedule-item">
        <div>
            <div class="schedule-owner">{{ $s->available_date?->format('d M Y') }}</div>
            <div class="schedule-meta">{{ substr((string) $s->start_time, 0, 5) }} - {{ substr((string) $s->end_time, 0, 5) }} · Rp {{ number_format($s->price_amount, 0, ',', '.') }}</div>
        </div>
        <div class="schedule-item-actions">
            <span class="status-pill {{ $s->status === 'available' ? 'is-success' : ($s->status === 'held' ? 'is-warning' : 'is-blue') }}">{{ $s->status }}</span>
            @if(!$s->has_bookings && $s->status === 'available')
            <form method="POST" action="{{ route('spesialis.schedule.destroy', $s->id) }}" onsubmit="return confirm('Hapus jadwal?')">@csrf @method('DELETE')
                <button type="submit" class="icon-btn danger" aria-label="Hapus jadwal"><i class="fa-solid fa-trash"></i></button>
            </form>
            @endif
        </div>
    </div>
    @empty
    <p class="empty-state">Belum ada jadwal.</p>
    @endforelse
</div>
@endsection
