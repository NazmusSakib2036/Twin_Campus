<header class="tc-topbar">
    <!-- Left: Mobile Toggle & Global Search -->
    <div style="display: flex; align-items: center; gap: 1rem; flex: 1; max-width: 500px;">
        <!-- Universal Sidebar Toggle (Mobile-Only in Topbar to Prevent Dual-Toggle in Desktop Header) -->
        <button id="topbar-sidebar-toggle" type="button" class="tc-btn tc-btn-outline tc-btn-sm tc-topbar-sidebar-toggle" style="padding: 0.4rem 0.55rem; border: 1px solid var(--border-subtle); border-radius: 8px; color: var(--text-muted); cursor: pointer; align-items: center; justify-content: center; flex-shrink: 0;" title="Toggle Navigation Menu">
            <i data-lucide="menu" style="width: 18px; height: 18px;"></i>
        </button>

        <!-- Global Search Bar -->
        <form action="{{ route('search') }}" method="GET" style="width: 100%; position: relative;">
            <i data-lucide="search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-muted); pointer-events: none;"></i>
            <input type="text" name="q" placeholder="Global search: Students, Teachers, Official IDs, Courses, Rooms..." value="{{ request('q') }}" class="tc-input" style="padding-left: 2.3rem; height: 38px; font-size: 0.85rem; background: var(--bg-card-hover);">
        </form>
    </div>

    <!-- Right: Theme Switcher, Notifications, User Menu -->
    <div style="display: flex; align-items: center; gap: 1rem;">
        <!-- Theme Switcher Pill Group -->
        <div style="display: inline-flex; background: var(--bg-card-hover); border: 1px solid var(--border-subtle); border-radius: 20px; padding: 2px;">
            <button type="button" onclick="window.TwinCampusTheme.applyTheme('light')" data-theme-btn="light" title="Light Theme" style="background: transparent; border: none; padding: 4px 8px; border-radius: 14px; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;">
                <i data-lucide="sun" style="width: 15px; height: 15px;"></i>
            </button>
            <button type="button" onclick="window.TwinCampusTheme.applyTheme('dark')" data-theme-btn="dark" title="Dark Theme" style="background: transparent; border: none; padding: 4px 8px; border-radius: 14px; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;">
                <i data-lucide="moon" style="width: 15px; height: 15px;"></i>
            </button>
            <button type="button" onclick="window.TwinCampusTheme.applyTheme('system')" data-theme-btn="system" title="System Match" style="background: transparent; border: none; padding: 4px 8px; border-radius: 14px; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;">
                <i data-lucide="laptop" style="width: 15px; height: 15px;"></i>
            </button>
        </div>

        <!-- Notification Bell -->
        @php
            $unreadNotifications = auth()->user()->notifications()->where('is_read', false)->take(5)->get();
            $unreadCount = auth()->user()->notifications()->where('is_read', false)->count();
        @endphp
        <div style="position: relative;" x-data="{ open: false }">
            <button @click="open = !open" class="tc-btn tc-btn-outline" style="width: 38px; height: 38px; padding: 0; border-radius: 50%; position: relative;">
                <i data-lucide="bell" style="width: 18px; height: 18px; color: var(--text-muted);"></i>
                @if($unreadCount > 0)
                    <span style="position: absolute; top: -2px; right: -2px; background: var(--accent-danger); color: white; width: 18px; height: 18px; border-radius: 50%; font-size: 0.65rem; font-weight: 700; display: flex; align-items: center; justify-content: center; border: 2px solid var(--bg-topbar);">
                        {{ $unreadCount }}
                    </span>
                @endif
            </button>

            <!-- Notifications Dropdown -->
            <div x-show="open" @click.outside="open = false" style="position: absolute; right: 0; top: 48px; width: 340px; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 12px; box-shadow: var(--shadow-xl); z-index: 50; overflow: hidden; display: none;" :style="{ display: open ? 'block' : 'none' }">
                <div style="padding: 0.85rem 1rem; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-weight: 700; font-size: 0.85rem;">Notifications</span>
                    @if($unreadCount > 0)
                        <form action="{{ route('notifications.read-all') }}" method="POST">
                            @csrf
                            <button type="submit" style="background: none; border: none; color: var(--primary); font-size: 0.75rem; cursor: pointer; font-weight: 600;">Mark all read</button>
                        </form>
                    @endif
                </div>
                <div style="max-height: 320px; overflow-y: auto;">
                    @forelse($unreadNotifications as $notif)
                        <a href="{{ route('notifications.open', $notif) }}" style="display: block; padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-subtle); color: var(--text-main); font-size: 0.825rem; text-decoration: none;">
                            <div style="font-weight: 600; color: var(--primary);">{{ $notif->title }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem;">{{ $notif->message }}</div>
                            <div style="font-size: 0.65rem; color: var(--text-subtle); margin-top: 0.3rem;">{{ $notif->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <div style="padding: 2rem 1rem; text-align: center; color: var(--text-subtle); font-size: 0.85rem;">
                            No new notifications
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div style="position: relative;" x-data="{ profileOpen: false }">
            <button @click="profileOpen = !profileOpen" style="display: flex; align-items: center; gap: 0.6rem; background: var(--bg-card-hover); border: 1px solid var(--border-subtle); padding: 4px 10px 4px 4px; border-radius: 30px; cursor: pointer; color: var(--text-main);">
                @if(auth()->user()->avatar_url)
                    <img src="{{ asset(auth()->user()->avatar_url) }}" alt="{{ auth()->user()->name }}" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                @else
                    <div style="width: 30px; height: 30px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem;">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                @endif
                <div style="text-align: left; line-height: 1.2;">
                    <div style="font-size: 0.8rem; font-weight: 700; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        {{ auth()->user()->name }}
                    </div>
                    <div style="font-size: 0.68rem; color: var(--primary); font-weight: 600; text-transform: capitalize; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        {{ auth()->user()->role_name }}
                    </div>
                </div>
                <i data-lucide="chevron-down" style="width: 14px; height: 14px; color: var(--text-muted);"></i>
            </button>

            <!-- Dropdown Menu -->
            <div x-show="profileOpen" @click.outside="profileOpen = false" style="position: absolute; right: 0; top: 48px; width: 240px; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 12px; box-shadow: var(--shadow-xl); z-index: 50; overflow: hidden; display: none;" :style="{ display: profileOpen ? 'block' : 'none' }">
                <div style="padding: 1rem; border-bottom: 1px solid var(--border-subtle);">
                    <div style="font-weight: 700; font-size: 0.9rem;">{{ auth()->user()->name }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ auth()->user()->email }}</div>
                    <div style="margin-top: 0.4rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                        <span class="tc-badge tc-badge-primary" style="font-size: 0.7rem; font-weight: 600;">{{ auth()->user()->role_name }}</span>
                        @if(auth()->user()->official_id)
                            <span class="tc-badge tc-badge-success" style="font-family: monospace; font-size: 0.7rem;">{{ auth()->user()->official_id }}</span>
                        @else
                            <span class="tc-badge tc-badge-warning" style="font-size: 0.7rem;">Verification Pending</span>
                        @endif
                    </div>
                </div>
                <div style="padding: 0.4rem;">
                    <a href="{{ route('profile.index') }}" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.5rem 0.75rem; border-radius: 6px; color: var(--text-main); font-size: 0.85rem;" class="tc-nav-link">
                        <i data-lucide="user" style="width: 16px; height: 16px;"></i> My Profile
                    </a>
                    <a href="{{ route('digital-id.index') }}" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.5rem 0.75rem; border-radius: 6px; color: var(--text-main); font-size: 0.85rem;" class="tc-nav-link">
                        <i data-lucide="credit-card" style="width: 16px; height: 16px;"></i> Digital ID Card
                    </a>
                    <a href="{{ route('face-auth.index') }}" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.5rem 0.75rem; border-radius: 6px; color: var(--text-main); font-size: 0.85rem;" class="tc-nav-link">
                        <i data-lucide="scan-face" style="width: 16px; height: 16px;"></i> Face Verification
                    </a>
                </div>
                <div style="padding: 0.4rem; border-top: 1px solid var(--border-subtle);">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" style="width: 100%; display: flex; align-items: center; gap: 0.6rem; padding: 0.5rem 0.75rem; border-radius: 6px; color: var(--accent-danger); font-size: 0.85rem; background: none; border: none; cursor: pointer; text-align: left; font-weight: 600;">
                            <i data-lucide="log-out" style="width: 16px; height: 16px;"></i> Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

