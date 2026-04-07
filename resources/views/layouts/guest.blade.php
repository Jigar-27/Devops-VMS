
{{-- <!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Login</title>

        <!-- Bootstrap CSS -->
        <link href="{{ asset('node_modules/bootstrap/dist/css/bootstrap.min.css') }}" rel="stylesheet">

        <!-- Metronic CSS -->
        <link href="{{ asset('metronic/assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet">
        <link href="{{ asset('metronic/assets/css/style.bundle.css') }}" rel="stylesheet">
    </head>

    <body id="kt_body" class="app-blank">

    <div class="d-flex flex-column flex-root" id="kt_app_root">
        {{ $slot }}
    </div>

    <!-- Bootstrap JS -->
    <script src="{{ asset('node_modules/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Metronic JS -->
    <script src="{{ asset('metronic/assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('metronic/assets/js/scripts.bundle.js') }}"></script>

    </body>
</html> --}}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- ================= METRONIC / SNEAT CSS ================= -->
    <link rel="stylesheet" href="{{ asset('metronic/assets/vendor/css/core.css') }}">
    <link rel="stylesheet" href="{{ asset('metronic/assets/vendor/css/theme-default.css') }}">
    <link rel="stylesheet" href="{{ asset('metronic/assets/css/demo.css') }}">

    <!-- Page Auth CSS -->
    <link rel="stylesheet" href="{{ asset('metronic/assets/vendor/css/pages/page-auth.css') }}">
</head>

<body class="bg-body">

    {{ $slot }}

    <!-- ================= METRONIC / SNEAT JS ================= -->
    <script src="{{ asset('metronic/assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('metronic/assets/vendor/js/menu.js') }}"></script>

    <!-- Main JS -->
    <script src="{{ asset('metronic/assets/js/main.js') }}"></script>

</body>
</html>
