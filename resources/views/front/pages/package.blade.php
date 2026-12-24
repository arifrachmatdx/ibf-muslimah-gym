@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Paket Keanggotaan',
    'subtitle' => 'Pilih program Gym atau Workout<span class="text-base-color">.</span>',
    'description' => 'Paket keanggotaan yang fleksibel untuk muslimah.',
    'actions' => '<a href="'.route('register.index').'" class="btn btn-medium btn-round-edge btn-dark-gray btn-slide-right">Daftar Sekarang<span class="bg-white"></span></a>',
    'compact' => true,
])

<section class="lbf-content-section pt-0">
    <div class="container">
        <div class="col-12 tab-style-08">
            <ul class="nav nav-tabs fs-22 fw-600 alt-font justify-content-center border-0 text-center mb-50px sm-mb-30px">
                <li class="nav-item">
                    <a data-bs-toggle="tab" href="#packages_gym" class="nav-link active">
                        {{ config('membership.types.gym.label') }}<span class="tab-border bg-base-color"></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a data-bs-toggle="tab" href="#packages_workout" class="nav-link">
                        {{ config('membership.types.workout.label') }}<span class="tab-border bg-base-color"></span>
                    </a>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade in active show" id="packages_gym">
                    <p class="text-center w-60 mx-auto mb-30px lg-w-90">{{ config('membership.types.gym.description') }}</p>
                    @include('front.partials.package-category-section', [
                        'packages' => config('membership.packages.gym'),
                        'prefix' => 'page_packages_gym',
                        'type' => 'gym',
                        'showInfo' => false,
                    ])
                </div>
                <div class="tab-pane fade in" id="packages_workout">
                    <p class="text-center w-60 mx-auto mb-30px lg-w-90">{{ config('membership.types.workout.description') }}</p>
                    @include('front.partials.package-category-section', [
                        'packages' => config('membership.packages.workout'),
                        'prefix' => 'page_packages_workout',
                        'type' => 'workout',
                        'showInfo' => false,
                    ])
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
