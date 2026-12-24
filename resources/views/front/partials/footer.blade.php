<footer class="lbf-footer">
    <div class="container">
        <div class="lbf-footer__main">
            <div class="lbf-footer__brand">
                <a href="{{ request()->routeIs('home') ? '#top' : route('home') }}" class="lbf-footer__logo lbf-logo" title="{{ $lbf['name'] }}">
                    @include('front.partials.logo')
                </a>
                <p class="lbf-footer__tagline">{{ $lbf['tagline'] }}</p>
                <div class="lbf-footer__social">
                    <a href="{{ $lbf['instagram_gym'] }}" target="_blank" rel="noopener" title="Instagram Gym">
                        <i class="fa-brands fa-instagram"></i> {{ $lbf['instagram_gym_handle'] }}
                    </a>
                    <a href="{{ $lbf['instagram_workout'] }}" target="_blank" rel="noopener" title="Instagram Workout">
                        <i class="fa-brands fa-instagram"></i> {{ $lbf['instagram_workout_handle'] }}
                    </a>
                </div>
            </div>

            <div class="lbf-footer__col">
                <h6 class="lbf-footer__heading">Menu</h6>
                <ul class="lbf-footer__links">
                    <li><a href="{{ request()->routeIs('home') ? '#top' : route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('about') }}">Tentang</a></li>
                    <li><a href="{{ route('schedule') }}">Jadwal</a></li>
                    @auth
                        @if (auth()->user()->hasRole('member'))
                            <li><a href="{{ route('filament.member.pages.change-package') }}">Kelola Paket</a></li>
                            <li><a href="{{ route('filament.member.pages.dashboard') }}">Panel Member</a></li>
                        @elseif (auth()->user()->hasRole('trainer'))
                            <li><a href="{{ url('/pt') }}">Panel PT</a></li>
                        @elseif (auth()->user()->hasAnyRole(['super_admin', 'panel_user']))
                            <li><a href="{{ url('/admin') }}">Panel Admin</a></li>
                        @elseif (auth()->user()->hasRole('owner'))
                            <li><a href="{{ url('/owner') }}">Panel Owner</a></li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="d-inline lbf-logout-form">
                                @csrf
                                <button type="submit" class="btn btn-link p-0 border-0 text-start" style="color:inherit;text-decoration:none;background:none;font:inherit;cursor:pointer">Keluar</button>
                            </form>
                        </li>
                    @else
                        <li><a href="{{ route('register.index') }}">Daftar</a></li>
                        <li><a href="{{ route('filament.member.auth.login') }}">Login Member</a></li>
                    @endauth
                    <li><a href="{{ route('contact') }}">Kontak</a></li>
                </ul>
            </div>

            <div class="lbf-footer__col">
                <h6 class="lbf-footer__heading">Hubungi Kami</h6>
                <ul class="lbf-footer__contact">
                    <li><a href="{{ $lbf['phone_link'] }}"><i class="feather icon-feather-phone"></i>{{ $lbf['phone'] }}</a></li>
                    <li><a href="mailto:{{ $lbf['email'] }}"><i class="feather icon-feather-mail"></i>{{ $lbf['email'] }}</a></li>
                    <li><i class="feather icon-feather-map-pin"></i>{{ $lbf['address'] }}</li>
                </ul>
            </div>

            <div class="lbf-footer__col">
                <h6 class="lbf-footer__heading">Jam Operasional</h6>
                <ul class="lbf-footer__hours">
                    <li>{{ $lbf['hours']['weekday'] }}</li>
                    <li>{{ $lbf['hours']['saturday'] }}</li>
                    <li>{{ $lbf['hours']['sunday'] }}</li>
                </ul>
            </div>
        </div>

        <div class="lbf-footer__bottom">
            <p class="mb-0">&copy; {{ date('Y') }} {{ $lbf['copyright'] }}. Hak cipta dilindungi.</p>
            <p class="lbf-footer__staff mb-0">
                Panel internal
                <a href="{{ url('/pt/login') }}">PT</a>
                <span aria-hidden="true">·</span>
                <a href="{{ url('/admin/login') }}">Admin</a>
                <span aria-hidden="true">·</span>
                <a href="{{ url('/owner/login') }}" class="lbf-footer__owner-link" title="Owner">Owner</a>
            </p>
        </div>
    </div>
</footer>

@auth
    <div id="lbf-logout-modal" class="lbf-confirm-modal" aria-hidden="true" role="dialog" aria-labelledby="lbf-logout-modal-title">
        <div class="lbf-confirm-modal__dialog">
            <h3 id="lbf-logout-modal-title" class="lbf-confirm-modal__title">Keluar dari akun?</h3>
            <p class="lbf-confirm-modal__text">Anda yakin ingin keluar dari akun ini?</p>
            <div class="lbf-confirm-modal__actions">
                <button type="button" class="btn btn-medium btn-round-edge btn-transparent-dark-gray" data-lbf-logout-cancel>Batal</button>
                <button type="button" class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow" data-lbf-logout-confirm>Ya, Keluar</button>
            </div>
        </div>
    </div>
@endauth
