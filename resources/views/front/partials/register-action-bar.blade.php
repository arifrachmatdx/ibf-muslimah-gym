@props([
    'previousUrl' => null,
    'previousLabel' => 'Kembali',
    'previousButton' => false,
    'previousAttributes' => '',
    'nextLabel' => null,
    'nextUrl' => null,
    'nextSubmit' => false,
    'nextType' => 'button',
    'nextAttributes' => '',
    'note' => null,
    'class' => '',
    'variant' => 'default',
])

@php
    $hasPrevious = $previousUrl || $previousButton;
    $hasNext = filled($nextLabel);
    $layoutClass = match (true) {
        $hasPrevious && $hasNext => 'lbf-register-actions--dual',
        default => 'lbf-register-actions--single',
    };
    $nextClass = $variant === 'whatsapp'
        ? 'lbf-btn-register lbf-btn-register--whatsapp'
        : 'lbf-btn-register lbf-btn-register--next';
@endphp

<div class="lbf-register-actions {{ $layoutClass }} {{ $class }}">
    @if ($hasPrevious)
        <div class="lbf-register-actions__item">
            @if ($previousButton)
                <button type="button"
                        class="lbf-btn-register lbf-btn-register--back w-100"
                        {!! $previousAttributes !!}>
                    <i class="feather icon-feather-arrow-left"></i>
                    <span>{{ $previousLabel }}</span>
                </button>
            @else
                <a href="{{ $previousUrl }}" class="lbf-btn-register lbf-btn-register--back w-100">
                    <i class="feather icon-feather-arrow-left"></i>
                    <span>{{ $previousLabel }}</span>
                </a>
            @endif
        </div>
    @endif

    @if ($hasNext)
        <div class="lbf-register-actions__item">
            @if ($nextSubmit)
                <button type="submit" class="{{ $nextClass }} w-100" {!! $nextAttributes !!}>
                    <span>{{ $nextLabel }}</span>
                    <i class="feather icon-feather-arrow-right"></i>
                </button>
            @elseif ($nextUrl)
                <a href="{{ $nextUrl }}" class="{{ $nextClass }} w-100">
                    <span>{{ $nextLabel }}</span>
                    <i class="feather icon-feather-arrow-right"></i>
                </a>
            @else
                <button type="{{ $nextType }}" class="{{ $nextClass }} w-100" {!! $nextAttributes !!}>
                    <span>{{ $nextLabel }}</span>
                    <i class="feather icon-feather-arrow-right"></i>
                </button>
            @endif
        </div>
    @endif

    @if ($note)
        <p class="lbf-register-actions__note">{{ $note }}</p>
    @endif
</div>
