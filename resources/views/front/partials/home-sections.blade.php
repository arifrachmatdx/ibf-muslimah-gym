<div class="lbf-home-page">

    {{-- Ticker --}}
    <section class="lbf-home-ticker" aria-label="Sorotan IBF">
        <div class="lbf-home-ticker__track">
            <span>Gym eksklusif wanita muslimah</span>
            <span>Program Workout offline & daring</span>
            <span>Pelatih profesional & ramah</span>
            <span>Fasilitas lengkap & nyaman</span>
            <span>Daftar online mudah & cepat</span>
            <span>Gym eksklusif wanita muslimah</span>
            <span>Program Workout offline & daring</span>
            <span>Pelatih profesional & ramah</span>
        </div>
    </section>

    {{-- Intro --}}
    <section class="lbf-home-section lbf-home-intro">
        <div class="container container-medium">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-6">
                    <img src="{{ asset('images/ibf/about-storefront.png') }}"
                         alt="IBF Muslimah Gym"
                         class="lbf-about-hero-img w-100"
                         loading="lazy">
                </div>
                <div class="col-lg-6">
                    <span class="lbf-step-badge">Selamat Datang</span>
                    <h2 class="alt-font fw-700 text-dark-gray mb-15px lbf-about-heading">Ruang fitness aman & syar'i untuk muslimah</h2>
                    <p class="mb-20px">IBF Muslimah Gym & Workout hadir sebagai tempat latihan eksklusif wanita — dengan fasilitas lengkap, pelatih berpengalaman, dan program terstruktur sesuai kebutuhan Anda.</p>
                    <p class="mb-30px">Pilih <strong>Gym</strong> untuk akses fasilitas harian, atau <strong>Workout</strong> untuk program latihan terarah dengan pendampingan pelatih.</p>
                    <div class="d-flex flex-wrap gap-2">
                        @if (auth()->check() && auth()->user()->hasRole('member'))
                            <a href="{{ route('filament.member.pages.change-package') }}" class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow">Kelola Paket</a>
                            <a href="{{ route('filament.member.pages.dashboard') }}" class="btn btn-medium btn-round-edge btn-dark-gray btn-slide-right">Panel Member<span class="bg-white"></span></a>
                        @else
                            <a href="{{ route('register.index') }}" class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow">Daftar Sekarang</a>
                            <a href="{{ route('about') }}" class="btn btn-medium btn-round-edge btn-dark-gray btn-slide-right">Tentang Kami<span class="bg-white"></span></a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Stats --}}
    <section class="lbf-home-section lbf-home-stats-bar bg-very-light-gray">
        <div class="container container-medium">
            <div class="lbf-stats lbf-stats--home mb-0">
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
        </div>
    </section>

    @include('front.partials.home-packages')

    {{-- Keunggulan --}}
    <section class="lbf-home-section lbf-home-benefits">
        <div class="container container-medium">
            <div class="text-center mb-4 mb-lg-5">
                <span class="lbf-step-badge">Keunggulan</span>
                <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Mengapa memilih IBF Muslimah?</h2>
                <p class="mb-0 mx-auto lbf-about-lead">Privasi, kenyamanan, dan program latihan yang dirancang khusus untuk wanita muslimah.</p>
            </div>

            <div class="lbf-home-benefits__grid">
                <div class="lbf-home-benefits__item">
                    <div class="lbf-home-benefits__icon"><i class="fa-solid fa-chalkboard-user"></i></div>
                    <div>
                        <span class="lbf-home-benefits__title">Pelatih Profesional</span>
                        <p class="lbf-home-benefits__desc mb-0">Tim pelatih berpengalaman yang memahami kebutuhan latihan wanita muslimah — ramah, sabar, dan terarah.</p>
                    </div>
                </div>
                <div class="lbf-home-benefits__item">
                    <div class="lbf-home-benefits__icon"><i class="fa-solid fa-chart-line"></i></div>
                    <div>
                        <span class="lbf-home-benefits__title">Progress Terpantau</span>
                        <p class="lbf-home-benefits__desc mb-0">Program terstruktur dengan evaluasi berkala agar target kebugaran Anda tercapai lebih efektif.</p>
                    </div>
                </div>
                <div class="lbf-home-benefits__item">
                    <div class="lbf-home-benefits__icon"><i class="fa-solid fa-shield-heart"></i></div>
                    <div>
                        <span class="lbf-home-benefits__title">Privasi & Nyaman</span>
                        <p class="lbf-home-benefits__desc mb-0">Lingkungan eksklusif wanita — berlatih dengan tenang tanpa khawatir soal privasi.</p>
                    </div>
                </div>
                <div class="lbf-home-benefits__item">
                    <div class="lbf-home-benefits__icon"><i class="fa-solid fa-clock"></i></div>
                    <div>
                        <span class="lbf-home-benefits__title">Jadwal Fleksibel</span>
                        <p class="lbf-home-benefits__desc mb-0">Kelas pagi hingga sore, plus opsi sesi Workout daring untuk ibu rumah tangga dan pekerja.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Fasilitas --}}
    <section class="lbf-home-section lbf-home-features bg-very-light-gray">
        <div class="container container-medium">
            <div class="text-center mb-4 mb-lg-5">
                <span class="lbf-step-badge">Fasilitas</span>
                <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Yang Anda dapatkan di IBF</h2>
            </div>
            <div class="row g-3 g-md-4">
                @foreach ([
                    ['icon' => 'fa-solid fa-heart-pulse', 'title' => 'Area Kardio', 'desc' => 'Treadmill, sepeda statis, dan alat kardio modern.'],
                    ['icon' => 'fa-solid fa-weight-hanging', 'title' => 'Angkat Beban', 'desc' => 'Area angkat beban lengkap dengan peralatan aman.'],
                    ['icon' => 'fa-solid fa-spa', 'title' => 'Yoga Muslimah', 'desc' => 'Kelas yoga & peregangan dalam ruang privat.'],
                    ['icon' => 'fa-solid fa-users', 'title' => 'Kelas Grup', 'desc' => 'Zumba, HIIT, dan kelas variatif terjadwal.'],
                    ['icon' => 'fa-solid fa-person-running', 'title' => 'Program Workout', 'desc' => 'Latihan terstruktur offline maupun daring.'],
                    ['icon' => 'fa-solid fa-droplet', 'title' => 'Locker & Shower', 'desc' => 'Fasilitas pendukung nyaman setelah latihan.'],
                ] as $facility)
                    <div class="col-sm-6 col-lg-4">
                        <div class="lbf-feature-card h-100">
                            <div class="lbf-feature-card__icon"><i class="{{ $facility['icon'] }}"></i></div>
                            <h3 class="lbf-feature-card__title">{{ $facility['title'] }}</h3>
                            <p class="lbf-feature-card__desc mb-0">{{ $facility['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Pelatih --}}
    <section class="lbf-home-section lbf-home-trainers">
        <div class="container container-medium">
            <div class="text-center mb-4 mb-lg-5">
                <span class="lbf-step-badge">Pelatih</span>
                <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Tim pelatih kami</h2>
                <p class="mb-0 mx-auto lbf-about-lead">Profesional, berpengalaman, dan siap membimbing perjalanan fitness Anda.</p>
            </div>
            <div class="row g-4">
                @forelse ($trainers ?? [] as $trainer)
                    <div class="col-md-4">
                        <div class="lbf-home-trainer-card">
                            <div class="lbf-home-trainer-card__avatar" aria-hidden="true">{{ $trainer->initials() }}</div>
                            <div class="lbf-home-trainer-card__body">
                                <h3 class="lbf-home-trainer-card__name">{{ $trainer->name }}</h3>
                                <p class="lbf-home-trainer-card__role mb-0">{{ $trainer->specialty ?: 'Personal Trainer' }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <p class="text-center mb-0 text-medium-gray">Tim pelatih akan ditampilkan di sini.</p>
                    </div>
                @endforelse
            </div>
            <div class="text-center mt-4 pt-2">
                <a href="{{ route('trainer') }}" class="btn btn-medium btn-round-edge btn-dark-gray btn-slide-right">Lihat Semua Pelatih<span class="bg-white"></span></a>
            </div>
        </div>
    </section>

    {{-- Ulasan --}}
    <section class="lbf-home-section lbf-home-reviews bg-very-light-gray">
        <div class="container container-medium">
            <div class="text-center mb-4 mb-lg-5">
                <span class="lbf-step-badge">Ulasan</span>
                <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Apa kata anggota kami</h2>
                <p class="mb-0 mx-auto lbf-about-lead">Dipercaya ratusan muslimah dengan rating bintang lima.</p>
            </div>
            <div class="row g-4">
                @foreach ([
                    ['name' => 'Siti Rahma', 'text' => 'Fasilitas nyaman dan program latihan terbaik. Suasana gym-nya tenang, cocok banget buat muslimah.'],
                    ['name' => 'Aisyah Putri', 'text' => 'Program workout-nya terstruktur dan pelatihnya ramah. Puas banget bergabung di IBF!'],
                    ['name' => 'Fatimah Zahra', 'text' => 'Akhirnya ketemu gym yang benar-benar eksklusif wanita. Jadwalnya fleksibel dan harganya worth it.'],
                ] as $review)
                    <div class="col-md-4">
                        <div class="lbf-home-review-card h-100">
                            <div class="lbf-home-review-card__stars">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                            </div>
                            <p class="lbf-home-review-card__text">"{{ $review['text'] }}"</p>
                            <div class="lbf-home-review-card__author">
                                <strong>{{ $review['name'] }}</strong>
                                <span>Anggota IBF</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="lbf-home-section lbf-home-cta">
        <div class="container container-medium">
            <div class="lbf-home-cta__box">
                <div class="lbf-home-cta__content">
                    @if (auth()->check() && auth()->user()->hasRole('member'))
                        <h2 class="alt-font fw-700 text-white mb-10px">Kelola keanggotaan Anda</h2>
                        <p class="text-white opacity-8 mb-0">Ingin ganti paket? Ajukan dari Panel Member, lalu lanjut pilih jadwal latihan Anda.</p>
                    @else
                        <h2 class="alt-font fw-700 text-white mb-10px">Siap mulai perjalanan fitness Anda?</h2>
                        <p class="text-white opacity-8 mb-0">Pilih paket Gym atau Workout, isi formulir online, dan tim kami akan segera menghubungi Anda.</p>
                    @endif
                </div>
                <div class="lbf-home-cta__actions">
                    @if (auth()->check() && auth()->user()->hasRole('member'))
                        <a href="{{ route('filament.member.pages.change-package') }}" class="btn btn-medium btn-round-edge btn-white btn-box-shadow">Kelola Paket</a>
                        <a href="{{ route('filament.member.pages.dashboard') }}" class="btn btn-medium btn-round-edge btn-transparent-white-light">Panel Member</a>
                    @else
                        <a href="{{ route('register.index') }}" class="btn btn-medium btn-round-edge btn-white btn-box-shadow">Daftar Keanggotaan</a>
                        <a href="{{ route('contact') }}" class="btn btn-medium btn-round-edge btn-transparent-white-light">Hubungi Kami</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

</div>
