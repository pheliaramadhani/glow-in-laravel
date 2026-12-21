<x-app-layout>
    <x-top-header :back="false">
        <div class="main-nav-tabs">
            <a href="{{ route('home', ['feed' => 'foryou']) }}" class="tab {{ ($feed ?? 'foryou') === 'foryou' ? 'active' : '' }}">For you</a>
            <a href="{{ route('home', ['feed' => 'following']) }}" class="tab {{ ($feed ?? '') === 'following' ? 'active' : '' }}">Following</a>
        </div>
    </x-top-header>

    <div class="container">
        <div id="posts-container">
            @forelse ($posts as $post)
                @php
                    $isOwner = auth()->id() === $post->user_id;
                    $isAnonPost = $post->is_anonymous || ($post->user->is_anonymous ?? false);
                    $displayName = $post->displayName ?? ($post->user->name ?: $post->user->username);
                    $displayPic = $post->displayPic ?? ($post->user->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff');
                    $displayHandle = $isAnonPost ? '@anonim' : '@' . ($post->user->username ?? '');
                @endphp
                <article class="tweet-card">
                    <div onclick="window.location.href='{{ route('posts.show', $post->id) }}';" class="click-post clickable-card">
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

                            @if ($isOwner)
                            <div class="post-dropdown" onclick="event.stopPropagation();">
                                <button class="post-dropdown-btn" onclick="this.nextElementSibling.classList.toggle('show');"><i class="fa-solid fa-ellipsis"></i></button>
                                <div class="post-dropdown-content">
                                    <a href="{{ route('posts.edit', $post->id) }}"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                    <form action="{{ route('posts.destroy', $post->id) }}" method="POST" style="margin:0;" onsubmit="return confirm('Hapus postingan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </div>
                            @endif
                        </div>

                        <p class="post-body">{{ $post->content }}</p>

                        @if ($post->image && trim($post->image) !== '')
                            <div class="tweet-media"><img src="{{ $post->image }}" alt="Post Image"></div>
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
                            <div class="item"><i class="fa-solid fa-share-nodes"></i><span>0</span></div>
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

    @push('scripts')
    @include('partials.feed-scripts')
    @endpush
</x-app-layout>