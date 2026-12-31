@php
    $adminUser = Auth::guard('admin')->user();
    $adminAvatarUrl = $adminUser?->profile?->avatar_url;
    $adminHomeUrl = $adminUser?->can('dashboard.view_analytics')
        ? route('dashboard.analytics')
        : ($adminUser?->can('dashboard.view_sales') ? route('dashboard.sales') : route('user.profile'));
@endphp

<div class="header-container container-xxl">
    <header class="header navbar navbar-expand-sm expand-header">

        <a href="javascript:void(0);" class="sidebarCollapse" data-placement="bottom">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-menu"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
        </a>

        <ul class="navbar-item theme-brand flex-row text-center kandura-topbar-brand">
            <li class="nav-item theme-logo">
                <a href="{{ $adminHomeUrl }}" aria-label="Kandura Atelier home">
                    <span class="kandura-brand-mark" aria-hidden="true">K</span>
                </a>
            </li>
            <li class="nav-item theme-text">
                <a href="{{ $adminHomeUrl }}" class="nav-link">
                    <span class="kandura-brand-name">{{ __('menu.brand_name') }}</span>
                </a>
            </li>
        </ul>

        <ul class="navbar-item flex-row ms-lg-auto ms-0 action-area">

            <li class="nav-item dropdown language-dropdown">
                <a href="javascript:void(0);" class="nav-link dropdown-toggle" id="language-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="kandura-language-pill">{{ strtoupper(App::getLocale()) }}</span>
                </a>
                <div class="dropdown-menu position-absolute" aria-labelledby="language-dropdown">
                    <a class="dropdown-item d-flex" href="{{ route('language',['locale'=>'en']) }}"><span class="kandura-language-option-code">EN</span><span class="align-self-center">{{ __("menu.English") }}</span></a>
                    <a class="dropdown-item d-flex" href="{{ route('language', ['locale'=>'ar']) }}"><span class="kandura-language-option-code">AR</span><span class="align-self-center">{{ __("menu.Arabic") }}</span></a>
                </div>
            </li>

             <li class="nav-item theme-toggle-item">
                <a href="javascript:void(0);" class="nav-link theme-toggle">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-moon dark-mode"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-sun light-mode"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
                </a>
            </li>

            <li class="nav-item dropdown notification-dropdown">
                <a href="javascript:void(0);" class="nav-link dropdown-toggle" id="notificationDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-bell"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    @if(isset($unreadCount) && $unreadCount > 0)
                        <span class="badge badge-success"></span>
                    @endif
                </a>

                <div class="dropdown-menu position-absolute" aria-labelledby="notificationDropdown">
                    <div class="drodpown-title message">
                        <h6 class="d-flex justify-content-between">
                            <span class="align-self-center">{{ __('menu.notifications') ?? 'Notifications' }}</span>
                            <span class="badge badge-primary">{{ $unreadCount ?? 0 }} {{ __('menu.unread') ?? 'Unread' }}</span>
                        </h6>
                    </div>

                    <div class="notification-scroll">
                        @forelse($navbarNotifications ?? [] as $notification)
                        <div class="dropdown-item">
                            <div class="media server-log">
                                @php
                                    $iconColor = match($notification->data['type'] ?? 'info') {
                                        'success' => 'text-success',
                                        'warning' => 'text-warning',
                                        'danger' => 'text-danger',
                                        default => 'text-primary'
                                    };
                                @endphp

                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-bell {{ $iconColor }}"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>

                                <div class="media-body">
                                    <div class="data-info">
                                        <h6 class="">{{ $notification->data['title'] ?? 'Notification' }}</h6>
                                        <p class="">{{ $notification->created_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="dropdown-item">
                            <div class="media">
                                <div class="media-body">
                                    <p class="text-center p-3">{{ __('menu.no_notifications') ?? 'No new notifications' }}</p>
                                </div>
                            </div>
                        </div>
                        @endforelse

                        <div class="dropdown-item d-flex justify-content-between p-2">
                             {{-- Protect 'View All' link --}}
                             @can('notifications.view')
                                 <a href="{{ route('admin.notifications.index') }}" class="btn btn-secondary btn-sm flex-grow-1 me-1">{{ __('menu.view_all') ?? 'View All' }}</a>
                             @else
                                 <button class="btn btn-secondary btn-sm flex-grow-1 me-1" disabled>{{ __('menu.view_all') ?? 'View All' }}</button>
                             @endcan

                             @if(isset($unreadCount) && $unreadCount > 0)
                                 {{-- Usually marking read requires manage/update permission --}}
                                 @can('notifications.mark_read')
                                     <form action="{{ route('admin.notifications.readAll') }}" method="POST" class="flex-grow-1 ms-1">
                                         @csrf
                                         <button type="submit" class="btn btn-outline-primary btn-sm w-100">{{ __('menu.mark_read') }}</button>
                                     </form>
                                 @endcan
                             @endif
                        </div>
                    </div>
                </div>
            </li>

            <li class="nav-item dropdown user-profile-dropdown  order-lg-0 order-1">
                <a href="javascript:void(0);" class="nav-link dropdown-toggle user" id="userProfileDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <div class="avatar-container">
                        <div class="avatar avatar-sm avatar-indicators avatar-online">
                            @if($adminAvatarUrl)
                                <img alt="{{ $adminUser?->name ?? 'Admin' }}" src="{{ $adminAvatarUrl }}" class="rounded-circle">
                            @else
                                <span class="kandura-user-avatar-fallback" role="img" aria-label="{{ $adminUser?->name ?? 'Admin' }}">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($adminUser?->name ?? 'K', 0, 1)) }}
                                </span>
                            @endif
                        </div>
                    </div>
                </a>
                 <div class="dropdown-menu position-absolute" aria-labelledby="userProfileDropdown">
                    <div class="user-profile-section">
                        <div class="media mx-auto">
                            <div class="emoji me-2">
                                &#x1F44B;
                            </div>
                            <div class="media-body">
                                <h5>{{ Auth::guard('admin')->user()->name ?? 'Admin' }}</h5>
                                <p>{{ Auth::guard('admin')->user()->getRoleNames()->first() ?? 'Staff' }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown-item">
                        <a href="{{ route('user.profile') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-user"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>{{ __('menu.profile') ?? 'Profile' }}</span>
                        </a>
                    </div>

                    {{-- Protect 'Inbox' link which leads to notification index --}}
                    @can('notifications.view')
                    <div class="dropdown-item">
                        <a href="{{ route('admin.notifications.index') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-inbox"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                            <span>{{ __('menu.inbox') ?? 'Inbox' }}</span>
                        </a>
                    </div>
                    @endcan

                    <div class="dropdown-item">
                        <a href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-log-out"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>{{ __('menu.logout') ?? 'Log Out' }}</span>
                        </a>
                        <form id="logout-form" class="d-none" action="{{ route('logout') }}" method="POST">
                            @csrf
                        </form>
                    </div>
                </div>
            </li>
        </ul>
    </header>
</div>
