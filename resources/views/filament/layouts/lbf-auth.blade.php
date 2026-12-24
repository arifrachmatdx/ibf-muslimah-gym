@props([
    'livewire' => null,
])

@php
    $panelId = filament()->getCurrentPanel()?->getId();
    $isAdmin = $panelId === 'admin';
    $isPt = $panelId === 'pt';
    $isOwner = $panelId === 'owner';
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <div class="lbf-auth">
        <aside class="lbf-auth__visual">
            <div class="lbf-auth__brand">
                <img src="{{ asset('images/ibf-workout-logo.png') }}" alt="IBF Workout">
                <span class="lbf-auth__brand-text">IBF Muslimah</span>
            </div>
            <div class="lbf-auth__copy">
                <span class="lbf-auth__eyebrow">
                    @if ($isAdmin)
                        Panel Admin
                    @elseif ($isOwner)
                        Panel Owner
                    @elseif ($isPt)
                        Panel PT
                    @else
                        Panel Member
                    @endif
                </span>
                <h1>
                    @if ($isAdmin)
                        Panel Admin IBF Muslimah
                    @elseif ($isOwner)
                        Panel Owner IBF Muslimah
                    @elseif ($isPt)
                        Panel Personal Trainer
                    @else
                        Panel Member IBF Muslimah
                    @endif
                </h1>
                <p>
                    @if ($isAdmin)
                        Kelola pendaftaran, jadwal kelas, dan verifikasi pembayaran dalam satu tempat.
                    @elseif ($isOwner)
                        Pantau laporan reservasi, jadwal, pembayaran, dan history aktivitas panel.
                    @elseif ($isPt)
                        Lihat member yang Anda dampingi dan berikan feedback setelah latihan selesai.
                    @else
                        Cek status keanggotaan dan pilih jadwal latihan dengan mudah.
                    @endif
                </p>
            </div>
        </aside>

        <section class="lbf-auth__panel">
            <div class="lbf-auth__card">
                <div class="lbf-auth__card-header">
                    <h2>
                        @if ($isAdmin)
                            Masuk Admin
                        @elseif ($isOwner)
                            Masuk Owner
                        @elseif ($isPt)
                            Masuk PT
                        @else
                            Masuk Member
                        @endif
                    </h2>
                    <p>
                        @if ($isAdmin)
                            Gunakan akun admin untuk mengelola sistem.
                        @elseif ($isOwner)
                            Gunakan akun owner untuk melihat laporan dan aktivitas operasional.
                        @elseif ($isPt)
                            Gunakan email & kata sandi yang diberikan admin.
                        @else
                            Gunakan email & kata sandi yang dibuat saat pendaftaran.
                        @endif
                    </p>
                </div>

                {{ $slot }}

                <p class="lbf-auth__hint">
                    @if ($isAdmin || $isPt || $isOwner)
                        <a href="{{ url('/') }}">Kembali ke beranda</a>
                    @else
                        Belum punya akun? <a href="{{ url('/daftar') }}">Daftar membership</a>
                        <br>
                        <a href="{{ url('/') }}">Kembali ke beranda</a>
                    @endif
                </p>
            </div>
        </section>
    </div>
</x-filament-panels::layout.base>
