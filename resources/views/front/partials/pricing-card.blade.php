@props(['package', 'type', 'showButton' => true])

<div class="col">
    <div class="lbf-pricing-card {{ ($package['popular'] ?? false) ? 'lbf-pricing-card--popular' : '' }}">
        @if ($package['popular'] ?? false)
            <span class="lbf-pricing-card__badge">Paling Populer</span>
        @endif
        <div class="lbf-pricing-card__head">
            <span class="lbf-pricing-card__name">{{ $package['name'] }}</span>
            @if (! empty($package['subtitle']))
                <span class="lbf-pricing-card__subtitle">{{ $package['subtitle'] }}</span>
            @endif
            <div class="lbf-pricing-card__price">
                <small>Rp</small>{{ number_format($package['price'], 0, ',', '.') }}
            </div>
            <span class="lbf-pricing-card__period">{{ $package['period'] }}</span>
        </div>
        <ul class="lbf-pricing-card__features">
            @foreach ($package['features'] as $feature)
                @if ($feature['included'])
                    <li class="is-included">
                        <i class="bi bi-check-lg"></i>
                        {{ $feature['text'] }}
                    </li>
                @endif
            @endforeach
        </ul>
        @if ($showButton)
            <a href="{{ route('register.form', ['type' => $type, 'package' => $package['slug']]) }}"
               class="lbf-btn-register lbf-btn-register--next mt-auto">
                <span>Daftar Paket Ini</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        @endif
    </div>
</div>
