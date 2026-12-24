@props(['active' => 'gym', 'prefix' => ''])

<div class="lbf-program-switch" role="tablist">
    @foreach (config('membership.types') as $key => $type)
        <button type="button"
                class="lbf-program-switch__btn {{ $active === $key ? 'active is-active' : '' }}"
                data-bs-toggle="tab"
                data-bs-target="#{{ $prefix }}{{ $key }}"
                role="tab"
                aria-selected="{{ $active === $key ? 'true' : 'false' }}">
            <span class="lbf-program-switch__icon"><i class="{{ $type['icon'] }}"></i></span>
            <span class="lbf-program-switch__text">
                <span class="lbf-program-switch__title">{{ $type['short_label'] }}</span>
                <span class="lbf-program-switch__desc">{{ $type['label'] }}</span>
            </span>
        </button>
    @endforeach
</div>
