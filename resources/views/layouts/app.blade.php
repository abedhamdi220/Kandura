<!DOCTYPE html>

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>
        @isset($title)
        @if ($title !== '')
        {{ $title }}
        @else
        {{ __("menu.Kandura_Store") }}
        @endif
        @endisset
    </title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/kandura-mark.svg') }}">

    @vite(['resources/scss/layouts/horizontal-light-menu/light/loader.scss'])
    @vite(['resources/scss/layouts/horizontal-light-menu/dark/loader.scss'])
    @vite(['resources/layouts/horizontal-light-menu/loader.js'])

    <!-- BEGIN GLOBAL MANDATORY STYLES -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        @if (auth('admin')->check() || Request::routeIs('boxedSignIn'))
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800;900&family=Tajawal:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    @endif

    <link rel="stylesheet" href="{{ asset('plugins/src/bootstrap/css/bootstrap.min.css') }}">


    @if(app()->getLocale() == 'ar')
        <link rel="stylesheet" href="{{ asset('plugins/src/bootstrap/css/bootstrap.rtl.min.css') }}">
    @endif

    @vite(['resources/scss/light/assets/main.scss'])
    @vite(['resources/scss/dark/assets/main.scss'])
    @vite(['resources/scss/light/plugins/perfect-scrollbar/perfect-scrollbar.scss'])
    @vite(['resources/scss/dark/plugins/perfect-scrollbar/perfect-scrollbar.scss'])
    <link rel="stylesheet" href="{{ asset('plugins/src/waves/waves.min.css') }}">

    @vite(['resources/scss/layouts/horizontal-light-menu/light/structure.scss'])
    @vite(['resources/scss/layouts/horizontal-light-menu/dark/structure.scss'])

    <link rel="stylesheet" href="{{ asset('plugins/src/highlight/styles/monokai-sublime.css') }}">
    <!-- Local SweetAlert assets. AOS is optional and intentionally not loaded from a third-party CDN. -->
    <link rel="stylesheet" href="{{ asset('plugins/src/sweetalerts2/sweetalerts2.css') }}">

    @isset($scrollspy)
    @if ($scrollspy)
    @vite(['resources/scss/light/assets/scrollspyNav.scss'])
    @vite(['resources/scss/dark/assets/scrollspyNav.scss'])
    @endif
    @endisset
    <!-- END GLOBAL MANDATORY STYLES -->

    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM STYLES -->
    @yield('styles')
    <!-- END PAGE LEVEL PLUGINS/CUSTOM STYLES -->

    <!-- Load the shared admin identity after page-level styles so it remains consistent. -->
    @if (auth('admin')->check())
        <link href="{{ asset('assets/css/kandura-admin.css') }}" rel="stylesheet">
    @endif
</head>
<body class="
    {{ app()->getLocale() == 'ar' ? 'rtl' : '' }}
    {{ Request::routeIs('error404') ? 'error text-center' : '' }}
    {{ Request::routeIs('maintenance') ? 'maintanence text-center' : '' }}
    {{
        (Request::routeIs('boxedSignIn') ||
        Request::routeIs('boxedSignUp') ||
        Request::routeIs('boxedLockscreen') ||
        Request::routeIs('boxedPasswordReset') ||
        Request::routeIs('boxed2sv')) ? 'form' : ''
    }}
    {{
        (Request::routeIs('coverSignIn') ||
        Request::routeIs('coverSignUp') ||
        Request::routeIs('coverLockscreen') ||
        Request::routeIs('coverPasswordReset') ||
        Request::routeIs('cover2sv')) ? 'form' : ''
    }}
    {{ Request::routeIs('collapsed') ? 'alt-menu' : '' }}
    {{ auth('admin')->check() ? 'kandura-admin-shell' : '' }}
" layout="{{ Request::routeIs('boxed') ? 'boxed' : 'full-width' }}">

    <!-- BEGIN LOADER -->
    <div id="load_screen">
        <div class="loader">
            <div class="loader-content">
                <div class="spinner-grow align-self-center"></div>
            </div>
        </div>
    </div>
    <!-- END LOADER -->

    @isset($simplePage)
    @if ($simplePage)
    @yield('content')
    @else
    @if (!Request::routeIs('blank'))
    <!-- BEGIN NAVBAR -->
    @include('layouts.navbar')
    <!-- END NAVBAR -->
    @endif

    <!-- BEGIN MAIN CONTAINER -->
    <div class="main-container" id="container">
        <div class="overlay"></div>
        <div class="search-overlay"></div>

        @if (!Request::routeIs('blank'))
        <!-- BEGIN SIDEBAR -->
        @include('layouts.sidebar')
        <!-- END SIDEBAR -->
        @endif

        <!-- BEGIN CONTENT AREA -->
        <div id="content" class="main-content {{ Request::routeIs('blank') ? 'ms-0 mt-0' : '' }}">

            @isset($scrollspy)
            @if ($scrollspy)
            <div class="container">
                <div class="container">
                    <div class="middle-content container-xxl p-0">
                        <!-- BEGIN CONTENT -->
                        @yield('content')
                        <!-- END CONTENT -->
                    </div>
                </div>
            </div>
            @else
            <div class="layout-px-spacing">
                <div class="middle-content {{ Request::routeIs('boxed') ? 'container-xxl' : '' }} p-0">
                    @if (!Request::routeIs('blank'))
                    {{-- @include('layouts.secondaryNav') --}}
                    @endif

                    <!-- BEGIN CONTENT -->
                    @yield('content')
                    <!-- END CONTENT -->
                </div>
            </div>
            @endif
            @endisset

            @if (!Request::routeIs('blank'))
            <!-- BEGIN FOOTER -->
            @include('layouts.footer')
            <!-- END FOOTER -->
            @endif
        </div>
        <!-- END CONTENT AREA -->
    </div>
    <!-- END MAIN CONTAINER -->
    @endif
    @endisset

    <!-- BEGIN GLOBAL MANDATORY SCRIPTS -->
    <script src="{{ asset('plugins/src/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('plugins/src/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('plugins/src/mousetrap/mousetrap.min.js') }}"></script>
    <script src="{{ asset('plugins/src/waves/waves.min.js') }}"></script>
    <script src="{{ asset('plugins/src/highlight/highlight.pack.js') }}"></script>

    @if (!isset($simplePage) || ! $simplePage)
        @vite(['resources/layouts/horizontal-light-menu/app.js'])
    @endif

    @isset($scrollspy)
    @if ($scrollspy)
    @vite(['resources/js/scrollspyNav.js'])
    @endif
    @endisset
<script type="module" src="{{ asset('js/firebase-notification.js') }}"></script>

    <!-- Local SweetAlert script; page actions keep native fallbacks when unavailable. -->
    <script src="{{ asset('plugins/src/sweetalerts2/sweetalerts2.min.js') }}"></script>
    <!-- END GLOBAL MANDATORY SCRIPTS -->

    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
    @yield('scripts')
    <!-- END PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
</body>
</html>
