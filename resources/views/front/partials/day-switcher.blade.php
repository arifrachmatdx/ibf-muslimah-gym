@props(['program', 'days', 'activeDay' => 'senin'])

<div class="lbf-day-switch" role="tablist">
    @foreach ($days as $dayKey => $dayLabel)
        <button type="button"
                class="lbf-day-switch__btn {{ $loop->first ? 'active is-active' : '' }}"
                data-bs-toggle="tab"
                data-bs-target="#schedule_{{ $program }}_{{ $dayKey }}"
                role="tab">
            {{ $dayLabel }}
        </button>
    @endforeach
</div>
