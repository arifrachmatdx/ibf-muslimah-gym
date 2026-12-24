<x-filament-panels::page>
    @php
        $trainer = $this->getTrainer();
        $todaySessions = $this->todaySessions;
    @endphp

    <div class="lbf-page">
        @if (! $trainer)
            <div class="lbf-callout">
                <strong>Profil PT belum terhubung</strong>
                Hubungi admin untuk mengaitkan akun login Anda ke data Personal Trainer.
            </div>
        @else
            <div class="lbf-member-hero">
                <span class="lbf-member-hero__eyebrow">Panel PT</span>
                <h2>Halo, {{ $trainer->name }}</h2>
                <p>Kelola member yang Anda dampingi. Latihan berjalan otomatis sesuai jam sesi — isi feedback/progress sebelum sesi berakhir.</p>
                <div class="lbf-member-hero__actions">
                    <a href="{{ url('/pt/feedbacks') }}" class="lbf-btn lbf-btn--gold">Isi Feedback</a>
                    <a href="{{ url('/pt/my-schedules') }}" class="lbf-btn lbf-btn--ghost">Lihat Jadwal</a>
                    <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="inline">
                        @csrf
                        <button type="submit" class="lbf-btn lbf-btn--ghost">Keluar</button>
                    </form>
                </div>
            </div>

            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Sesi Hari Ini</h3>
                        <p class="lbf-panel__desc">{{ now()->translatedFormat('l, d M Y') }}</p>
                    </div>
                </div>

                @forelse ($todaySessions as $session)
                    <div class="lbf-session-card" style="margin-bottom:0.7rem">
                        <div class="lbf-daychip">
                            <span class="lbf-daychip__day">{{ $session->session_date->translatedFormat('D') }}</span>
                            <span class="lbf-daychip__date">{{ $session->session_date->format('d') }}</span>
                        </div>
                        <div>
                            <p class="lbf-session-card__title">{{ $session->class_name }}</p>
                            <p class="lbf-session-card__meta">{{ $session->time_range }}</p>
                            <p class="lbf-session-card__sub">
                                {{ $session->bookings->count() }} member terdaftar
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="lbf-empty">Tidak ada sesi hari ini.</div>
                @endforelse
            </div>
        @endif
    </div>
</x-filament-panels::page>
