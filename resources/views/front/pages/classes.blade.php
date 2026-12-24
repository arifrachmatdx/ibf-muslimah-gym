@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Kelas Fitness',
    'subtitle' => 'Cara terbaik memulai hari dengan semangat<span class="text-base-color">.</span>',
    'image' => 'https://placehold.co/960x489',
    'align' => 'split',
])
        <!-- start section -->
        <section class="position-relative">
            <img src="https://placehold.co/110x297" class="position-absolute left-0px bottom-30px d-none d-lg-inline-block" data-bottom-top="transform: translateY(-50px)" data-top-bottom="transform: translateY(50px)" alt="">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6 md-mb-30px text-center" data-anime='{ "opacity": [0,1], "duration": 1000, "delay": 0, "staggervalue": 200, "easing": "easeOutQuad" }'>
                        <img src="https://placehold.co/578x691" alt="">
                    </div>
                    <div class="col-xl-5 col-lg-6 offset-xl-1" data-anime='{ "el": "childs", "translateY": [30, 0], "opacity": [0,1], "duration": 600, "delay": 0, "staggervalue": 200, "easing": "easeOutQuad" }'>
                        <span class="fs-19 lh-20 ls-0px fw-600 text-dark-gray d-inline-block text-decoration-line-bottom-medium border-color-base-color mb-25px">Tentang kelas kami</span>
                        <h2 class="h1 alt-font fw-700 ls-minus-1px text-dark-gray mb-15px">Program terbaik di IBF Muslimah Gym<span class="text-base-color">.</span></h2>
                        <p class="w-85 mb-30px xl-w-100">Program latihan kami dirancang oleh pelatih berpengalaman untuk membantu muslimah mencapai target kebugaran dengan tetap menjaga kenyamanan dan privasi.</p>
                        <a href="{{ route('classes') }}" class="btn btn-large btn-round-edge btn-dark-gray btn-slide-right me-15px">Jelajahi Kelas<span class="bg-white"></span></a>
                        <a href="{{ route('schedule') }}" class="btn btn-link hover-text-light btn-extra-large text-dark-gray pb-0"><i class="bi bi-calendar-check lh-normal icon-extra-medium me-10px"></i>Lihat Jadwal</a>
                        <div class="h-1px w-100 bg-extra-medium-gray mt-40px mb-20px md-mt-30px md-mb-10px"></div>
                        <div class="d-sm-flex align-items-center text-center text-sm-start">
                            <div class="me-15px flex-shrink-0 xs-me-0"><img src="https://placehold.co/197x87" alt=""></div>
                            <div class="fs-22 lh-26 fw-500 alt-font text-dark-gray w-40 xs-w-100"><span class="fw-700">500+</span> Muslimah sudah bergabung di IBF Muslimah Gym.</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- end section -->
        <!-- start section -->
        <section class="pt-0">
            <div class="container">
                <div class="row justify-content-center mb-3">
                    <div class="col-lg-5 text-center" data-anime='{ "el": "childs", "translateY": [30, 0], "opacity": [0,1], "duration": 600, "delay": 0, "staggervalue": 200, "easing": "easeOutQuad" }'>
                        <h2 class="h1 alt-font fw-700 ls-minus-1px text-dark-gray mb-0">Kelas Fitness</h2>
                        <p>Berbagai kelas fitness untuk kebutuhan muslimah.</p>
                    </div>
                </div>
                <div class="row row-cols-1 row-cols-xl-3 row-cols-lg-2 row-cols-md-2 justify-content-center" data-anime='{ "el": "childs", "scale":[0.9,1], "opacity": [0,1], "duration": 800, "delay": 0, "staggervalue": 100, "easing": "easeOutQuad" }'>
                    <!-- start interactive banner item -->
                    <div class="col mb-30px">
                        <div class="interactive-banner-style-04 transition-inner-all">
                            <figure class="m-0 hover-box position-relative overflow-hidden border-radius-6px">
                                <img src="https://placehold.co/600x672" alt="" />
                                <div class="overlay-bg bg-gradient-gray-light-dark-transparent opacity-full-dark"></div>
                                <figcaption class="d-flex flex-column justify-content-end h-100 w-100 p-25px">
                                    <div class="d-flex flex-column justify-content-center align-items-center last-paragraph-no-margin text-center features-content p-40px lg-p-50px md-p-25px">
                                        <div class="position-relative z-index-1">
                                            <img src="https://placehold.co/108x102" class="h-60px mb-15px" alt="" >
                                            <a href="{{ route('schedule') }}" class="d-block alt-font fw-500 text-dark-gray text-dark-gray-hover box-title fs-24">Kickboxing Muslimah</a>
                                            <p class="text-dark-gray opacity-6 fw-500">Kelas fitness dengan instruktur muslimah berpengalaman.</p>
                                            <a href="{{ route('schedule') }}" class="d-flex justify-content-center align-items-center w-60px h-60px rounded-circle bg-white mx-auto mt-20px"><i class="fa-solid fa-arrow-right text-dark-gray icon-small"></i></a>
                                        </div>
                                        <div class="box-overlay bg-base-color border-radius-6px"></div>
                                    </div>
                                    <div class="fs-26 alt-font fw-500 text-center text-white box-button p-15px border-radius-2px d-inline-block">Kickboxing Muslimah</div>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                    <!-- end interactive banner item -->
                    <!-- start interactive banner item -->
                    <div class="col mb-30px">
                        <div class="interactive-banner-style-04 transition-inner-all">
                            <figure class="m-0 hover-box position-relative overflow-hidden border-radius-6px">
                                <img src="https://placehold.co/600x672" alt="" />
                                <div class="overlay-bg bg-gradient-gray-light-dark-transparent opacity-full-dark"></div>
                                <figcaption class="d-flex flex-column justify-content-end h-100 w-100 p-25px">
                                    <div class="d-flex flex-column justify-content-center align-items-center last-paragraph-no-margin text-center features-content p-40px lg-p-50px md-p-25px">
                                        <div class="position-relative z-index-1">
                                            <img src="https://placehold.co/108x102" class="h-60px mb-15px" alt="" >
                                            <a href="{{ route('schedule') }}" class="d-block alt-font fw-500 text-dark-gray text-dark-gray-hover box-title fs-24">Latihan Workout</a>
                                            <p class="text-dark-gray opacity-6 fw-500">Kelas fitness dengan instruktur muslimah berpengalaman.</p>
                                            <a href="{{ route('schedule') }}" class="d-flex justify-content-center align-items-center w-60px h-60px rounded-circle bg-white mx-auto mt-20px"><i class="fa-solid fa-arrow-right text-dark-gray icon-small"></i></a>
                                        </div>
                                        <div class="box-overlay bg-base-color border-radius-6px"></div>
                                    </div>
                                    <div class="fs-26 alt-font fw-500 text-center text-white box-button p-15px border-radius-2px d-inline-block">Latihan Workout</div>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                    <!-- end interactive banner item -->
                    <!-- start interactive banner item -->
                    <div class="col mb-30px">
                        <div class="interactive-banner-style-04 transition-inner-all">
                            <figure class="m-0 hover-box position-relative overflow-hidden border-radius-6px">
                                <img src="https://placehold.co/600x672" alt="" />
                                <div class="overlay-bg bg-gradient-gray-light-dark-transparent opacity-full-dark"></div>
                                <figcaption class="d-flex flex-column justify-content-end h-100 w-100 p-25px">
                                    <div class="d-flex flex-column justify-content-center align-items-center last-paragraph-no-margin text-center features-content p-40px lg-p-50px md-p-25px">
                                        <div class="position-relative z-index-1">
                                            <img src="https://placehold.co/108x102" class="h-60px mb-15px" alt="" >
                                            <a href="{{ route('schedule') }}" class="d-block alt-font fw-500 text-dark-gray text-dark-gray-hover box-title fs-24">Latihan Kekuatan</a>
                                            <p class="text-dark-gray opacity-6 fw-500">Kelas fitness dengan instruktur muslimah berpengalaman.</p>
                                            <a href="{{ route('schedule') }}" class="d-flex justify-content-center align-items-center w-60px h-60px rounded-circle bg-white mx-auto mt-20px"><i class="fa-solid fa-arrow-right text-dark-gray icon-small"></i></a>
                                        </div>
                                        <div class="box-overlay bg-base-color border-radius-6px"></div>
                                    </div>
                                    <div class="fs-26 alt-font fw-500 text-center text-white box-button p-15px border-radius-2px d-inline-block">Latihan Kekuatan</div>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                    <!-- end interactive banner item -->
                    <!-- start interactive banner item -->
                    <div class="col lg-mb-30px">
                        <div class="interactive-banner-style-04 transition-inner-all">
                            <figure class="m-0 hover-box position-relative overflow-hidden border-radius-6px">
                                <img src="https://placehold.co/600x672" alt="" />
                                <div class="overlay-bg bg-gradient-gray-light-dark-transparent opacity-full-dark"></div>
                                <figcaption class="d-flex flex-column justify-content-end h-100 w-100 p-25px">
                                    <div class="d-flex flex-column justify-content-center align-items-center last-paragraph-no-margin text-center features-content p-40px lg-p-50px md-p-25px">
                                        <div class="position-relative z-index-1">
                                            <img src="https://placehold.co/108x102" class="h-60px mb-15px" alt="" >
                                            <a href="{{ route('schedule') }}" class="d-block alt-font fw-500 text-dark-gray text-dark-gray-hover box-title fs-24">Lari</a>
                                            <p class="text-dark-gray opacity-6 fw-500">Kelas fitness dengan instruktur muslimah berpengalaman.</p>
                                            <a href="{{ route('schedule') }}" class="d-flex justify-content-center align-items-center w-60px h-60px rounded-circle bg-white mx-auto mt-20px"><i class="fa-solid fa-arrow-right text-dark-gray icon-small"></i></a>
                                        </div>
                                        <div class="box-overlay bg-base-color border-radius-6px"></div>
                                    </div>
                                    <div class="fs-26 alt-font fw-500 text-center text-white box-button p-15px border-radius-2px d-inline-block">Lari</div>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                    <!-- end interactive banner item -->
                    <!-- start interactive banner item -->
                    <div class="col sm-mb-30px">
                        <div class="interactive-banner-style-04 transition-inner-all">
                            <figure class="m-0 hover-box position-relative overflow-hidden border-radius-6px">
                                <img src="https://placehold.co/600x672" alt="" />
                                <div class="overlay-bg bg-gradient-gray-light-dark-transparent opacity-full-dark"></div>
                                <figcaption class="d-flex flex-column justify-content-end h-100 w-100 p-25px">
                                    <div class="d-flex flex-column justify-content-center align-items-center last-paragraph-no-margin text-center features-content p-40px lg-p-50px md-p-25px">
                                        <div class="position-relative z-index-1">
                                            <img src="https://placehold.co/108x102" class="h-60px mb-15px" alt="" >
                                            <a href="{{ route('schedule') }}" class="d-block alt-font fw-500 text-dark-gray text-dark-gray-hover box-title fs-24">Meditasi</a>
                                            <p class="text-dark-gray opacity-6 fw-500">Kelas fitness dengan instruktur muslimah berpengalaman.</p>
                                            <a href="{{ route('schedule') }}" class="d-flex justify-content-center align-items-center w-60px h-60px rounded-circle bg-white mx-auto mt-20px"><i class="fa-solid fa-arrow-right text-dark-gray icon-small"></i></a>
                                        </div>
                                        <div class="box-overlay bg-base-color border-radius-6px"></div>
                                    </div>
                                    <div class="fs-26 alt-font fw-500 text-center text-white box-button p-15px border-radius-2px d-inline-block">Meditasi</div>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                    <!-- end interactive banner item -->
                    <!-- start interactive banner item -->
                    <div class="col">
                        <div class="interactive-banner-style-04 transition-inner-all">
                            <figure class="m-0 hover-box position-relative overflow-hidden border-radius-6px">
                                <img src="https://placehold.co/600x672" alt="" />
                                <div class="overlay-bg bg-gradient-gray-light-dark-transparent opacity-full-dark"></div>
                                <figcaption class="d-flex flex-column justify-content-end h-100 w-100 p-25px">
                                    <div class="d-flex flex-column justify-content-center align-items-center last-paragraph-no-margin text-center features-content p-40px lg-p-50px md-p-25px">
                                        <div class="position-relative z-index-1">
                                            <img src="https://placehold.co/108x102" class="h-60px mb-15px" alt="" >
                                            <a href="{{ route('schedule') }}" class="d-block alt-font fw-500 text-dark-gray text-dark-gray-hover box-title fs-24">Spinning</a>
                                            <p class="text-dark-gray opacity-6 fw-500">Kelas fitness dengan instruktur muslimah berpengalaman.</p>
                                            <a href="{{ route('schedule') }}" class="d-flex justify-content-center align-items-center w-60px h-60px rounded-circle bg-white mx-auto mt-20px"><i class="fa-solid fa-arrow-right text-dark-gray icon-small"></i></a>
                                        </div>
                                        <div class="box-overlay bg-base-color border-radius-6px"></div>
                                    </div>
                                    <div class="fs-26 alt-font fw-500 text-center text-white box-button p-15px border-radius-2px d-inline-block">Spinning</div>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                    <!-- end interactive banner item -->
                </div>
            </div>
        </section>
        <!-- end section -->
@endsection
