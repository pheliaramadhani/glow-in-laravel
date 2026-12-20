@extends('layouts.app')
@section('title', 'My Bookings')
@section('content')
@php
    $statusText = [
        'pending_specialist' => 'Menunggu respons spesialis',
        'pending_payment' => 'Menunggu pembayaran',
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
        'cancellation_requested' => 'Pembatalan diproses',
    ];
@endphp
<x-top-header>
    <div class="main-nav-tabs">
        <a href="{{ route('specialists') }}" class="tab">Find Specialist</a>
        <a href="{{ route('my-bookings') }}" class="tab active">My Bookings</a>
    </div>
</x-top-header>

<div class="container page-stack">
    @forelse($bookings as $b)
    <div class="booking-item">
        <div class="booking-item-head">
            <div class="who">
                <img src="{{ $b->schedule?->spesialis?->profile_pic ?: 'https://ui-avatars.com/api/?name=Spesialis&background=ff6b00&color=ffffff' }}" alt="Avatar" class="avatar-sm">
                <div style="min-width:0;">
                    <div class="booking-name">{{ $b->schedule?->spesialis?->name ?: 'Spesialis' }}</div>
                    <div class="booking-meta">{{ $b->schedule?->available_date?->format('d M Y') }} · {{ substr((string) $b->schedule?->start_time, 0, 5) }} - {{ substr((string) $b->schedule?->end_time, 0, 5) }}</div>
                </div>
            </div>
            <span class="booking-status" style="background:{{ in_array($b->status, ['confirmed','completed']) ? '#dcfce7' : ($b->status === 'pending_payment' ? '#fef3c7' : ($b->status === 'pending_specialist' ? '#dbeafe' : '#fee2e2')) }};color:{{ in_array($b->status, ['confirmed','completed']) ? '#16a34a' : ($b->status === 'pending_payment' ? '#d97706' : ($b->status === 'pending_specialist' ? '#2563eb' : '#dc2626')) }};">{{ $statusText[$b->status] ?? $b->status }}</span>
        </div>
        <div class="booking-meta">Harga: <strong>Rp {{ number_format($b->price_amount, 0, ',', '.') }}</strong> · Fee: Rp {{ number_format($b->platform_fee_amount, 0, ',', '.') }} · Total: <strong>Rp {{ number_format($b->total_amount, 0, ',', '.') }}</strong></div>
        @if($b->notes)<div class="booking-meta">Catatan: {{ $b->notes }}</div>@endif
        @if($b->status === 'pending_specialist' && $b->specialist_response_deadline)
            <div class="booking-meta">Batas respons spesialis: {{ $b->specialist_response_deadline->format('d M Y H:i') }}</div>
        @endif
        @if($b->status === 'pending_payment' && $b->payment_deadline)
            <div class="booking-meta">Batas pembayaran: {{ $b->payment_deadline->format('d M Y H:i') }}</div>
            <div class="booking-notice"><strong>Mode demo:</strong> tombol ini hanya mensimulasikan pembayaran. Tidak ada uang sungguhan yang diproses.</div>
        @endif
        <div class="booking-actions">
            @if($b->status === 'pending_payment')<form method="POST" action="{{ route('bookings.pay', $b->id) }}" style="margin:0;">@csrf @method('PUT')<button type="submit" class="btn btn-primary"><i class="fa-solid fa-credit-card"></i><span>Bayar sekarang (simulasi)</span></button></form>@endif
            @if(in_array($b->status, ['confirmed', 'completed']) && $b->payment_status === 'paid')<a href="{{ route('chat.show', $b->schedule?->spesialis_id) }}" class="btn btn-primary"><i class="fa-regular fa-envelope"></i><span>Chat dengan spesialis</span></a>@endif
            @if(in_array($b->status, ['pending_specialist', 'pending_payment']))<form method="POST" action="{{ route('bookings.cancel', $b->id) }}" style="margin:0;">@csrf @method('PUT')<button type="submit" class="btn btn-cancel">Batalkan permintaan</button></form>@endif
        </div>
    </div>
    @empty
    <div class="empty-state">
        <i class="fa-solid fa-calendar-check"></i>
        <p>Belum ada booking. <a href="{{ route('specialists') }}" class="text-link">Cari spesialis</a></p>
    </div>
    @endforelse
</div>
@endsection
