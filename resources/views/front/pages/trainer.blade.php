@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Pelatih IBF',
    'subtitle' => 'Personal trainer muslimah berpengalaman<span class="text-base-color">.</span>',
    'description' => 'Tim PT aktif IBF Muslimah siap mendampingi latihan sesuai program Anda.',
    'align' => 'center',
])

<section class="lbf-trainers-page">
    <div class="container container-medium">
        <div class="text-center mb-4 mb-lg-5">
            <span class="lbf-step-badge">Tim Pelatih</span>
            <h2 class="alt-font fw-700 text-dark-gray mb-10px lbf-about-heading">Personal Trainer IBF Muslimah</h2>
            <p class="mb-0 mx-auto lbf-about-lead">Data diambil dari daftar PT aktif. Spesialisasi membantu Anda memilih pendamping yang sesuai.</p>
        </div>

        @if ($trainers->isEmpty())
            <div class="lbf-callout text-center">
                <strong>Belum ada personal trainer</strong>
                <p class="mb-0 mt-2">Daftar PT aktif akan muncul di sini setelah admin menambahkannya.</p>
            </div>
        @else
            <div class="row g-4">
                @foreach ($trainers as $trainer)
                    <div class="col-sm-6 col-lg-4">
                        <article class="lbf-trainer-card">
                            <div class="lbf-trainer-card__avatar" aria-hidden="true">{{ $trainer->initials() }}</div>
                            <div class="lbf-trainer-card__body">
                                <h3 class="lbf-trainer-card__name">{{ $trainer->name }}</h3>
                                <p class="lbf-trainer-card__specialty">{{ $trainer->specialty ?: 'Personal Trainer' }}</p>
                                @if ($trainer->phone)
                                    <p class="lbf-trainer-card__phone mb-0">
                                        @if ($trainer->whatsappUrl())
                                            <a href="{{ $trainer->whatsappUrl() }}" target="_blank" rel="noopener">
                                                <i class="fa-brands fa-whatsapp"></i> {{ $trainer->phone }}
                                            </a>
                                        @else
                                            <i class="fa-solid fa-phone"></i> {{ $trainer->phone }}
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
