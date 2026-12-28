<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/CSS/detail.css') }}">
    @endpush

    @php
        $isAnon = $post->is_anonymous || ($post->user && $post->user->is_anonymous);
        $displayName = $post->displayName ?? ($post->user->name ?: $post->user->username);
        $displayPic = $post->displayPic ?? ($post->user->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff');
        $lines = preg_split('/\r\n|\r|\n/', (string) $post->content);
        $titleHtml = null;
        $bodyText = $post->content;
        if (count($lines) > 1 && mb_strlen($lines[0]) < 80) {
            $titleHtml = $lines[0];
            $bodyText = trim(implode("\n", array_slice($lines, 1)));
        }
        $displayHandle = $isAnon ? '@anonim' : '@' . ($post->user->username ?? '');
        $isOwner = auth()->id() === $post->user_id;
        $canEditPost = $isOwner && auth()->user()->isPostinger();
        // Bukan pemilik tidak bisa report post anonim; pemilik tidak report post sendiri.
        $canReportPost = ! $isOwner && ! $isAnon;
    @endphp

    <x-top-header title="Post" />

    <div class="detail-container">
        <div class="detail-grid">
            {{-- KARTU KIRI: MAIN POST --}}
            <article class="detail-post-card tweet-card" id="main-post-card">
                <div class="post-header">
                    <img src="{{ $displayPic }}" class="avatar" alt="Avatar">
                    <div class="post-user-info">
                        <span class="name detail-author-name">{{ $displayName }}</span>
                        <span class="handle">{{ $displayHandle }}</span>
                    </div>

                    @include('partials.post-category', ['post' => $post])

                    @if ($canReportPost || $canEditPost)
                        <div class="post-dropdown" onclick="event.stopPropagation();">
                            <button type="button" class="post-dropdown-btn" aria-label="Menu postingan" onclick="this.nextElementSibling.classList.toggle('show');">
                                <i class="fa-solid fa-ellipsis"></i>
                            </button>
                            <div class="post-dropdown-content">
                                @if ($canReportPost)
                                    <a href="{{ route('report.create', ['type' => 'post', 'id' => $post->id]) }}">
                                        <i class="fa-regular fa-flag"></i> Report
                                    </a>
                                @endif
                                @if ($isOwner && $canEditPost)
                                    <a href="{{ route('posts.edit', $post->id) }}"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                @endif
                                @if ($isOwner && $canEditPost)
                                    <form action="{{ route('posts.destroy', $post->id) }}" method="POST" style="margin:0;" onsubmit="return confirm('Hapus postingan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if ($titleHtml !== null)
                    <h2 class="detail-post-title">{{ $titleHtml }}</h2>
                @endif
                <p class="post-body detail-post-body">{{ $bodyText }}</p>

                @if ($post->image && trim($post->image) !== '')
                    <div class="tweet-media detail-img-wrapper"><img src="{{ $post->image }}" class="detail-post-img" alt="Post Image"></div>
                @endif

                <div class="post-divider"></div>
                <div class="tweet-actions">
                    <div class="item" id="btn-like-action" onclick="handleLike()">
                        <i class="fa-{{ ($post->is_liked ?? false) ? 'solid' : 'regular' }} fa-heart {{ ($post->is_liked ?? false) ? 'text-error' : '' }}" id="detail-like-icon"></i>
                        <span id="detail-like-count">{{ $post->likes_count }}</span>
                    </div>
                    <div class="item" onclick="window.location.href='{{ route('posts.create', ['post_id' => $post->id]) }}';">
                        <i class="fa-regular fa-comment"></i>
                        <span id="detail-comment-count">{{ $post->comments_count }}</span>
                    </div>
                    <div class="item">
                        <i class="fa-solid fa-share-nodes"></i>
                        <span>0</span>
                    </div>
                </div>
            </article>

            {{-- KARTU KANAN: KOMENTAR & INPUT --}}
            <section class="detail-interaction-card" id="comments">
                <div class="detail-comments-list" id="detail-comments-container">
                    <p class="empty-state">Memuat komentar...</p>
                </div>

                <div class="detail-card-footer">
                    <div class="detail-input-box">
                        <button class="btn-input-emoji" type="button"><i class="fa-regular fa-face-smile"></i></button>
                        <input type="text" id="comment-input-field" class="detail-comment-input" placeholder="Tambahkan komentar..." onkeypress="if(event.key==='Enter') handleAddComment();">
                        <button class="btn-send-comment" onclick="handleAddComment()"><i class="fa-regular fa-paper-plane"></i></button>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @push('scripts')
    <script>
        const postId = @json($post->id);
        const postDetailUrl = @json(route('posts.show', $post->id));
        // Halaman tulis komentar (sama dengan halaman buat post, mode komentar).
        const replyPageUrl = @json(route('posts.create', ['post_id' => $post->id]));
        const currentUserId = @json(auth()->id());
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const isLikedInit = @json((bool) ($post->is_liked ?? false));
        const reportCommentBase = @json(route('report.create', ['type' => 'comment', 'id' => '__ID__']));

        let isPostLiked = isLikedInit;

        // Komentar yang diklik dibuka sebagai kartu utama (tampilan sama dengan detail post).
        let commentsCache = [];
        let mainCardBackup = null;
        const mainCard = document.getElementById('main-post-card');

        function splitTitleBody(text) {
            const lines = String(text ?? '').split(/\r\n|\r|\n/);
            if (lines.length > 1 && lines[0].length < 80) {
                return { title: lines[0], body: lines.slice(1).join('\n').trim() };
            }
            return { title: null, body: String(text ?? '') };
        }

        function syncPostLikeIcon() {
            const iconEl = document.getElementById('detail-like-icon');
            if (!iconEl) return;
            iconEl.classList.toggle('fa-solid', isPostLiked);
            iconEl.classList.toggle('fa-regular', !isPostLiked);
            iconEl.classList.toggle('text-error', isPostLiked);
        }

        // Kartu utama = komentar yang dipilih (gaya kartu detail post).
        function showCommentAsMain(comment, scrollToCard) {
            if (!mainCardBackup) mainCardBackup = mainCard.innerHTML;

            const author = comment.user || {};
            const authorName = author.name || author.username || 'User';
            const authorPic = author.profile_pic || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(authorName) + '&background=ff6b00&color=ffffff';
            const isOwner = String(comment.user_id) === String(currentUserId);
            const parts = splitTitleBody(comment.comment_text);
            const reportUrl = reportCommentBase.replace('__ID__', comment.id);
            const deleteBtn = isOwner
                ? `<button type="button" onclick="deleteCommentDetail(${comment.id})"><i class="fa-solid fa-trash"></i> Hapus</button>`
                : '';

            mainCard.innerHTML = `
                <a class="detail-back-link" href="${location.pathname}"><i class="fa-solid fa-arrow-left"></i> Kembali ke postingan</a>
                <div class="post-header">
                    <img src="${escapeHtml(authorPic)}" class="avatar" alt="Avatar">
                    <div class="post-user-info">
                        <span class="name detail-author-name">${escapeHtml(authorName)}</span>
                        <span class="handle">@${escapeHtml(author.username || 'user')}</span>
                    </div>
                    <div class="post-dropdown" onclick="event.stopPropagation();">
                        <button type="button" class="post-dropdown-btn" aria-label="Menu komentar" onclick="this.nextElementSibling.classList.toggle('show');">
                            <i class="fa-solid fa-ellipsis"></i>
                        </button>
                        <div class="post-dropdown-content">
                            <a href="${reportUrl}"><i class="fa-regular fa-flag"></i> Report</a>
                            ${deleteBtn}
                        </div>
                    </div>
                </div>
                ${parts.title !== null ? `<h2 class="detail-post-title">${escapeHtml(parts.title)}</h2>` : ''}
                <p class="post-body detail-post-body">${escapeHtml(parts.body)}</p>
                <div class="post-divider"></div>
                <div class="tweet-actions">
                    <div class="item"><i class="fa-regular fa-heart"></i><span>0</span></div>
                    <div class="item"><i class="fa-regular fa-comment"></i><span>0</span></div>
                    <div class="item"><i class="fa-solid fa-share-nodes"></i><span>0</span></div>
                </div>`;

            document.querySelectorAll('.comment-card.is-active').forEach(el => el.classList.remove('is-active'));
            const activeCard = document.querySelector(`.comment-card[data-comment-id="${comment.id}"]`);
            if (activeCard) activeCard.classList.add('is-active');
            if (scrollToCard) mainCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Kartu utama kembali ke postingan asli.
        function showPostAsMain() {
            if (mainCardBackup) mainCard.innerHTML = mainCardBackup;
            syncPostLikeIcon();
            document.querySelectorAll('.comment-card.is-active').forEach(el => el.classList.remove('is-active'));
        }

        function renderMainFromUrl(scrollToCard) {
            const id = new URLSearchParams(location.search).get('comment');
            const selected = id ? commentsCache.find(c => String(c.id) === String(id)) : null;
            if (selected) {
                showCommentAsMain(selected, scrollToCard);
            } else {
                if (id) history.replaceState(null, '', location.pathname);
                showPostAsMain();
            }
        }

        // Klik komentar: buka sebagai kartu utama tanpa memuat ulang halaman (endpoint tetap posts.show).
        function openComment(commentId) {
            history.pushState({ comment: commentId }, '', location.pathname + '?comment=' + encodeURIComponent(commentId));
            renderMainFromUrl(true);
        }

        window.addEventListener('popstate', () => renderMainFromUrl(false));

        // Dibuka dengan #comments (habis mengirim komentar dari halaman tulis): tampilkan kolom komentar.
        if (location.hash === '#comments') {
            document.getElementById('comments').scrollIntoView({ block: 'start' });
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
        }

        async function handleLike() {
            const res = await fetch('{{ route('posts.like', $post->id) }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
            const data = await res.json();
            if (data && (data.success === undefined || data.success)) {
                isPostLiked = !isPostLiked;
                const iconEl = document.getElementById('detail-like-icon');
                const countEl = document.getElementById('detail-like-count');
                countEl.textContent = data.count;
                if (isPostLiked) {
                    iconEl.classList.remove('fa-regular');
                    iconEl.classList.add('fa-solid', 'text-error');
                } else {
                    iconEl.classList.remove('fa-solid', 'text-error');
                    iconEl.classList.add('fa-regular');
                }
            }
        }

        async function loadCommentsDetail() {
            const res = await fetch(`/api/comments?post_id=${postId}`, {
                headers: { 'Accept': 'application/json' }
            });
            const payload = await res.json();
            const comments = payload.data || payload;
            const loaded = Array.isArray(comments);
            const container = document.getElementById('detail-comments-container');
            const countEl = document.getElementById('detail-comment-count');
            if (countEl) countEl.textContent = loaded ? comments.length : 0;
            commentsCache = loaded ? comments : [];

            container.innerHTML = '';
            if (!loaded || comments.length === 0) {
                container.innerHTML = '<p class="empty-state">Belum ada komentar.</p>';
                // Jika daftar komentar gagal dimuat, ?comment= di URL dipertahankan agar bisa dicoba lagi.
                if (loaded) renderMainFromUrl(false);
                return;
            }

            comments.forEach(c => {
                const author = c.user || {};
                const authorName = author.name || author.username || 'User';
                const authorPic = author.profile_pic || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(authorName) + '&background=ff6b00&color=ffffff';
                const isOwner = String(c.user_id) === String(currentUserId);
                const reportUrl = reportCommentBase.replace('__ID__', c.id);
                const deleteBtn = isOwner
                    ? `<button type="button" onclick="deleteCommentDetail(${c.id})"><i class="fa-solid fa-trash"></i> Hapus</button>`
                    : '';

                container.innerHTML += `
                <article class="comment-card" data-comment-id="${c.id}" onclick="openComment(${c.id});">
                    <div class="post-header">
                        <img src="${escapeHtml(authorPic)}" class="avatar" alt="Avatar">
                        <div class="post-user-info">
                            <span class="name">${escapeHtml(authorName)}</span>
                            <span class="handle">@${escapeHtml(author.username || 'user')}</span>
                        </div>
                        <div class="post-dropdown" onclick="event.stopPropagation();">
                            <button type="button" class="post-dropdown-btn" aria-label="Menu komentar" onclick="this.nextElementSibling.classList.toggle('show');">
                                <i class="fa-solid fa-ellipsis"></i>
                            </button>
                            <div class="post-dropdown-content">
                                <a href="${reportUrl}"><i class="fa-regular fa-flag"></i> Report</a>
                                ${deleteBtn}
                            </div>
                        </div>
                    </div>
                    <p class="post-body comment-text">${escapeHtml(c.comment_text)}</p>
                    <div class="post-divider"></div>
                    <div class="tweet-actions" onclick="event.stopPropagation();">
                        <div class="item"><i class="fa-regular fa-heart"></i><span>0</span></div>
                        <div class="item reply-comment-icon" onclick="window.location.href='${replyPageUrl}';"><i class="fa-regular fa-comment"></i><span>0</span></div>
                        <div class="item"><i class="fa-solid fa-share-nodes"></i><span>0</span></div>
                    </div>
                </article>`;
            });

            renderMainFromUrl(false);
        }

        async function handleAddComment() {
            const inputEl = document.getElementById('comment-input-field');
            const text = inputEl.value.trim();
            if (!text) return;

            inputEl.value = '';
            inputEl.focus();

            await fetch('/api/comments', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    post_id: postId,
                    comment_text: text
                })
            });

            loadCommentsDetail();
        }

        async function deleteCommentDetail(cId) {
            if (confirm('Hapus komentar ini?')) {
                await fetch(`/api/comments/${cId}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });
                loadCommentsDetail();
            }
        }

        document.addEventListener('DOMContentLoaded', loadCommentsDetail);
    </script>
    @endpush
</x-app-layout>
