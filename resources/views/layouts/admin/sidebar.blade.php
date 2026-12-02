<aside id="sidebar" aria-label="Admin navigation">
    <a class="admin-brand" href="{{ route('admin.dashboard') }}">
        <span class="brand-mark"><img src="{{ asset('img/logo-rm.png') }}" alt=""></span>
        <span class="menu-text brand-copy">
            <strong>NR <span>FITNESS</span></strong>
            <small>ADMIN CONSOLE</small>
        </span>
    </a>

    <div class="sidebar-caption menu-text">WORKSPACE</div>
    <ul class="sidebar-menu">
        <li class="{{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
            <a href="{{ route('admin.dashboard') }}">
                <i class="bi bi-grid-1x2"></i><span class="menu-text">Overview</span>
            </a>
        </li>
        <li class="{{ request()->routeIs('admin.user-management*') ? 'active' : '' }}">
            <a href="{{ route('admin.user-management.index') }}">
                <i class="bi bi-people"></i><span class="menu-text">Users</span>
            </a>
        </li>
        <li class="{{ request()->routeIs('admin.attendance*') ? 'active' : '' }}">
            <a href="{{ route('admin.attendance.index') }}">
                <i class="bi bi-calendar-check"></i><span class="menu-text">Attendance</span>
            </a>
        </li>
        <li class="{{ request()->routeIs('admin.renewals*') ? 'active' : '' }}">
            <a href="{{ route('admin.renewals.index') }}">
                <i class="bi bi-arrow-repeat"></i><span class="menu-text">Renewal follow-ups</span>
            </a>
        </li>
        @if ((int) Auth::user()->role === 1)
            <li class="{{ request()->routeIs('admin.reports*') ? 'active' : '' }}">
                <a href="{{ route('admin.reports.index') }}"><i class="bi bi-bar-chart-line"></i><span class="menu-text">Reports</span></a>
            </li>
        @endif
        @if ((int) Auth::user()->role === 1)<li class="{{ request()->routeIs('admin.membership-plans*', 'admin.membership-offers*') ? 'active' : '' }}">
            <a href="{{ route('admin.membership-plans.index') }}">
                <i class="bi bi-card-checklist"></i><span class="menu-text">Membership</span>
            </a>
        </li>
        <li class="{{ request()->routeIs('admin.trainers*') ? 'active' : '' }}">
            <a href="{{ route('admin.trainers.index') }}">
                <i class="bi bi-person-badge"></i><span class="menu-text">Trainers</span>
            </a>
        </li>
        <li class="{{ request()->routeIs('admin.workouts*') ? 'active' : '' }}">
            <a href="{{ route('admin.workouts.index') }}">
                <i class="bi bi-activity"></i><span class="menu-text">Workouts</span>
            </a>
        </li>
        <li class="{{ request()->routeIs('admin.badges*') ? 'active' : '' }}">
            <a href="{{ route('admin.badges.index') }}">
                <i class="bi bi-award"></i><span class="menu-text">Badges</span>
            </a>
        </li>@endif
    </ul>

    <div class="sidebar-footer">
        <div class="admin-profile">
            <span class="profile-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
            <span class="menu-text profile-copy">
                <strong>{{ Auth::user()->name }}</strong>
                <small>Administrator</small>
            </span>
        </div>
        @if ((int) Auth::user()->role === 1)<a class="sidebar-logout" href="{{ route('admin.profile.index') }}">
            <i class="bi bi-person"></i><span class="menu-text">My profile</span>
        </a>@endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="sidebar-logout" type="submit">
                <i class="bi bi-box-arrow-right"></i><span class="menu-text">Sign out</span>
            </button>
        </form>
    </div>
</aside>
