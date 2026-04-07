@php
    $isWebAdmin = auth()->guard('web')->check() 
        && auth()->user()->hasAnyRole(['SUPER_ADMIN', 'ADMIN']);

    $isWebDataEntry = auth()->guard('web')->check() 
        && auth()->user()->hasAnyRole(['DATA ENTRY','ASSISTANT']);

    $isVisitor = auth()->guard('visitor')->check();
@endphp

<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">

    <div class="app-brand demo">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <span class="app-brand-text demo menu-text fw-bold ms-2 fs-5">
                {{ config('app.name', 'Dashboard') }}
            </span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="bx bx-chevron-left d-block d-xl-none align-middle"></i>
        </a>
    </div>

    <div class="menu-divider mt-0"></div>
    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">

        {{-- ================================================= --}}
        {{--  OPTION 1: MENU FOR ADMIN / STAFF (Non-Visitors)  --}}
        {{-- ================================================= --}}
        @if($isWebAdmin)

            <li class="menu-item {{ (request()->routeIs(['visits.*','documents.*']) 
                || (request()->routeIs('visitor.*') && !request()->routeIs('visitor.index'))) ? 'open active' : '' }}">

                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-user-check"></i>
                    <div>{{ __('sidebar.visitor_management') }}</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visits.today') ? 'active' : '' }}">
                        <a href="{{ route('visits.today') }}" class="menu-link">
                            <i class="bx bx-calendar-check me-2"></i>
                            <div>{{ __('sidebar.todays_visits') }}</div>
                        </a>
                    </li>
                </ul>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visits.visits') ? 'active' : '' }}">
                        <a href="{{ route('visits.visits') }}" class="menu-link">
                            <i class="bx bx-list-check me-2"></i>
                            <div>{{ __('sidebar.visits') }}</div>
                        </a>
                    </li>
                </ul>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visitor.list') ? 'active' : '' }}">
                        <a href="{{ route('visitor.list') }}" class="menu-link">
                            <i class="bx bx-user me-2"></i>
                            <div>{{ __('sidebar.visitors') }}</div>
                        </a>
                    </li>
                </ul>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('documents.index') ? 'active' : '' }}">
                        <a href="{{ route('documents.index') }}" class="menu-link">
                            <i class="bx bx-file me-2"></i>
                            <div>{{ __('sidebar.documents') }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item {{ request()->routeIs(['visitor.index']) ? 'open active' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-edit"></i>
                    <div>{{ __('sidebar.data_entry') }}</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visitor.index') ? 'active' : '' }}">
                        <a href="{{ route('visitor.index') }}" class="menu-link">
                            <i class="bx bx-plus-circle me-2"></i>
                            <div>{{ __('sidebar.add_visits') }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item {{ request()->routeIs(['officials.*','departments.*','floors.*','blocks.*', 'buildings.*']) ? 'open active' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-building-house"></i>
                    <div>{{ __('sidebar.facilities_staff_managemnt') }}</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('officials.*') ? 'active' : '' }}">
                        <a href="{{ route('officials.index') }}" class="menu-link">
                            <i class="bx bx-id-card me-2"></i>
                            <div>{{ __('sidebar.officials') }}</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                        <a href="{{ route('departments.index') }}" class="menu-link">
                            <i class="bx bx-git-branch me-2"></i>
                            <div>{{ __('sidebar.departments') }}</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('floors.*') ? 'active' : '' }}">
                        <a href="{{ route('floors.index') }}" class="menu-link">
                            <i class="bx bx-layer me-2"></i>
                            <div>{{ __('sidebar.floors') }}</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('blocks.*') ? 'active' : '' }}">
                        <a href="{{ route('blocks.index') }}" class="menu-link">
                            <i class="bx bx-grid me-2"></i>
                            <div>{{ __('sidebar.blocks') }}</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('buildings.*') ? 'active' : '' }}">
                        <a href="{{ route('buildings.index') }}" class="menu-link">
                            <i class="bx bx-buildings me-2"></i>
                            <div>{{ __('sidebar.buildings') }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item {{ request()->routeIs(['users.*','roles.*','permissions.*']) ? 'open active' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-user-circle"></i>
                    <div>{{ __('sidebar.user_management') }}</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <a href="{{ route('users.index') }}" class="menu-link">
                            <i class="bx bx-group me-2"></i>
                            <div>{{ __('sidebar.users') }}</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                        <a href="{{ route('roles.index') }}" class="menu-link">
                            <i class="bx bx-key me-2"></i>
                            <div>{{ __('sidebar.roles') }}</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('permissions.*') ? 'active' : '' }}">
                        <a href="{{ route('permissions.index') }}" class="menu-link">
                            <i class="bx bx-shield-quarter me-2"></i>
                            <div>{{ __('sidebar.permissions') }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <div class="menu-bottom">
                <ul class="menu-inner py-1">

                    {{--  DYNAMIC PAGES SECTION  --}}
                    @if(isset($sidebarPages) && count($sidebarPages) > 0)
                        {{-- Optional: Small Header for Pages --}}
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">Pages</span>
                        </li>

                        @foreach($sidebarPages as $page)
                            {{-- Check if this page is active using the slug --}}
                            <li class="menu-item {{ request()->is($page->slug) ? 'active' : '' }}">
                                <a href="{{ route('pages.show', $page->slug) }}" class="menu-link">
                                    {{-- Using a generic file icon --}}
                                    <i class="menu-icon tf-icons bx bx-file-blank"></i>
                                    {{-- Spatie Translatable automatically shows the correct language --}}
                                    <div>{{ $page->title }}</div> 
                                </a>
                            </li>
                        @endforeach
                    @endif
                    {{--  END DYNAMIC PAGES  --}}

                    <li class="menu-item">
                        <a href="{{ route('settings') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-cog"></i>
                            <div>{{ __('sidebar.settings') }}</div>
                        </a>
                    </li>
                </ul>
            </div>

        {{-- =============================== --}}
        {{--  MENU FOR DATA ENTRY ONLY      --}}
        {{-- =============================== --}}
        @elseif($isWebDataEntry)

            <li class="menu-item {{ (request()->routeIs(['visits.*','documents.*']) 
                || (request()->routeIs('visitor.*') && !request()->routeIs('visitor.index'))) ? 'open active' : '' }}">

                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-user-check"></i>
                    <div>{{ __('sidebar.visitor_management') }}</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visits.today') ? 'active' : '' }}">
                        <a href="{{ route('visits.today') }}" class="menu-link">
                            <i class="bx bx-calendar-check me-2"></i>
                            <div>{{ __('sidebar.todays_visits') }}</div>
                        </a>
                    </li>
                </ul>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visits.visits') ? 'active' : '' }}">
                        <a href="{{ route('visits.visits') }}" class="menu-link">
                            <i class="bx bx-list-check me-2"></i>
                            <div>{{ __('sidebar.visits') }}</div>
                        </a>
                    </li>
                </ul>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visitor.list') ? 'active' : '' }}">
                        <a href="{{ route('visitor.list') }}" class="menu-link">
                            <i class="bx bx-user me-2"></i>
                            <div>{{ __('sidebar.visitors') }}</div>
                        </a>
                    </li>
                </ul>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('documents.index') ? 'active' : '' }}">
                        <a href="{{ route('documents.index') }}" class="menu-link">
                            <i class="bx bx-file me-2"></i>
                            <div>{{ __('sidebar.documents') }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="menu-item {{ request()->routeIs(['visitor.index']) ? 'open active' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-edit"></i>
                    <div>{{ __('sidebar.data_entry') }}</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('visitor.index') ? 'active' : '' }}">
                        <a href="{{ route('visitor.index') }}" class="menu-link">
                            <i class="bx bx-plus-circle me-2"></i>
                            <div>{{ __('sidebar.add_visits') }}</div>
                        </a>
                    </li>
                </ul>
            </li>

            <div class="menu-bottom">
                <ul class="menu-inner py-1">
                    <li class="menu-item">
                        <a href="{{ route('settings') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-cog"></i>
                            <div>{{ __('sidebar.settings') }}</div>
                        </a>
                    </li>
                </ul>
            </div>

        {{-- ================================================= --}}
        {{--  OPTION 2: MENU FOR VISITORS ONLY                 --}}
        {{-- ================================================= --}}
        @elseif($isVisitor)
            
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Visitor Panel</span>
            </li>

            <li class="menu-item {{ request()->routeIs('visit.create') ? 'active' : '' }}">
                <a href="{{ route('visit.create') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-plus-circle"></i>
                    <div id="visits_history">{{ __('sidebar.add_new_visit') }}</div>
                </a>
            </li>

            <li class="menu-item {{ request()->routeIs('visits.history') ? 'active' : '' }}">
                <a href="{{ route('visits.history') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-history"></i>
                    <div id="visits_history">{{ __('sidebar.visits_history') }}</div>
                </a>
            </li>

            <div class="menu-bottom">
                <ul class="menu-inner py-1">
                    <li class="menu-item">
                        <a href="{{ route('settings') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-cog"></i>
                            <div>{{ __('sidebar.settings') }}</div>
                        </a>
                    </li>
                </ul>
            </div>

        @endif 

    </ul>
</aside>