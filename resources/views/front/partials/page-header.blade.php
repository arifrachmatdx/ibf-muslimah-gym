@props([
    'title',
    'subtitle' => null,
    'description' => null,
    'step' => null,
    'image' => null,
    'compact' => false,
    'align' => 'center',
])

<section class="lbf-page-header bg-very-light-gray overflow-hidden {{ $compact ? 'lbf-page-header--compact' : '' }}">
    <div class="container">
        @if ($image && $align === 'split')
            <div class="row align-items-center g-0">
                <div class="col-md-6 d-flex flex-column justify-content-center text-center text-md-start page-title-extra-small">
                    @if ($step)
                        <span class="lbf-step-badge">{{ $step }}</span>
                    @endif
                    <h1 class="ls-0px fw-600 text-dark-gray mb-20px">{{ $title }}</h1>
                    @if ($subtitle)
                        <h2 class="fw-700 alt-font ls-minus-1px text-dark-gray w-90 mb-0 lg-w-100">{!! $subtitle !!}</h2>
                    @endif
                    @if ($description)
                        <p class="mt-20px mb-0">{{ $description }}</p>
                    @endif
                    @isset($actions)
                        <div class="mt-25px">{!! $actions !!}</div>
                    @endisset
                </div>
                <div class="col-md-6">
                    <div class="outside-box-right-20 sm-outside-box-left-20 lbf-header-image cover-background sm-h-300px xs-h-250px" style="background-image: url('{{ $image }}');"></div>
                </div>
            </div>
        @else
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    @if ($step)
                        <span class="lbf-step-badge">{{ $step }}</span>
                    @endif
                    <h1 class="ls-0px fw-600 text-dark-gray mb-20px">{{ $title }}</h1>
                    @if ($subtitle)
                        <h2 class="fw-700 alt-font ls-minus-1px text-dark-gray mb-15px">{!! $subtitle !!}</h2>
                    @endif
                    @if ($description)
                        <p class="w-80 mx-auto mb-0 lg-w-100">{{ $description }}</p>
                    @endif
                    @isset($actions)
                        <div class="mt-25px">{!! $actions !!}</div>
                    @endisset
                </div>
            </div>
        @endif
    </div>
</section>
