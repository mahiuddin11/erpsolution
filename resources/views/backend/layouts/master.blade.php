<!doctype html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>@yield('title', 'Wtbl')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- PWA 2026-11-29 --}}
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-180.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WTBL">


    @include('backend.layouts.partials.styles')
    @yield('styles')
    <script src="{{ asset('backend/jquery.min.js') }}"></script>
</head>

<body class="sidebar-mini skin-purple-light sidebar-mini layout-fixed  text-sm">
    <?php
    $companyDetails = DB::table('companies')->where('status', 'Active')->orderBy('id', 'DESC')->first();
    ?>
    @include('backend.layouts.partials.alertmessage')
    @include('backend.layouts.partials.header')
    @include('backend.layouts.partials.sidebar')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        @yield('navbar-content')
        <section class="content">
            <div class="container-fluid">
                @yield('admin-content')
            </div>
        </section>
    </div>


    @include('backend.layouts.partials.footer')
    @include('backend.layouts.partials.alertmessage')
    @include('backend.layouts.partials.scripts')
    @include('backend.layouts.partials.messages')

    @yield('scripts')

    {{-- PWA service worker 2026-11-29 --}}
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').catch(function() {});
            });
        }
    </script>

</body>

</html>
