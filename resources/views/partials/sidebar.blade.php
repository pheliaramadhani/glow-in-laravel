@php
    $user = auth()->user();
    $name = $user?->name ?: ($user?->username ?: 'User');
    $username = $user?->username ?: 'user';
    $avatarFallback = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=ff6b00&color=ffffff';
    $avatar = $user?->profile_pic ?: $avatarFallback;
@endphp

@if ($user?->isSpesialis())
    {{-- Sidebar Spesialis (sama dengan includes/sidebar-spesialis.php) --}}
    <aside class="sidebar-left">
        <div class="logo">
            <i class="fa-solid fa-user-doctor logo-icon"></i>
            <span>Glow-in Specialist</span>
        </div>
        <label for="menu-toggle" class="close-btn" aria-label="Tutup Menu">
            <i class="fas fa-times"></i>
        </label>

        <nav class="nav-menu">
            <a href="{{ route('spesialis.dashboard') }}" class="nav-item {{ request()->routeIs('spesialis.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-gauge"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('spesialis.schedule') }}" class="nav-item {{ request()->routeIs('spesialis.schedule') ? 'active' : '' }}">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Schedule</span>
            </a>
            <a href="{{ route('spesialis.bookings') }}" class="nav-item {{ request()->routeIs('spesialis.bookings') ? 'active' : '' }}">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Bookings</span>
            </a>
            <a href="{{ route('chat.index') }}" class="nav-item {{ request()->routeIs('chat.*') ? 'active' : '' }}">
                <i class="fa-regular fa-envelope"></i>
                <span>Chat</span>
            </a>
        </nav>

        <div class="user-profile-mini sidebar-profile-wrapper" style="position: relative;">
            <img src="{{ $avatar }}" alt="Profile" class="avatar-mini">
            <div class="user-info-mini">
                <div class="name">{{ $name }}</div>
                <div class="handle">{{ '@' . $username }}</div>
            </div>
            <div class="post-dropdown" onclick="event.stopPropagation();">
                <button type="button" class="post-dropdown-btn sidebar-dots-btn" onclick="this.nextElementSibling.classList.toggle('show');">
                    <i class="fa-solid fa-ellipsis menu-dots"></i>
                </button>
                <div class="post-dropdown-content sidebar-dropdown-menu">
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="sidebar-logout-link">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>
@elseif ($user?->isAdmin())
    {{-- Sidebar Admin (sama dengan includes/sidebar-admin.php) --}}
    <aside class="sidebar-left">
        <div class="logo">
            <i class="fa-solid fa-shield-halved logo-icon"></i>
            <span>Glow-in Admin</span>
        </div>
        <label for="menu-toggle" class="close-btn" aria-label="Tutup Menu">
            <i class="fas fa-times"></i>
        </label>

        <nav class="nav-menu">
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-gauge"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.reports') }}" class="nav-item {{ request()->routeIs('admin.reports') ? 'active' : '' }}">
                <i class="fa-solid fa-flag"></i>
                <span>Reports</span>
            </a>
        </nav>

        <div class="user-profile-mini sidebar-profile-wrapper" style="position: relative;">
            <img src="{{ $avatar }}" alt="Profile" class="avatar-mini">
            <div class="user-info-mini">
                <div class="name">{{ $name }}</div>
                <div class="handle">{{ '@' . $username }}</div>
            </div>
            <div class="post-dropdown" onclick="event.stopPropagation();">
                <button type="button" class="post-dropdown-btn sidebar-dots-btn" onclick="this.nextElementSibling.classList.toggle('show');">
                    <i class="fa-solid fa-ellipsis menu-dots"></i>
                </button>
                <div class="post-dropdown-content sidebar-dropdown-menu">
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="sidebar-logout-link">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>
@else
    {{-- Sidebar Postinger (sama dengan includes/sidebar.php) --}}
    <aside class="sidebar-left">
        <div class="logo">
            <i class="fa-solid fa-message logo-icon"></i>
            <span>Glow-in</span>
        </div>
        <label for="menu-toggle" class="close-btn" aria-label="Tutup Menu">
            <i class="fas fa-times"></i>
        </label>

        <nav class="nav-menu">
            <a href="{{ route('home') }}" class="nav-item {{ request()->routeIs('home') ? 'active' : '' }}">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('explore') }}" class="nav-item {{ request()->routeIs('explore') ? 'active' : '' }}">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>Explore</span>
            </a>
            <a href="{{ route('notifications.page') }}" class="nav-item {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <div class="icon-wrapper">
                    <i class="fa-solid fa-bell"></i>
                    <span id="notif-badge" class="badge" style="display: none;">0</span>
                </div>
                <span>Notifications</span>
            </a>
            <a href="{{ route('chat.index') }}" class="nav-item {{ request()->routeIs('chat.*') ? 'active' : '' }}">
                <i class="fa-regular fa-envelope"></i>
                <span>Messages</span>
            </a>
            <a href="{{ route('leaderboard.page') }}" class="nav-item {{ request()->routeIs('leaderboard.*') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-simple"></i>
                <span>Leaderboard</span>
            </a>
            @if ($user?->isPostinger())
                <a href="{{ route('my-bookings') }}" class="nav-item {{ request()->routeIs('my-bookings') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>My Bookings</span>
                </a>
            @endif
            <a href="{{ route('profile.show', $username) }}" class="nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="fa-regular fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
        <a href="{{ route('posts.create') }}" class="post-btn sidebar-post-link"><span>Post</span></a>

        <div class="user-profile-mini sidebar-profile-wrapper" style="position: relative;">
            <img src="{{ $avatar }}" alt="Profile" class="avatar-mini">
            <div class="user-info-mini">
                <div class="name">{{ $name }}</div>
                <div class="handle">{{ '@' . $username }}</div>
            </div>
            <div class="post-dropdown" onclick="event.stopPropagation();">
                <button type="button" class="post-dropdown-btn sidebar-dots-btn" onclick="this.nextElementSibling.classList.toggle('show');">
                    <i class="fa-solid fa-ellipsis menu-dots"></i>
                </button>
                <div class="post-dropdown-content sidebar-dropdown-menu">
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="sidebar-logout-link">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>
@endif
