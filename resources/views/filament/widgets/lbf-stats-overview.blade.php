@php
    /** @var list<array{label: string, value: string|int, hint?: ?string, icon?: ?string, tone?: string, url?: ?string}> $cards */
    $cards = $cards ?? [];
    $heading = $heading ?? null;
    $description = $description ?? null;
@endphp

<x-filament-widgets::widget class="lbf-stats-widget">
    @if (filled($heading) || filled($description))
        <div class="lbf-stats-widget__intro">
            @if (filled($heading))
                <h3 class="lbf-stats-widget__heading">{{ $heading }}</h3>
            @endif
            @if (filled($description))
                <p class="lbf-stats-widget__desc">{{ $description }}</p>
            @endif
        </div>
    @endif

    <div
        @if ($pollingInterval ?? null)
            wire:poll.{{ $pollingInterval }}
        @endif
        class="lbf-stat-grid"
    >
        @foreach ($cards as $card)
            @php
                $tone = $card['tone'] ?? 'neutral';
                $url = $card['url'] ?? null;
                $tag = $url ? 'a' : 'div';
            @endphp
            <{{ $tag }}
                @if ($url) href="{{ $url }}" @endif
                @class([
                    'lbf-stat-card',
                    'lbf-stat-card--'.$tone,
                    'lbf-stat-card--link' => filled($url),
                ])
            >
                <div class="lbf-stat-card__top">
                    <span class="lbf-stat-card__icon" aria-hidden="true">
                        @if (! empty($card['icon']))
                            <x-filament::icon :icon="$card['icon']" class="lbf-stat-card__icon-svg" />
                        @endif
                    </span>
                    @if (filled($url))
                        <span class="lbf-stat-card__go" aria-hidden="true">→</span>
                    @endif
                </div>
                <p class="lbf-stat-card__label">{{ $card['label'] }}</p>
                <p @class([
                    'lbf-stat-card__value',
                    'lbf-stat-card__value--text' => is_string($card['value']) && ! is_numeric($card['value']),
                ])>{{ $card['value'] }}</p>
                @if (! empty($card['hint']))
                    <p class="lbf-stat-card__hint">{{ $card['hint'] }}</p>
                @endif
            </{{ $tag }}>
        @endforeach
    </div>
</x-filament-widgets::widget>
