@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Jadwal Kelas',
    'subtitle' => 'Gym & Workout IBF Muslimah',
    'description' => 'Gym: kunjungan bebas dalam jam operasional. Workout: kelas terjadwal dengan nama kelas.',
    'compact' => true,
])

<section class="lbf-content-section lbf-prospect-flow pt-0">
    <div class="container container-medium">
        @include('front.partials.prospect-howto', ['current' => 'schedule'])

        @if (! $hasAnySchedule)
            <div class="lbf-empty-card">
                <div class="lbf-empty-card__icon" aria-hidden="true">
                    <i class="bi bi-calendar-x"></i>
                </div>
                <p class="lbf-empty-card__title">Jadwal belum tersedia</p>
                <p class="lbf-empty-card__text">
                    Belum ada jadwal kelas yang dipublikasikan saat ini.
                    Anda tetap bisa memilih paket membership terlebih dahulu, atau hubungi kami untuk info terbaru.
                </p>
                <div class="lbf-empty-card__actions">
                    <a href="{{ route('register.index') }}" class="lbf-btn-register lbf-btn-register--next">
                        <span>Pilih Paket Dulu</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ route('contact') }}" class="lbf-btn-register lbf-btn-register--back">
                        <span>Hubungi Kami</span>
                    </a>
                </div>
            </div>
        @else
            @if ($weekLabel)
                <div class="lbf-week-chip">
                    <i class="bi bi-calendar-week"></i>
                    <span>Minggu <strong>{{ $weekLabel }}</strong></span>
                </div>
            @endif

            <p class="lbf-section-label text-center mb-0">Pilih program</p>
            @include('front.partials.program-switcher', ['active' => 'gym', 'prefix' => 'schedule_'])

            <div class="lbf-panel tab-content lbf-schedule-panel">
                @foreach (['gym', 'workout'] as $program)
                    @include('front.partials.schedule-panel', [
                        'program' => $program,
                        'programLabel' => $types[$program]['short_label'] ?? strtoupper($program),
                        'days' => $days,
                        'schedule' => $programs[$program]['schedule'] ?? [],
                        'hasSessions' => $programs[$program]['has_sessions'] ?? false,
                        'weekLabel' => $programs[$program]['week_label'] ?? null,
                        'isFirst' => $program === 'gym',
                        'gymHours' => $program === 'gym' ? ($gymHours ?? null) : null,
                    ])
                @endforeach
            </div>

            <div class="lbf-cta-box lbf-cta-box--prospect text-center">
                <p class="lbf-cta-box__eyebrow mb-8px">Siap mulai latihan?</p>
                <h3 class="lbf-cta-box__title alt-font fw-700 text-dark-gray mb-10px">Daftar membership sekarang</h3>
                <p class="lbf-cta-box__text mb-25px">Pilih paket Gym atau Workout, isi data, lalu konfirmasi pembayaran.</p>
                <div class="lbf-empty-card__actions lbf-empty-card__actions--inline">
                    <a href="{{ route('register.index') }}" class="lbf-btn-register lbf-btn-register--next">
                        <span>Daftar Sekarang</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ route('contact') }}" class="lbf-btn-register lbf-btn-register--back">
                        <span>Tanya Admin</span>
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
