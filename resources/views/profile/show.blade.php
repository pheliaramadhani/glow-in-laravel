@php
    $displayName = $user->name ?: $user->username;
    $avatar = $user->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff';
    $cover = $user->header_pic ?: 'https://images.unsplash.com/photo-1505839673365-e3971f8d9184?auto=format&fit=crop&w=1400&q=80';
    $joined = $user->created_at ? $user->created_at->locale('id')->translatedFormat('F Y') : '';
@endphp

<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/CSS/profile.css') }}">
    @endpush

    <x-top-header title="Profile" />

    <div class="container">
        @if (request('report') === 'success')
            <div id="report-success" class="report-success-banner" style="display: flex;">
                <i class="fa-solid fa-circle-check"></i> Laporan berhasil dikirim. Terima kasih.
            </div>
        @endif

        <div class="profile-card">
            <div class="profile-cover" id="profile-cover" style="background-image: url('{{ $cover }}');background-position:{{ $user->header_pos ?: '50% 50%' }};"></div>
            <div class="profile-inner">
                <div class="profile-header">
                    <img class="avatar-large" id="profile-avatar" src="{{ $avatar }}" alt="Avatar" style="object-position:{{ $user->profile_pos ?: '50% 50%' }};">
                    <div class="profile-info">
                        <div class="profile-name-row">
                            <span class="profile-name" id="profile-name">{{ $displayName }}</span>
                            <i class="fa-solid fa-circle-check verified-badge"></i>
                        </div>
                        <div class="profile-handle" id="profile-handle">{{ '@' . $user->username }}</div>
                    </div>
                    <div class="profile-actions" id="profile-actions">
                        @if ($isOwnProfile)
                            <a href="{{ route('profile.edit') }}" class="btn btn-message">Edit Profile</a>
                        @else
                            <button type="button" class="follow-pill-btn {{ $isFollowing ? 'following' : '' }}"
                                    data-follow-url="{{ route('profile.follow', $user->username) }}"
                                    data-unfollow-url="{{ route('profile.unfollow', $user->username) }}"
                                    data-following="{{ $isFollowing ? '1' : '0' }}"
                                    onclick="toggleProfileFollow(this)">{{ $isFollowing ? 'Following' : 'Follow' }}</button>
                            <a href="{{ route('report.create', ['type' => 'user', 'id' => $user->id]) }}" class="btn-report-user" title="Laporkan pengguna"><i class="fa-solid fa-flag"></i> Report</a>
                        @endif
                    </div>
                </div>

                <p class="profile-bio" id="profile-bio">{{ $user->bio ?: 'No bio available.' }}</p>
                <div class="profile-meta">
                    <span><i class="fa-regular fa-calendar"></i> Joined <span id="profile-joined">{{ $joined }}</span></span>
                    <span><i class="fa-solid fa-location-dot"></i> <span id="profile-location">{{ $user->location ?: 'Unknown location' }}</span></span>
                </div>
                <div class="profile-stats">
                    <a href="{{ route('following') }}" class="mutual-tab"><span class="count" id="following-count">{{ $user->following_count }}</span> Following</a>
                    <a href="{{ route('followers') }}" class="mutual-tab"><span class="count" id="followers-count">{{ $user->followers_count }}</span> Followers</a>
                </div>
            </div>
        </div>

        <div id="user-posts-container">
            @forelse ($posts as $post)
                @php
                    $postAvatar = $user->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff';
                @endphp
                <article class="tweet-card clickable-card" onclick="window.location.href='{{ route('posts.show', $post->id) }}';">
                    <div class="post-header">
                        <img src="{{ $postAvatar }}" class="avatar" alt="Avatar">
                        <div class="post-user-info">
                            <span class="name">{{ $displayName }}</span>
                            <span class="handle">{{ '@' . $user->username }}</span>
                        </div>

                        @include('partials.post-category', ['post' => $post])

                        @include('partials.post-menu', ['post' => $post])
                    </div>
                    <p class="post-body">{{ $post->content }}</p>
                    @if ($post->image && trim($post->image) !== '')
                        <div class="tweet-media"><img src="{{ $post->image }}" alt="Post Image"></div>
                    @endif
                    <div class="post-divider"></div>
                    <div class="tweet-actions" onclick="event.stopPropagation();">
                        <div class="item post-reaction-wrap" data-like-url="{{ route('posts.like', $post->id) }}"
                             onclick="togglePostLike(this);">
                            <i class="fa-{{ ($post->is_liked ?? false) ? 'solid' : 'regular' }} fa-heart {{ ($post->is_liked ?? false) ? 'text-red-500' : '' }}"></i>
                            <span class="like-count">{{ $post->likes_count }}</span>
                        </div>
                        <div class="item" onclick="window.location.href='{{ route('posts.create', ['post_id' => $post->id]) }}';">
                            <i class="fa-regular fa-comment"></i><span>{{ $post->comments_count }}</span>
                        </div>
                        <div class="item"><i class="fa-solid fa-share-nodes"></i><span>0</span></div>
                    </div>
                </article>
            @empty
                <p class="empty-state">No posts yet.</p>
            @endforelse
        </div>
    </div>

    @push('scripts')
    @include('partials.feed-scripts')
    <script>
        async function toggleProfileFollow(btnEl) {
            const isF = btnEl.classList.contains('following');
            const url = isF ? btnEl.dataset.unfollowUrl : btnEl.dataset.followUrl;
            btnEl.disabled = true;
            try {
                const res = await fetch(url, {
                    method: isF ? 'DELETE' : 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                });
                if (res.ok) {
                    if (isF) {
                        btnEl.textContent = 'Follow';
                        btnEl.classList.remove('following');
                        btnEl.dataset.following = '0';
                    } else {
                        btnEl.textContent = 'Following';
                        btnEl.classList.add('following');
                        btnEl.dataset.following = '1';
                    }
                }
            } catch (e) {}
            btnEl.disabled = false;
        }
    </script>
    @endpush
</x-app-layout>
