<section class="lbf-home-section lbf-home-packages" id="paket">
    <div class="container container-medium">
        <div class="text-center mb-4 mb-lg-5">
            <span class="lbf-step-badge">Program & Paket</span>
            <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Pilih program, pilih paket</h2>
            <p class="mb-0 mx-auto lbf-about-lead">Gym atau Workout — klik paket untuk langsung ke formulir pendaftaran.</p>
        </div>

        @include('front.partials.program-switcher', ['active' => 'gym', 'prefix' => 'home_packages_'])

        <div class="tab-content">
            <div class="tab-pane fade show active" id="home_packages_gym">
                @include('front.partials.package-category-section', [
                    'packages' => $gymPackages,
                    'prefix' => 'home_packages_gym',
                    'type' => 'gym',
                ])
            </div>
            <div class="tab-pane fade" id="home_packages_workout">
                @include('front.partials.package-category-section', [
                    'packages' => $workoutPackages,
                    'prefix' => 'home_packages_workout',
                    'type' => 'workout',
                ])
            </div>
        </div>

        <div class="text-center mt-4 pt-2">
            <a href="{{ route('register.index') }}" class="btn btn-link text-dark-gray pb-0">Lihat halaman daftar lengkap</a>
        </div>
    </div>
</section>
