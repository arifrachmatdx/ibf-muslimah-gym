@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Daftar Keanggotaan',
    'subtitle' => 'Gym & Workout IBF Muslimah',
    'description' => 'Pilih program dan paket yang sesuai. Prosesnya singkat: pilih paket → isi data → bayar → buat akun.',
    'compact' => true,
])

<section class="lbf-content-section lbf-register-flow lbf-prospect-flow pt-0">
    <div class="container container-medium">
        @include('front.partials.register-steps', ['current' => 2])

        <p class="lbf-section-label text-center mb-0">Langkah 1 — Pilih program</p>
        @include('front.partials.program-switcher', ['active' => $activeProgram, 'prefix' => 'packages_'])

        <p class="lbf-section-label text-center mt-4 mb-3">Langkah 2 — Pilih paket</p>

        <div class="tab-content">
            <div class="tab-pane fade {{ $activeProgram === 'gym' ? 'show active' : '' }}" id="packages_gym">
                @include('front.partials.package-category-section', [
                    'packages' => $gymPackages,
                    'prefix' => 'register_gym',
                    'type' => 'gym',
                ])
            </div>
            <div class="tab-pane fade {{ $activeProgram === 'workout' ? 'show active' : '' }}" id="packages_workout">
                @include('front.partials.package-category-section', [
                    'packages' => $workoutPackages,
                    'prefix' => 'register_workout',
                    'type' => 'workout',
                ])
            </div>
        </div>

        <div class="lbf-help-box lbf-help-box--prospect">
            <div class="lbf-help-box__copy">
                <p class="lbf-help-box__title mb-8px"><i class="bi bi-question-circle me-5px"></i>Butuh bantuan?</p>
                <p class="mb-0">Belum yakin paket mana yang cocok? Lihat jadwal kelas atau hubungi admin.</p>
            </div>
            <div class="lbf-empty-card__actions lbf-empty-card__actions--inline">
                <a href="{{ route('schedule') }}" class="lbf-btn-register lbf-btn-register--back">
                    <span>Lihat Jadwal</span>
                </a>
                <a href="{{ route('contact') }}" class="lbf-btn-register lbf-btn-register--next">
                    <span>Hubungi Kami</span>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.lbf-program-switch__btn').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            var target = btn.getAttribute('data-bs-target');
            if (target && target.indexOf('packages_') === 1) {
                var program = target.replace('#packages_', '');
                var url = new URL(window.location);
                url.searchParams.set('program', program);
                history.replaceState({}, '', url);
            }
        });
    });
</script>
@endpush
