@props([
    'current' => null, // schedule|packages|form|pay
])

@php
    $steps = [
        ['key' => 'schedule', 'icon' => 'bi bi-calendar3', 'title' => 'Lihat Jadwal', 'desc' => 'Cek hari & jam kelas'],
        ['key' => 'packages', 'icon' => 'bi bi-box-seam', 'title' => 'Pilih Paket', 'desc' => 'Gym atau Workout'],
        ['key' => 'form', 'icon' => 'bi bi-person-vcard', 'title' => 'Isi Data', 'desc' => 'Formulir singkat'],
        ['key' => 'pay', 'icon' => 'bi bi-wallet2', 'title' => 'Bayar & Akun', 'desc' => 'Transfer lalu buat login'],
    ];
@endphp

<nav class="lbf-howto" aria-label="Cara mendaftar">
    <p class="lbf-howto__eyebrow">Alur pendaftaran</p>
    <ol class="lbf-howto__list">
        @foreach ($steps as $index => $step)
            @php
                $isCurrent = $current === $step['key'];
                $isDone = $current && array_search($current, array_column($steps, 'key'), true) > $index;
            @endphp
            <li class="lbf-howto__item {{ $isCurrent ? 'is-current' : '' }} {{ $isDone ? 'is-done' : '' }}">
                <span class="lbf-howto__num" aria-hidden="true">{{ $index + 1 }}</span>
                <span class="lbf-howto__icon" aria-hidden="true"><i class="{{ $step['icon'] }}"></i></span>
                <span class="lbf-howto__copy">
                    <span class="lbf-howto__title">{{ $step['title'] }}</span>
                    <span class="lbf-howto__desc">{{ $step['desc'] }}</span>
                </span>
            </li>
        @endforeach
    </ol>
</nav>
