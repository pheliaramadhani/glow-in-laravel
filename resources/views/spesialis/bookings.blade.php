@extends('layouts.app')
@section('title', 'Specialist Bookings')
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
<x-top-header title="Bookings" />

<div class="container page-stack">
    @forelse($bookings as $b)
    @php $colors = $statusColors[$b->status] ?? ['#fee2e2', '#dc2626']; @endphp
    <div class="booking-item">
        <div class="booking-item-head">
            <div class="who">
                <img src="{{ $b->postinger?->profile_pic ?: 'https://ui-avatars.com/api/?name=User&background=ff6b00&color=ffffff' }}" alt="Avatar" class="avatar-sm">
                <div style="min-width:0;">
                    <div class="booking-name">{{ $b->postinger?->name ?: $b->postinger?->username }}</div>
                    <div class="booking-meta">{{ $b->schedule?->available_date?->format('d M Y') }} · {{ substr((string) $b->schedule?->start_time, 0, 5) }} - {{ substr((string) $b->schedule?->end_time, 0, 5) }}</div>
                </div>
            </div>
            <span class="booking-status" style="background:{{ $colors[0] }};color:{{ $colors[1] }};">{{ $statusText[$b->status] ?? $b->status }}</span>
        </div>
        <div class="booking-meta">Total: <strong>Rp {{ number_format($b->total_amount, 0, ',', '.') }}</strong></div>
        @if($b->notes)<div class="booking-meta">Catatan: {{ $b->notes }}</div>@endif
        <div class="booking-actions">
            @if($b->status === 'pending_specialist')
            <form method="POST" action="{{ route('spesialis.bookings.accept', $b->id) }}" style="margin:0;">@csrf @method('PUT')<button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i><span>Terima</span></button></form>
            <form method="POST" action="{{ route('spesialis.bookings.reject', $b->id) }}" style="margin:0;">@csrf @method('PUT')<button type="submit" class="btn btn-cancel"><i class="fa-solid fa-xmark"></i><span>Tolak</span></button></form>
            @endif
            @if($b->status === 'confirmed')
            <form method="POST" action="{{ route('spesialis.bookings.complete', $b->id) }}" style="margin:0;">@csrf @method('PUT')<button type="submit" class="btn btn-primary"><i class="fa-solid fa-check-double"></i><span>Selesai</span></button></form>
            @endif
            @if(in_array($b->status, ['confirmed', 'completed']) && $b->payment_status === 'paid')
            <a href="{{ route('chat.show', $b->postinger_id) }}" class="btn btn-primary"><i class="fa-regular fa-envelope"></i><span>Chat</span></a>
            @endif
        </div>
    </div>
    @empty
    <p class="empty-state">Belum ada booking.</p>
    @endforelse
</div>
@endsection
