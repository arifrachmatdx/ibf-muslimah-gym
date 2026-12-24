@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Hubungi Kami',
    'subtitle' => 'IBF Muslimah Gym & Workout',
    'description' => 'Kunjungi gym kami di Bandung atau hubungi tim untuk info program & pendaftaran.',
    'compact' => true,
])

<section class="lbf-content-section lbf-contact-page pt-0">
    <div class="container container-medium">
        {{-- Map + intro --}}
        <div class="lbf-contact-hero">
            <div class="lbf-contact-hero__intro">
                <div>
                    <span class="lbf-step-badge">Lokasi</span>
                    <h2 class="alt-font fw-700 text-dark-gray mb-8px lbf-about-heading">IBF Muslimah Gym</h2>
                    <p class="lbf-contact-hero__address mb-0">
                        <i class="feather icon-feather-map-pin"></i>
                        {{ $lbf['address'] }}
                    </p>
                </div>
                <a href="{{ $lbf['maps_url'] }}" target="_blank" rel="noopener" class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow d-none d-md-inline-flex">
                    <i class="feather icon-feather-navigation me-5px"></i> Buka Google Maps
                </a>
            </div>
            <div class="lbf-contact-map">
                <iframe
                    src="{{ $lbf['maps_embed'] }}"
                    title="Peta lokasi IBF Muslimah Gym"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen>
                </iframe>
            </div>
            <a href="{{ $lbf['maps_url'] }}" target="_blank" rel="noopener" class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow w-100 d-md-none mt-3">
                <i class="feather icon-feather-navigation me-5px"></i> Buka Google Maps
            </a>
        </div>

        {{-- Kontak cepat --}}
        <div class="row g-3 g-md-4 lbf-contact-tiles">
            <div class="col-sm-6 col-lg-4">
                <a href="{{ $lbf['phone_link'] }}" class="lbf-contact-tile">
                    <span class="lbf-contact-tile__icon"><i class="feather icon-feather-phone"></i></span>
                    <span class="lbf-contact-tile__label">Telepon</span>
                    <span class="lbf-contact-tile__value">{{ $lbf['phone'] }}</span>
                </a>
            </div>
            <div class="col-sm-6 col-lg-4">
                <a href="mailto:{{ $lbf['email'] }}" class="lbf-contact-tile">
                    <span class="lbf-contact-tile__icon"><i class="feather icon-feather-mail"></i></span>
                    <span class="lbf-contact-tile__label">Email</span>
                    <span class="lbf-contact-tile__value">{{ $lbf['email'] }}</span>
                </a>
            </div>
            <div class="col-sm-12 col-lg-4">
                <a href="{{ $lbf['maps_url'] }}" target="_blank" rel="noopener" class="lbf-contact-tile lbf-contact-tile--accent">
                    <span class="lbf-contact-tile__icon"><i class="feather icon-feather-map-pin"></i></span>
                    <span class="lbf-contact-tile__label">Petunjuk arah</span>
                    <span class="lbf-contact-tile__value">Lihat di Google Maps</span>
                </a>
            </div>
        </div>

        <div class="row g-4 mt-1">
            {{-- Jam operasional --}}
            <div class="col-lg-6">
                <div class="lbf-contact-block">
                    <div class="lbf-contact-block__head">
                        <span class="lbf-contact-block__icon"><i class="feather icon-feather-clock"></i></span>
                        <div>
                            <h3 class="lbf-contact-block__title">Jam Operasional</h3>
                            <p class="lbf-contact-block__sub mb-0">Datang sesuai jadwal di bawah ini</p>
                        </div>
                    </div>
                    <ul class="lbf-contact-hours">
                        @foreach ($lbf['hours'] as $hours)
                            @php
                                $parts = explode(': ', $hours, 2);
                                $day = $parts[0] ?? $hours;
                                $time = $parts[1] ?? '';
                                $isOff = str_contains(strtolower($time), 'tutup');
                            @endphp
                            <li>
                                <span class="lbf-contact-hours__day">{{ $day }}</span>
                                <span class="lbf-contact-hours__time {{ $isOff ? 'lbf-contact-hours__time--off' : '' }}">{{ $time }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Instagram --}}
            <div class="col-lg-6">
                <div class="lbf-contact-block h-100">
                    <div class="lbf-contact-block__head">
                        <span class="lbf-contact-block__icon lbf-contact-block__icon--ig"><i class="fa-brands fa-instagram"></i></span>
                        <div>
                            <h3 class="lbf-contact-block__title">Media Sosial</h3>
                            <p class="lbf-contact-block__sub mb-0">Ikuti update kelas & program</p>
                        </div>
                    </div>
                    <div class="lbf-contact-ig-list">
                        <a href="{{ $lbf['instagram_gym'] }}" target="_blank" rel="noopener" class="lbf-contact-ig-item">
                            <span class="lbf-contact-ig-item__tag">Gym</span>
                            <span class="lbf-contact-ig-item__handle">{{ $lbf['instagram_gym_handle'] }}</span>
                            <i class="feather icon-feather-arrow-up-right"></i>
                        </a>
                        <a href="{{ $lbf['instagram_workout'] }}" target="_blank" rel="noopener" class="lbf-contact-ig-item">
                            <span class="lbf-contact-ig-item__tag">Workout</span>
                            <span class="lbf-contact-ig-item__handle">{{ $lbf['instagram_workout_handle'] }}</span>
                            <i class="feather icon-feather-arrow-up-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- CTA --}}
        <div class="lbf-contact-cta mt-4 mt-lg-5">
            <div class="lbf-contact-cta__inner">
                <div>
                    <h3 class="alt-font fw-700 text-white mb-8px">Siap mulai latihan?</h3>
                    <p class="text-white opacity-8 mb-0">Daftar keanggotaan Gym atau Workout — formulir online, tim kami akan menghubungi Anda.</p>
                </div>
                <div class="lbf-contact-cta__actions">
                    <a href="{{ route('register.index') }}" class="btn btn-medium btn-round-edge btn-white btn-box-shadow">Daftar Sekarang</a>
                    <a href="{{ route('schedule') }}" class="btn btn-medium btn-round-edge btn-transparent-white-light">Lihat Jadwal</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
