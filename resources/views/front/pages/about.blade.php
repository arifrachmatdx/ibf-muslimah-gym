@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Tentang Kami',
    'subtitle' => 'IBF Muslimah Gym & Workout',
    'description' => 'Ruang fitness aman, nyaman, dan syar\'i khusus wanita muslimah — dengan program Gym dan Workout terarah.',
    'compact' => true,
])

<section class="lbf-content-section m-2 pt-0">
    <div class="container container-medium">
        {{-- Intro --}}
        <div class="row align-items-center g-4 g-lg-5 mb-5 pb-lg-3">
            <div class="col-lg-6 order-2 order-lg-1">
                <img src="{{ asset('images/ibf/about-storefront.png') }}"
                     alt="IBF Muslimah Gym"
                     class="lbf-about-hero-img w-100">
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <span class="lbf-step-badge">Visi Kami</span>
                <h2 class="alt-font fw-700 text-dark-gray mb-15px lbf-about-heading">Tumbuhkan kekuatan tubuh dengan percaya diri</h2>
                <p class="mb-20px">IBF Muslimah Gym hadir sebagai ruang fitness eksklusif wanita muslimah. Kami menyediakan fasilitas lengkap, pelatih profesional, dan lingkungan yang mendukung gaya hidup sehat serta syar'i.</p>
                <p class="mb-30px">Melalui program <strong>IBF Workout</strong>, kami juga menawarkan latihan terstruktur untuk membantu Anda mencapai target kebugaran — baik di gym maupun secara daring.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('register.index') }}" class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow">Daftar Keanggotaan</a>
                    <a href="{{ route('schedule') }}" class="btn btn-medium btn-round-edge btn-dark-gray btn-slide-right">Lihat Jadwal<span class="bg-white"></span></a>
                </div>
            </div>
        </div>

        {{-- Stats --}}
        <div class="lbf-stats mb-5">
            <div class="lbf-stats__item">
                <strong>500+</strong>
                <span>Anggota Aktif</span>
            </div>
            <div class="lbf-stats__item">
                <strong>2</strong>
                <span>Program Utama</span>
            </div>
            <div class="lbf-stats__item">
                <strong>15+</strong>
                <span>Kelas Mingguan</span>
            </div>
            <div class="lbf-stats__item">
                <strong>100%</strong>
                <span>Wanita Muslimah</span>
            </div>
        </div>

        {{-- Programs --}}
        <div class="text-center mb-4">
            <span class="lbf-step-badge">Program Kami</span>
            <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Gym & Workout dalam satu komunitas</h2>
            <p class="mb-0 mx-auto lbf-about-lead">Pilih program sesuai gaya latihan dan jadwal Anda.</p>
        </div>
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="lbf-about-program">
                    <div class="lbf-about-program__icon"><i class="fa-solid fa-dumbbell"></i></div>
                    <h3 class="lbf-about-program__title">IBF Muslimah Gym</h3>
                    <p class="lbf-about-program__desc">Akses fasilitas gym lengkap, kelas grup, dan area latihan privat khusus wanita. Cocok untuk rutinitas fitness harian dengan fleksibilitas waktu.</p>
                    <ul class="lbf-about-program__list">
                        <li><i class="bi bi-check-lg"></i> Area gym eksklusif wanita</li>
                        <li><i class="bi bi-check-lg"></i> Kelas yoga, kardio & kekuatan</li>
                        <li><i class="bi bi-check-lg"></i> Paket Bulanan, Unggulan & Elit</li>
                    </ul>
                    <a href="{{ route('register.index', ['program' => 'gym']) }}" class="lbf-about-program__link">Lihat paket Gym <i class="feather icon-feather-arrow-right"></i></a>
                </div>
            </div>
            <div class="col-md-6">
                <div class="lbf-about-program">
                    <div class="lbf-about-program__icon"><i class="fa-solid fa-person-running"></i></div>
                    <h3 class="lbf-about-program__title">IBF Workout</h3>
                    <p class="lbf-about-program__desc">Program latihan terstruktur dengan pendampingan pelatih. Tersedia sesi offline di gym maupun daring — fleksibel untuk ibu rumah tangga dan pekerja.</p>
                    <ul class="lbf-about-program__list">
                        <li><i class="bi bi-check-lg"></i> Sesi offline & daring</li>
                        <li><i class="bi bi-check-lg"></i> Program personal & grup kecil</li>
                        <li><i class="bi bi-check-lg"></i> Paket Pemula, Profesional & Elit</li>
                    </ul>
                    <a href="{{ route('register.index', ['program' => 'workout']) }}" class="lbf-about-program__link">Lihat paket Workout <i class="feather icon-feather-arrow-right"></i></a>
                </div>
            </div>
        </div>

        {{-- Facilities --}}
        <div class="text-center mb-4">
            <span class="lbf-step-badge">Fasilitas</span>
            <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Yang Anda dapatkan di IBF</h2>
        </div>
        <div class="row g-3 g-md-4 mb-5">
            @foreach ([
                ['icon' => 'fa-solid fa-heart-pulse', 'title' => 'Area Kardio', 'desc' => 'Treadmill, sepeda statis, dan alat kardio modern untuk latihan daya tahan.'],
                ['icon' => 'fa-solid fa-weight-hanging', 'title' => 'Angkat Beban Bebas', 'desc' => 'Area angkat beban dengan peralatan lengkap dan aman.'],
                ['icon' => 'fa-solid fa-spa', 'title' => 'Yoga Muslimah', 'desc' => 'Kelas yoga dan peregangan dalam ruang privat wanita.'],
                ['icon' => 'fa-solid fa-users', 'title' => 'Kelas Grup', 'desc' => 'Zumba, HIIT, dan kelas variatif dengan jadwal teratur.'],
                ['icon' => 'fa-solid fa-shield-heart', 'title' => 'Privasi & Nyaman', 'desc' => 'Lingkungan eksklusif wanita muslimah, bebas khawatir.'],
                ['icon' => 'fa-solid fa-chalkboard-user', 'title' => 'Pelatih Profesional', 'desc' => 'Pelatih berpengalaman yang memahami kebutuhan muslimah.'],
            ] as $facility)
                <div class="col-sm-6 col-lg-4">
                    <div class="lbf-feature-card">
                        <div class="lbf-feature-card__icon"><i class="{{ $facility['icon'] }}"></i></div>
                        <h3 class="lbf-feature-card__title">{{ $facility['title'] }}</h3>
                        <p class="lbf-feature-card__desc mb-0">{{ $facility['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Why us --}}
        <div class="lbf-panel mb-5">
            <div class="row g-4 align-items-start">
                <div class="col-lg-5">
                    <span class="lbf-step-badge">Keunggulan</span>
                    <h2 class="alt-font fw-700 text-dark-gray mb-15px lbf-about-heading">Mengapa memilih IBF Muslimah?</h2>
                    <p class="mb-25px">Kami memahami kebutuhan unik wanita muslimah dalam berolahraga — dari privasi, kenyamanan, hingga fleksibilitas jadwal.</p>
                    <a href="{{ route('contact') }}" class="btn btn-medium btn-round-edge btn-dark-gray btn-slide-right">
                        Hubungi Kami<span class="bg-white"></span>
                    </a>
                </div>
                <div class="col-lg-7">
                    <div class="lbf-about-accordion">
                        @foreach ([
                            ['icon' => 'bi-heart-fill', 'title' => 'Lingkungan Aman & Syar\'i', 'body' => 'Semua fasilitas dan kelas dirancang khusus untuk wanita muslimah, dengan privasi yang terjaga.'],
                            ['icon' => 'bi-patch-check-fill', 'title' => 'Program Terstruktur', 'body' => 'Baik keanggotaan Gym maupun program Workout memiliki kurikulum jelas sesuai level kemampuan Anda.'],
                            ['icon' => 'bi-people-fill', 'title' => 'Komunitas yang mendukung', 'body' => 'Bergabung dengan ratusan muslimah yang saling motivasi menuju gaya hidup lebih sehat.'],
                            ['icon' => 'bi-calendar-check-fill', 'title' => 'Jadwal Fleksibel', 'body' => 'Kelas dari pagi hingga malam, plus opsi sesi online untuk program Workout.'],
                        ] as $i => $item)
                            <details class="lbf-about-accordion__item" {{ $i === 0 ? 'open' : '' }}>
                                <summary class="lbf-about-accordion__head">
                                    <i class="bi {{ $item['icon'] }} text-base-color me-10px"></i>
                                    {{ $item['title'] }}
                                    <i class="feather icon-feather-chevron-down lbf-about-accordion__chevron"></i>
                                </summary>
                                <div class="lbf-about-accordion__body">
                                    <p class="mb-0">{{ $item['body'] }}</p>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Team CTA --}}
        <div class="lbf-cta-box text-center">
            <h4 class="alt-font fw-600 text-dark-gray mb-10px">Kenali tim pelatih kami</h4>
            <p class="mb-25px">Pelatih berpengalaman siap membimbing perjalanan fitness Anda.</p>
            <a href="{{ route('trainer') }}" class="btn btn-large btn-round-edge btn-dark-gray btn-slide-right me-10px mb-10px">
                Lihat Pelatih<span class="bg-white"></span>
            </a>
            <a href="{{ route('register.index') }}" class="btn btn-large btn-round-edge btn-base-color btn-box-shadow mb-10px">Daftar Sekarang</a>
        </div>
    </div>
</section>
@endsection
