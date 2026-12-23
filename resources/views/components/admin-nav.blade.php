
<nav class="nav">

    <a href="{{ route('admin.index') }}"
       class="{{ request()->routeIs('admin.index') ? 'active' : '' }}">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
        </span>
        <span class="nav-label">Home</span>
    </a>

    <a href="{{ route('admin.videos') }}"
       class="{{ request()->routeIs('admin.videos*') ? 'active' : '' }}">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2"/>
                <circle cx="15" cy="10" r="4"/>
            </svg>
        </span>
        <span class="nav-label">Video Library</span>
    </a>

    <a href="{{ route('admin.actresses') }}"
       class="{{ request()->routeIs('admin.actresses*') ? 'active' : '' }}">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 7v5l5 5"/>
                <path d="M19 4v6h-5.7l-1.6-6H5.7l-1.6 6H3v6h5.7l1.6-6H5.7l1.6 6H12v-4z"/>
            </svg>
        </span>
        <span class="nav-label">Actress</span>
    </a>

    <a href="/api/codes" target="_blank">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="16 18 22 12 16 6"/>
                <polyline points="8 6 2 12 8 18"/>
            </svg>
        </span>
        <span class="nav-label">API</span>
    </a>

    <a href="{{ route('admin.logout') }}" class="keluar">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </span>
        <span class="nav-label">Keluar</span>
    </a>

</nav>

<style>
    .nav {
        display: flex;
        gap: 8px;
        padding: 8px;
        border: 1px solid var(--border-card);
        background: var(--bg-surface);
        border-radius: var(--radius-card);
        flex-wrap: wrap;
        align-items: center;
        margin-bottom: 20px;
    }

    .nav a,
    .nav button {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 13px;
        border-radius: var(--radius-item);
        color: var(--text-muted);
        font-weight: 500;
        font-size: 14px;
        transition: all 150ms ease;
        cursor: pointer;
        background: none;
        border: 0;
        text-decoration: none;
    }

    .nav a:hover,
    .nav button:hover {
        background: var(--bg-page);
        color: var(--text-primary);
    }

    .nav a.active {
        background: var(--primary);
        color: #fff;
    }

    .nav .nav-icon svg {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
    }

    .nav .keluar {
        margin-left: auto;
        color: var(--danger);
    }

    .nav .keluar:hover {
        background: var(--danger-soft);
        color: var(--danger);
    }

    @media(max-width: 640px) {
        .nav .nav-label {
            display: none;
        }

        .nav a,
        .nav button {
            padding: 8px 10px;
            font-size: 13px;
            gap: 6px;
        }
    }
</style>
