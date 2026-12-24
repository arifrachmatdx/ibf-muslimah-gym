<!doctype html>
<html class="no-js" lang="id">
    @include('front.partials.head')
    <body id="top" data-mobile-nav-style="classic" class="custom-cursor">
        @include('front.partials.page-loader')
        @include('front.partials.cursor')
        @include('front.partials.header')
        @include('front.partials.navbar')

        @yield('content')

        @include('front.partials.footer')
        @include('front.partials.scripts')
        @stack('scripts')
    </body>
</html>
