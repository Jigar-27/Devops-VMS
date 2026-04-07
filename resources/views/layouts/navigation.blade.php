<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme"
    id="layout-navbar">

    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
            <i class="icon-base bx bx-menu icon-md"></i>
        </a>
    </div>

    <div class="navbar-nav-right d-flex align-items-center justify-content-end" id="navbar-collapse">


        {{-- User --}}
        <ul class="navbar-nav flex-row align-items-center ms-auto">

            @php
                $notifications = collect();
                $notificationCount = 0;

                // Only check notifications if the user is logged in via the default 'web' guard
                // Visitors generally don't have this role or notification system
                if (auth()->check() && auth()->user()->hasRole('ASSISTANT')) {
                    $notifications = auth()->user()->unreadNotifications;
                    $notificationCount = $notifications->count();
                }
            @endphp

            @if (auth()->user()?->hasRole('ASSISTANT'))
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" href="#" id="navbarNotifications" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="icon-base bx bx-bell icon-md"></i>
                        @if ($notificationCount > 0)
                            <span
                                class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                        @endif
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarNotifications"
                        style="min-width: 300px;">
                        <li class="dropdown-header">Notifications ({{ $notificationCount }})</li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        @forelse($notifications as $notification)
                            <li>
                                <a href="{{ route('notification.redirect', [
                                    'highlight' => $notification->data['visit_id'],
                                    'notification' => $notification->id,
                                ]) }}"
                                    class="dropdown-item">
                                    <div class="d-flex align-items-start">
                                        <div class="flex-grow-1">
                                            <strong>{{ $notification->data['visitor_name'] ?? 'Visitor' }}</strong><br>
                                            <small class="text-muted">{{ $notification->data['message'] ?? '' }}</small><br>
                                            <small
                                                class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                                        </div>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                        @empty
                            <li class="dropdown-item text-center text-muted">No new notifications</li>
                        @endforelse
                    </ul>
                </li>
            @endif

            <li class="nav-item dropdown-user dropdown">
                <a class="nav-link p-0" href="#" data-bs-toggle="dropdown">
                    @php
                        // ✅ FIX: Check both 'web' (Admin) and 'visitor' guards
                        $currentUser = auth()->user() ?? auth()->guard('visitor')->user();
                        $userName = $currentUser->name ?? 'User';

                        $initials = collect(explode(' ', trim($userName)))
                            ->filter()
                            ->take(2)
                            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('');

                        if ($initials === '') {
                            $initials = 'U';
                        }

                        $hash = crc32($userName);
                        $colors = [
                            'bg-label-primary',
                            'bg-label-success',
                            'bg-label-info',
                            'bg-label-warning',
                            'bg-label-danger',
                            'bg-label-secondary',
                        ];
                        $colorClass = $colors[$hash % count($colors)];
                    @endphp

                    <div class="avatar">
                        <span class="avatar-initial rounded-circle {{ $colorClass }}">{{ $initials }}</span>
                    </div>
                </a>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-item-text">
                        {{-- ✅ FIX: Use the $userName variable we calculated above --}}
                        <strong>{{ $userName }}</strong>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('profile.edit') }}">
                            <i class="bx bx-user me-2"></i> {{ __('nav.profile') }}
                        </a>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item">
                                <i class="bx bx-power-off me-2"></i> {{ __('nav.logout') }}
                            </button>
                        </form>
                    </li>
                </ul>
            </li>

        </ul>

    </div>
</nav>