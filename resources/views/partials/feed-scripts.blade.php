<script>
    async function toggleFeedFollow(button) {
        const isFollowing = button.dataset.following === '1';
        const url = isFollowing ? button.dataset.unfollowUrl : button.dataset.followUrl;

        try {
            const response = await fetch(url, {
                method: isFollowing ? 'DELETE' : 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
            });

            if (!response.ok) return;

            button.dataset.following = isFollowing ? '0' : '1';
            button.classList.toggle('following', !isFollowing);
            button.textContent = isFollowing ? 'Follow' : 'Following';
        } catch (err) {
            console.error(err);
        }
    }

    async function togglePostLike(item) {
        try {
            const response = await fetch(item.dataset.likeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
            });

            if (!response.ok) return;

            const data = await response.json();
            const icon = item.querySelector('i');
            const count = item.querySelector('span');

            count.textContent = data.count;
            icon.classList.toggle('fa-solid', data.liked);
            icon.classList.toggle('fa-regular', !data.liked);
            icon.classList.toggle('text-red-500', data.liked);
            icon.classList.toggle('text-error', data.liked);
        } catch (err) {
            console.error(err);
        }
    }
</script>
