@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Pendaftaran Berhasil',
    'subtitle' => 'Terima kasih, '.$summary['name'],
    'description' => 'Tim IBF Muslimah akan menghubungi Anda maksimal 1×24 jam.',
    'compact' => true,
])

<section class="lbf-content-section lbf-prospect-flow pt-0">
    <div class="container container-medium">
        <div class="lbf-success-card">
            <div class="lbf-success-card__icon" aria-hidden="true">
                <i class="bi bi-check-lg"></i>
            </div>
            <p class="lbf-success-card__title">Ringkasan Pendaftaran</p>

            <div class="lbf-success-card__rows">
                <div class="lbf-success-card__row">
                    <span>Program</span>
                    <strong>{{ $summary['type'] }}</strong>
                </div>
                <div class="lbf-success-card__row">
                    <span>Paket</span>
                    <strong>{{ $summary['package'] }}</strong>
                </div>
                <div class="lbf-success-card__row">
                    <span>Harga</span>
                    <strong>{{ $summary['price'] }}</strong>
                </div>
            </div>

            <div class="lbf-empty-card__actions">
                <a href="{{ route('filament.member.auth.login') }}" class="lbf-btn-register lbf-btn-register--next">
                    <span>Masuk Panel Member</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
                <a href="{{ route('home') }}" class="lbf-btn-register lbf-btn-register--back">
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
