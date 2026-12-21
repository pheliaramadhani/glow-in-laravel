@extends('layouts.app')
@section('title', 'Explore')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/explore.css') }}">
@endpush
@section('content')
<x-top-header>
    <div class="search-bar-desktop explore-top-search">
        <i class="fas fa-search"></i>
        <input type="text" id="explore-search-input" placeholder="Cari postingan atau pengguna..." autocomplete="off" aria-label="Cari di Explore">
    </div>
</x-top-header>

<div class="container explore-feed-container">
    <div id="posts-container">
        @forelse ($posts as $post)
            @php
                $isOwner = auth()->id() === $post->user_id;
                $isAnonPost = $post->is_anonymous || ($post->user->is_anonymous ?? false);
                $displayName = $post->displayName ?? ($post->user->name ?: $post->user->username);
                $displayPic = $post->displayPic ?? ($post->user->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff');
                $displayHandle = $isAnonPost ? '@anonim' : '@' . ($post->user->username ?? '');
            @endphp
            <article class="tweet-card explore-post-card"
                     data-search="{{ strtolower($displayName . ' ' . ($post->content ?? '')) }}"
                     onclick="window.location.href='{{ route('posts.show', $post->id) }}';">
                <div class="post-header">
                    <img src="{{ $displayPic }}" class="avatar" alt="Avatar">
                    <div class="post-user-info">
                        <span class="name">{{ $displayName }}</span>
                        <span class="handle">{{ $displayHandle }}</span>
                    </div>

                    @if (! $isOwner && ! $isAnonPost)
                        <button type="button" class="follow-pill-btn {{ ($post->is_following ?? false) ? 'following' : '' }}"
                                data-follow-url="{{ route('profile.follow', $post->user->username) }}"
                                data-unfollow-url="{{ route('profile.unfollow', $post->user->username) }}"
                                data-following="{{ ($post->is_following ?? false) ? '1' : '0' }}"
                                onclick="event.preventDefault();event.stopPropagation();toggleFeedFollow(this);">
                            {{ ($post->is_following ?? false) ? 'Following' : 'Follow' }}
                        </button>
                    @endif
                </div>

                <p class="post-body">{{ $post->content }}</p>

                @if ($post->image && trim($post->image) !== '')
                    <div class="tweet-media"><img src="{{ $post->image }}" alt="Post Image" loading="lazy"></div>
                @endif

                <div class="post-divider"></div>
                <div class="tweet-actions" onclick="event.stopPropagation();">
                    <div class="item post-reaction-wrap" data-post-id="{{ $post->id }}" data-like-url="{{ route('posts.like', $post->id) }}">
                        <button type="button" class="btn-like-main" onclick="togglePostLike(this.closest('.post-reaction-wrap'), { type: 'like' });">
                            <i class="fa-{{ ($post->is_liked ?? false) ? 'solid' : 'regular' }} fa-heart {{ ($post->is_liked ?? false) ? 'text-red-500 text-error' : '' }}"></i>
                            <span class="like-count">{{ $post->likes_count ?? 0 }}</span>
                        </button>
                        <div class="reaction-picker" role="group" aria-label="Pilih reaksi">
                            <button type="button" class="reaction-btn" onclick="togglePostLike(this.closest('.post-reaction-wrap'), { type: 'like', mode: 'set' });">Like</button>
                            <button type="button" class="reaction-btn" onclick="togglePostLike(this.closest('.post-reaction-wrap'), { type: 'support', mode: 'set' });">Support</button>
                            <button type="button" class="reaction-btn" onclick="togglePostLike(this.closest('.post-reaction-wrap'), { type: 'insightful', mode: 'set' });">Insightful</button>
                            <button type="button" class="reaction-btn reaction-clear" onclick="togglePostLike(this.closest('.post-reaction-wrap'), { action: 'remove' });">Hapus</button>
                        </div>
                    </div>
                    <div class="item" onclick="window.location.href='{{ route('posts.show', $post->id) }}';">
                        <i class="fa-regular fa-comment"></i>
                        <span>{{ $post->comments_count ?? 0 }}</span>
                    </div>
                    <div class="item">
                        <i class="fa-solid fa-share-nodes"></i>
                        <span>0</span>
                    </div>
                </div>
            </article>
        @empty
            <p class="empty-state">Belum ada postingan untuk ditampilkan</p>
        @endforelse
    </div>
    <p id="explore-empty" class="empty-state d-none">Tidak ada hasil untuk pencarian tersebut.</p>
</div>
@endsection

@push('scripts')
@include('partials.feed-scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('explore-search-input');
        const cards = Array.from(document.querySelectorAll('#posts-container .explore-post-card'));
        const empty = document.getElementById('explore-empty');
        if (!input) return;

        input.addEventListener('input', function () {
            const term = input.value.trim().toLowerCase();
            let visible = 0;

            cards.forEach(function (card) {
                const match = !term || (card.dataset.search || '').includes(term);
                card.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            if (empty) empty.classList.toggle('d-none', visible > 0 || cards.length === 0);
        });
    });
</script>
@endpush