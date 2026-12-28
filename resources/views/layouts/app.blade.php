<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Glow-in</title>
    <link rel="stylesheet" href="{{ asset('assets/CSS/growincss.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/CSS/glowin-extra.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @stack('styles')
</head>
<body class="{{ trim((string) $__env->yieldContent('body_class')) }}">
    <input type="checkbox" id="menu-toggle" class="hidden-checkbox">

    <div class="layout">
        @include('partials.sidebar')

        <main class="main-content">
            @hasSection('content')
                @yield('content')
            @else
                {{ $slot ?? '' }}
            @endif
        </main>

        @hasSection('no_rightbar')
        @else
            @include('partials.rightbar')
        @endif
    </div>

    <label for="menu-toggle" id="overlay"></label>

    {{-- Banner notifikasi realtime (sama seperti PHP Native) --}}
    <div id="realtimeNotifBanner" class="realtime-notif-banner">
        <img id="realtimeNotifAvatar" src="" alt="Avatar">
        <div class="realtime-notif-text">
            <strong id="realtimeNotifUser">User</strong>
            <span id="realtimeNotifAction">berinteraksi denganmu</span>
        </div>
    </div>

    <script>
        // Close any open dropdown when clicking outside of it.
        window.onclick = function (event) {
            if (!event.target.closest('.post-dropdown-btn')) {
                var dropdowns = document.getElementsByClassName('post-dropdown-content');
                for (var i = 0; i < dropdowns.length; i++) {
                    dropdowns[i].classList.remove('show');
                }
            }
        }

        // Unread notification badge + banner notifikasi baru (endpoint: api.notifications.realtime).
        var lastKnownNotifId = null;

        function showRealtimeBanner(notif) {
            if (window.location.pathname.includes('/notifications')) return;
            var banner = document.getElementById('realtimeNotifBanner');
            var avatar = document.getElementById('realtimeNotifAvatar');
            var userEl = document.getElementById('realtimeNotifUser');
            var actionEl = document.getElementById('realtimeNotifAction');
            if (!banner || !avatar || !userEl || !actionEl) return;

            var dispName = notif.name || notif.username || 'Seseorang';
            avatar.src = notif.profile_pic || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(dispName) + '&background=ff6b00&color=ffffff';
            userEl.textContent = dispName;

            var actionText = 'berinteraksi denganmu';
            if (notif.type === 'like') actionText = 'menyukai postinganmu';
            else if (notif.type === 'comment') actionText = 'mengomentari postinganmu';
            else if (notif.type === 'follow') actionText = 'mulai mengikutimu';
            actionEl.textContent = actionText;

            banner.classList.add('show');
            setTimeout(function () { banner.classList.remove('show'); }, 4000);
        }

        function refreshNotificationBadge() {
            fetch('{{ route('api.notifications.realtime') }}', {
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) {
                var badge = document.getElementById('notif-badge');
                if (!data) return;

                if (badge) {
                    var count = Number(data.unread_count || 0);
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.style.display = count > 0 ? 'inline-block' : 'none';
                }

                if (data.latest && data.latest.id) {
                    if (lastKnownNotifId !== null && data.latest.id > lastKnownNotifId) {
                        showRealtimeBanner(data.latest);
                    }
                    lastKnownNotifId = Math.max(lastKnownNotifId || 0, data.latest.id);
                } else if (lastKnownNotifId === null) {
                    lastKnownNotifId = 0;
                }
            })
            .catch(function () {});
        }

        document.addEventListener('DOMContentLoaded', function () {
            refreshNotificationBadge();
            setInterval(refreshNotificationBadge, 15000);
        });
    </script>
    @stack('scripts')
</body>
</html>
