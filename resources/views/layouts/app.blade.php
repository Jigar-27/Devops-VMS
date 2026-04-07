<!doctype html>
<html lang="en" class="layout-wide customizer-hide" data-assets-path="{{ asset('metronic/assets') }}/"
    data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Dashboard') }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('metronic/assets/img/favicon/favicon.ico') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Boxicons -->
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />



    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('metronic/assets/vendor/css/core.css') }}">
    <link rel="stylesheet" href="{{ asset('metronic/assets/css/demo.css') }}">
    <link rel="stylesheet" href="{{ asset('metronic/assets/vendor/css/pages/page-auth.css') }}">

    <!-- Vendors -->
    <link rel="stylesheet" href="{{ asset('metronic/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}">

    <!-- Helpers -->
    <script src="{{ asset('metronic/assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('metronic/assets/js/config.js') }}"></script>
    @stack('styles')
</head>

<body>

    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">

            {{-- Sidebar --}}
            @include('layouts.sidebar')

            {{-- Layout page --}}
            <div class="layout-page">

                {{-- Navbar --}}
                @include('layouts.navigation')

                {{-- Content wrapper --}}
                <div class="content-wrapper">

                    <div class="container-xxl flex-grow-1 container-p-y">
                        @yield('content')
                    </div>

                    {{-- Footer (optional) --}}
                    <footer class="content-footer footer bg-footer-theme">
                        <div class="container-xxl">
                            <div class="footer-container d-flex align-items-center justify-content-between py-4">
                                <span class="text-muted">
                                    © {{ date('Y') }} {{ config('app.name') }}
                                </span>
                            </div>
                        </div>
                    </footer>

                </div>
            </div>
        </div>
    </div>

    <!-- Core JS -->
    <script src="{{ asset('metronic/assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/js/menu.js') }}"></script>
    <script src="{{ asset('metronic/assets/js/main.js') }}"></script>
    <script src="{{ asset('js/form-validation.js') }}"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>


    @stack('scripts')
    @yield('scripts')

</body>

</html>