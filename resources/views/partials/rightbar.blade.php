@php
    $user = auth()->user();
    $leaders = (\App\Services\LeaderboardService::top(5));
@endphp

<aside class="sidebar-right">
    <div class="search-bar-desktop" style="position: relative; z-index: 500;">
        <i class="fas fa-search"></i>
        <input type="text" id="rightbar-search-input" placeholder="Search Glow-in users..." autocomplete="off">
        <div id="rightbar-search-dropdown" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border-radius:16px;box-shadow:0 12px 35px rgba(0,0,0,.18);margin-top:8px;max-height:320px;overflow-y:auto;border:1px solid #E5E7EB;padding:8px 0;text-align:left;"></div>
    </div>

    @if ($user?->isPostinger())
    <div class="leaderboard-card">
        <h3>Leaderboard</h3>
        <ul class="leaderboard-list">
            @forelse ($leaders as $leader)
                <li class="leaderboard-item" style="cursor:pointer;" onclick="window.location.href='{{ route('profile.show', $leader->username) }}'">
                    <span class="rank-number">{{ $loop->iteration }}</span>
                    <img src="{{ $leader->profile_pic }}" alt="{{ $leader->name ?: $leader->username }}">
                    <span class="name">{{ $leader->name ?: $leader->username }}</span>
                    <span class="points">{{ $leader->points }} pts</span>
                </li>
            @empty
                <p class="empty-state">Belum ada data</p>
            @endforelse
        </ul>
        <a href="{{ route('leaderboard.page') }}" class="view-full">View Full Leaderboard</a>
    </div>
    @endif
</aside>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('rightbar-search-input');
    const searchDrop = document.getElementById('rightbar-search-dropdown');
    let searchTimer = null;

    if (!searchInput || !searchDrop) return;

    searchInput.addEventListener('input', function (event) {
        const value = event.target.value.trim();
        clearTimeout(searchTimer);

        if (!value) {
            searchDrop.style.display = 'none';
            searchDrop.innerHTML = '';
            return;
        }

        searchTimer = setTimeout(function () {
            fetch('{{ route('api.users') }}?search=' + encodeURIComponent(value), {
                headers: { 'Accept': 'application/json' }
            })
            .then(function (response) { return response.json(); })
            .then(function (users) {
                searchDrop.innerHTML = '';
                searchDrop.style.display = 'block';

                if (!Array.isArray(users) || users.length === 0) {
                    searchDrop.innerHTML = '<div style="padding:12px 16px;font-size:13px;color:#6B7280;text-align:center;">Pengguna tidak ditemukan</div>';
                    return;
                }

                users.forEach(function (user) {
                    const link = document.createElement('a');
                    link.href = '/u/' + encodeURIComponent(user.username);
                    link.style.cssText = 'display:flex;align-items:center;gap:12px;padding:10px 16px;text-decoration:none;color:#111827;';
                    link.innerHTML = '<img src="' + user.profile_pic + '" alt="" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">'
                        + '<div><div style="font-weight:600;font-size:13px;">' + (user.name || user.username) + '</div>'
                        + '<div style="font-size:12px;color:#6B7280;">@' + user.username + '</div></div>';
                    searchDrop.appendChild(link);
                });
            })
            .catch(function () {
                searchDrop.style.display = 'none';
            });
        }, 250);
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.search-bar-desktop')) {
            searchDrop.style.display = 'none';
        }
    });
});
</script>
@endpush
