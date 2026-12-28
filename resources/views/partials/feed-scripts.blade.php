<script>
window.togglePostLike = async function (el, payload = {}) {
    if (!el) return;
    const wrap = el.classList?.contains('post-reaction-wrap') ? el : (el.closest('.post-reaction-wrap') || el);
    const url = wrap.dataset.likeUrl;
    if (!url) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify(payload),
    });

    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.success) return;

    const icon = wrap.querySelector('.fa-heart');
    const countEl = wrap.querySelector('.like-count') || wrap.querySelector('span');

    if (icon) {
        icon.classList.toggle('fa-solid', Boolean(data.liked));
        icon.classList.toggle('fa-regular', !data.liked);
        icon.classList.toggle('text-red-500', Boolean(data.liked));
        icon.classList.toggle('text-error', Boolean(data.liked));
    }
    if (countEl && typeof data.count !== 'undefined') {
        countEl.textContent = data.count;
    }
    if (data.reaction_type) {
        wrap.dataset.currentReaction = data.reaction_type;
    } else {
        delete wrap.dataset.currentReaction;
    }
};

// Tombol Follow / Following di kartu post (feed)
window.toggleFeedFollow = async function (btn) {
    if (!btn) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const isFollowing = btn.dataset.following === '1';
    const url = isFollowing ? btn.dataset.unfollowUrl : btn.dataset.followUrl;
    if (!url) return;

    try {
        const res = await fetch(url, {
            method: isFollowing ? 'DELETE' : 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            alert(data.message || 'Gagal mengubah status follow.');
            return;
        }

        btn.dataset.following = isFollowing ? '0' : '1';
        btn.textContent = isFollowing ? 'Follow' : 'Following';
        btn.classList.toggle('following', !isFollowing);
    } finally {
        btn.disabled = false;
    }
};
</script>