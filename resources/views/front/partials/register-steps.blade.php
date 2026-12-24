@props(['current' => 1])

@php
    $steps = [
        1 => ['label' => 'Program', 'icon' => 'fa-solid fa-layer-group'],
        2 => ['label' => 'Paket', 'icon' => 'fa-solid fa-tags'],
        3 => ['label' => 'Info Member', 'icon' => 'fa-solid fa-user'],
        4 => ['label' => 'Riwayat', 'icon' => 'fa-solid fa-heart-pulse'],
        5 => ['label' => 'Pembayaran', 'icon' => 'fa-solid fa-wallet'],
        6 => ['label' => 'Buat Akun', 'icon' => 'fa-solid fa-circle-user'],
    ];
    $progress = round(($current / count($steps)) * 100);
@endphp

<div class="lbf-register-progress">
    <div class="lbf-register-progress__meta">
        <span class="lbf-register-progress__eyebrow">Proses Pendaftaran</span>
        <strong class="lbf-register-progress__count">Langkah {{ $current }} dari {{ count($steps) }}</strong>
    </div>
    <div class="lbf-register-progress__track" aria-hidden="true">
        <span class="lbf-register-progress__fill" style="width: {{ $progress }}%"></span>
    </div>

    <nav class="lbf-steps lbf-steps--premium" aria-label="Langkah pendaftaran">
        @foreach ($steps as $num => $step)
            <div class="lbf-steps__item {{ $current > $num ? 'is-done' : '' }} {{ $current === $num ? 'is-current' : '' }}">
                <span class="lbf-steps__num" aria-hidden="true">
                    @if ($current > $num)
                        <i class="bi bi-check-lg"></i>
                    @else
                        <i class="{{ $step['icon'] }}"></i>
                    @endif
                </span>
                <span class="lbf-steps__label">{{ $step['label'] }}</span>
            </div>
            @if (! $loop->last)
                <span class="lbf-steps__line {{ $current > $num ? 'is-done' : '' }}" aria-hidden="true"></span>
            @endif
        @endforeach
    </nav>
</div>
