@extends('layouts.app')
@section('title', ucfirst($type))
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/followers.css') }}">
@endpush
@section('content')
<x-top-header :title="ucfirst($type)" />

<div class="container">
    <div class="table">
        <div id="{{ $type }}-container">
            @php $viewer = auth()->user(); @endphp
            @forelse($users as $person)
                @php
                    $isSelf = $viewer->is($person);
                    $isFollowing = $type === 'followers'
                        ? (! $isSelf && $viewer->following()->whereKey($person->id)->exists())
                        : true;
                    $displayName = $person->name ?: $person->username ?: 'User';
                    $avatar = $person->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff';
                @endphp
                <div class="row">
                    <span class="user">
                        <img src="{{ $avatar }}" alt="{{ $displayName }}">
                        <div>
                            <div class="name">{{ $displayName }}</div>
                            <div class="handle">{{ '@' . $person->username }}</div>
                        </div>
                    </span>
                    <span class="right">
                        @if (! $isSelf)
                        <button type="button"
                                class="action-btn {{ $isFollowing ? 'unfollow' : '' }}"
                                data-follow-url="{{ route('profile.follow', $person->username) }}"
                                data-unfollow-url="{{ route('profile.unfollow', $person->username) }}"
                                data-following="{{ $isFollowing ? '1' : '0' }}"
                                onclick="toggleFollow(this)">
                            {{ $isFollowing ? 'Unfollow' : 'Follow' }}
                        </button>
                        @endif
                    </span>
                </div>
            @empty
                <div class="empty-state">{{ $type === 'followers' ? 'Belum ada followers.' : 'Kamu belum mengikuti siapa pun.' }}</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function toggleFollow(button) {
        const isFollowing = button.dataset.following === '1';
        const url = isFollowing ? button.dataset.unfollowUrl : button.dataset.followUrl;
        try {
            const res = await fetch(url, {
                method: isFollowing ? 'DELETE' : 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                }
            });
            if (res.ok) window.location.reload();
        } catch (e) {}
    }
</script>
@endpush
