<header>
    <nav class="navbar navbar-expand-lg header-transparent bg-transparent border-bottom border-color-transparent-dark-very-light disable-fixed">
        <div class="container-fluid align-items-center">
            <div class="col-auto d-flex align-items-center">
                <a class="navbar-brand lbf-logo" href="{{ request()->routeIs('home') ? '#top' : route('home') }}" title="{{ $lbf['name'] }}">
                    @include('front.partials.logo')
                </a>
            </div>
            <div class="col-auto me-0 sm-me-auto border-start border-color-transparent-dark-very-light ms-35px xs-ms-0">
                <div class="header-icon">
                    <div class="header-push-button hamburger-push-button icon xs-pe-50px">
                        <div class="push-button">
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                            <b class="push-button-text alt-font text-uppercase text-dark-gray position-absolute top-10px right-minus-50px">Menu</b>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-auto ms-auto align-items-center d-none d-sm-flex gap-2">
                <div class="header-button">
                    @auth
                        @if (auth()->user()->hasRole('member'))
                            <a href="{{ route('filament.member.pages.dashboard') }}" class="btn btn-very-small btn-transparent-dark-gray btn-round-edge me-5px">Panel Member</a>
                            <a href="{{ route('filament.member.pages.change-package') }}" class="btn btn-very-small btn-base-color btn-round-edge btn-box-shadow">Kelola Paket</a>
                        @elseif (auth()->user()->hasRole('trainer'))
                            <a href="{{ url('/pt') }}" class="btn btn-very-small btn-transparent-dark-gray btn-round-edge me-5px">Panel PT</a>
                        @elseif (auth()->user()->hasAnyRole(['super_admin', 'panel_user']))
                            <a href="{{ url('/admin') }}" class="btn btn-very-small btn-transparent-dark-gray btn-round-edge me-5px">Panel Admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="d-inline lbf-logout-form">
                            @csrf
                            <button type="submit" class="btn btn-very-small btn-transparent-dark-gray btn-round-edge me-5px">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('filament.member.auth.login') }}" target="_blank" class="btn btn-very-small btn-transparent-dark-gray btn-round-edge me-5px">Login Member</a>
                        <a href="{{ route('register.index') }}" class="btn btn-very-small btn-base-color btn-round-edge btn-box-shadow">{{ $lbf['cta'] }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>
