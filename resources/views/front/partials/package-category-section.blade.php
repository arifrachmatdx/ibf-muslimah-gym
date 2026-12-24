@props(['packages', 'prefix' => 'packages', 'type' => 'workout', 'showInfo' => true])

@php
    $typeConfig = config("membership.types.{$type}");
@endphp

@if ($showInfo && $typeConfig)
    <div class="lbf-info-box">
        <i class="{{ $typeConfig['icon'] }}"></i>
        <p class="mb-0">{{ $typeConfig['description'] }}</p>
    </div>
@endif

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 justify-content-center mt-2">
    @foreach ($packages as $package)
        @include('front.partials.pricing-card', ['package' => $package, 'type' => $type])
    @endforeach
</div>
