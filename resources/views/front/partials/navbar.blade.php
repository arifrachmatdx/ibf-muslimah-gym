<div class="push-menu hamburger-nav header-dark hamburger-menu-half push-menu-left bg-dark-gray md-w-60 sm-w-100" style="background-image: url({{ asset('images/demo-gym-and-fitness-menu-bg.jpg') }})">
    <span class="close-menu text-dark-gray bg-white"><i class="fa-solid fa-xmark"></i></span>
    <div class="d-flex flex-column justify-content-center h-100 ps-19 pe-19 pt-13 pb-13 xl-p-12 sm-p-20px">
        <div>
            <a class="hamburger-logo lbf-logo" href="{{ request()->routeIs('home') ? '#top' : route('home') }}" title="{{ $lbf['name'] }}">
                @include('front.partials.logo')
            </a>
        </div>
        <div class="hamburger-menu menu-list-wrapper w-80 lg-w-100 lg-no-margin sm-mt-auto sm-mb-auto" data-scroll-options='{ "theme": "light" }'>
            <ul class="menu-item-list fw-500 ls-1px">
                @include('front.partials.nav-menu')
            </ul>
        </div>
        <div class="w-90 d-none d-lg-inline-block">
            <div class="row row-cols-1 row-cols-xl-2 menu-address">
                <div class="col">
                    <span class="text-white fs-16 ls-05px">{{ $lbf['name'] }}</span>
                    <div class="h-1px w-90 lg-w-100 bg-white-transparent-extra-light mt-10px mb-10px"></div>
                    <p class="fs-15 lh-26 w-90 xl-w-100">{{ $lbf['address_detail'] }}</p>
                </div>
                <div class="col">
                    <span class="text-white fs-16 ls-05px">Ikuti Kami</span>
                    <div class="h-1px w-90 lg-w-100 bg-white-transparent-extra-light mt-10px mb-10px"></div>
                    <p class="fs-15 lh-28 w-90 xl-w-100 lg-mb-0">
                        <a href="{{ $lbf['instagram_gym'] }}" target="_blank" rel="noopener" class="d-block text-white-hover">{{ $lbf['instagram_gym_handle'] }}</a>
                        <a href="{{ $lbf['instagram_workout'] }}" target="_blank" rel="noopener" class="d-block text-white-hover">{{ $lbf['instagram_workout_handle'] }}</a>
                        <a href="mailto:{{ $lbf['email'] }}" class="d-block text-white-hover">{{ $lbf['email'] }}</a>
                        <a href="{{ $lbf['phone_link'] }}" class="text-white-hover">{{ $lbf['phone'] }}</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- end hamburger menu -->
</header>
