@extends('layouts.app')
@section('title', 'Notifications')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/notification.css') }}">
@endpush
@section('content')
<x-top-header title="Notifications" />

<div class="container">
    <article class="tweet-card">
        <ul id="notifications-container" class="notification-list">
            @forelse ($notifs as $n)
                @php
                    $dispName = $n->actor?->name ?: ($n->actor?->username ?: 'Seseorang');
                    $avatarUrl = $n->actor?->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($dispName) . '&background=ff6b00&color=ffffff';
                    $actionText = match ($n->type) {
                        'like' => 'menyukai postinganmu.',
                        'comment' => 'mengomentari postinganmu.',
                        'follow' => 'mulai mengikutimu.',
                        default => 'berinteraksi denganmu.',
                    };
                @endphp
                <li class="notification-item {{ $n->is_read ? '' : 'unread' }}">
                    <img src="{{ $avatarUrl }}" alt="Avatar" class="avatar-notif">
                    <div class="notification-content">
                        <span class="user-name">{{ $dispName }}</span>
                        <span class="action-text">{{ $actionText }}</span>
                    </div>
                    <span class="timestamp">{{ $n->created_at?->timezone(config('app.timezone'))->format('d/m/Y H.i.s') }}</span>
                </li>
            @empty
                <p class="empty-state">Belum ada notifikasi.</p>
            @endforelse
        </ul>
    </article>
</div>
@endsection

@push('scripts')
<script>
    // Tandai semua notifikasi sudah dibaca setelah daftar tampil (sama seperti pages/notification.php Native).
    document.addEventListener('DOMContentLoaded', function () {
        fetch('{{ route('api.notifications.read') }}', {
            method: 'PUT',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        }).then(function () {
            const badge = document.getElementById('notif-badge');
            if (badge) badge.style.display = 'none';
        }).catch(function () {});
    });
</script>
@endpush
