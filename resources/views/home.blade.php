{{-- Dipakai layout untuk <body class="home-page">: styling native di home.css hanya aktif di halaman ini --}}
@section('body_class')
    home-page
@endsection

@extends('layouts.app')

@section('content')
    <x-top-header :back="false" class="top-header-home">
        <div class="main-nav-tabs">
            <a href="{{ route('home', ['feed' => 'foryou']) }}" class="tab {{ ($feed ?? 'foryou') === 'foryou' ? 'active' : '' }}">For you</a>
            <a href="{{ route('home', ['feed' => 'following']) }}" class="tab {{ ($feed ?? '') === 'following' ? 'active' : '' }}">Following</a>
        </div>
    </x-top-header>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/CSS/home.css') }}">
    @endpush

    <div class="container home-feed">
        <div id="posts-container">
            @forelse ($posts as $post)
                @php
                    $isOwner = auth()->id() === $post->user_id;
                    $isAnonPost = $post->is_anonymous || ($post->user->is_anonymous ?? false);
                    $displayName = $post->displayName ?? ($post->user->name ?: $post->user->username);
                    $displayPic = $post->displayPic ?? ($post->user->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff');
                @endphp
                <article class="tweet-card">
                    <div onclick="window.location.href='{{ route('posts.show', $post->id) }}';" class="click-post clickable-card">
                        <div class="post-header">
                            <img src="{{ $displayPic }}" class="avatar" alt="Avatar">
                            <div class="post-user-info">
                                <span class="name">{{ $displayName }}</span>
                            </div>

                            @include('partials.post-category', ['post' => $post])

                            @if (! $isOwner && ! $isAnonPost)
                                <button type="button" class="follow-pill-btn {{ ($post->is_following ?? false) ? 'following' : '' }}"
                                    data-follow-url="{{ route('profile.follow', $post->user->username) }}"
                                    data-unfollow-url="{{ route('profile.unfollow', $post->user->username) }}"
                                    data-following="{{ ($post->is_following ?? false) ? '1' : '0' }}"
                                    onclick="event.preventDefault();event.stopPropagation();toggleFeedFollow(this);">
                                {{ ($post->is_following ?? false) ? 'Following' : 'Follow' }}
                            </button>
                            @endif

                            @include('partials.post-menu', ['post' => $post])
                        </div>

                        <p class="post-body">{{ $post->content }}</p>

                        @if ($post->image && trim($post->image) !== '')
                            <div class="tweet-media"><img src="{{ $post->image }}" alt="Post Image"></div>
                        @endif

                        <div class="post-divider"></div>
                        <div class="tweet-actions">
                            <div class="item post-reaction-wrap" data-like-url="{{ route('posts.like', $post->id) }}"
                                 onclick="event.stopPropagation();togglePostLike(this);">
                                <i class="fa-{{ ($post->is_liked ?? false) ? 'solid' : 'regular' }} fa-heart {{ ($post->is_liked ?? false) ? 'text-red-500' : '' }}"></i>
                                <span class="like-count">{{ $post->likes_count ?? 0 }}</span>
                            </div>
                            <div class="item" onclick="event.stopPropagation();window.location.href='{{ route('posts.create', ['post_id' => $post->id]) }}';">
                                <i class="fa-regular fa-comment"></i>
                                <span>{{ $post->comments_count ?? 0 }}</span>
                            </div>
                            <div class="item" onclick="event.stopPropagation();"><i class="fa-solid fa-share-nodes"></i><span>0</span></div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="empty-state">
                    @if (($feed ?? 'foryou') === 'following')
                        Belum ada postingan dari akun yang kamu ikuti.
                    @else
                        No posts yet. Be the first to post!
                    @endif
                </p>
            @endforelse
        </div>
    </div>

@endsection

@push('scripts')
    @include('partials.feed-scripts')
@endpush
