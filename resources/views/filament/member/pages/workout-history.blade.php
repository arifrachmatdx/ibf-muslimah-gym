<x-filament-panels::page>
    @php
        $registration = $this->getRegistration();
        $history = $this->history;
        $stats = $this->historyStats;
        $showTrainer = $registration?->includesPersonalTrainer() ?? false;
    @endphp

    <div class="lbf-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Aktivitas</span>
            <h2>Riwayat Latihan</h2>
            <p>Ringkasan sesi selesai, izin tidak hadir, dan konfirmasi tidak latihan dari PT.</p>
            <div class="lbf-member-hero__actions">
                <a href="{{ url('/member/browse-schedules') }}" class="lbf-btn lbf-btn--gold">Pilih Jadwal Baru</a>
            </div>
        </div>

        @if (! $registration)
            <div class="lbf-callout">
                <strong>Data keanggotaan belum tersedia</strong>
                Hubungi admin IBF Muslimah.
            </div>
        @else
            <div class="lbf-meta-grid">
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Total Riwayat</div>
                    <div class="lbf-meta__value">{{ $stats['total'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Bulan Ini</div>
                    <div class="lbf-meta__value">{{ $stats['this_month'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Latihan Selesai</div>
                    <div class="lbf-meta__value">{{ $stats['completed'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Tidak Latihan</div>
                    <div class="lbf-meta__value">{{ $stats['no_show'] }}</div>
                </div>
            </div>

            <div class="lbf-panel" style="margin-top:1.25rem">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Daftar Latihan</h3>
                        <p class="lbf-panel__desc">Diurutkan dari yang paling baru.</p>
                    </div>
                </div>

                @if ($history->isEmpty())
                    <div class="lbf-empty">Belum ada riwayat latihan selesai. Setelah sesi berakhir, catatan akan muncul di sini.</div>
                @else
                    <div class="lbf-session-list">
                        @foreach ($history as $booking)
                            @php
                                $session = $booking->session;
                            @endphp
                            <div class="lbf-session-card lbf-session-card--mine">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">{{ $session->session_date->translatedFormat('D') }}</span>
                                    <span class="lbf-daychip__date">{{ $session->session_date->format('d') }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $session->class_name }}</p>
                                    <p class="lbf-session-card__meta">
                                        {{ $session->day_label }}, {{ $session->session_date->translatedFormat('d M Y') }}
                                        · {{ $session->time_range }}
                                    </p>
                                    <p class="lbf-session-card__sub">
                                        @if ($session->trainer)
                                            PT: {{ $session->trainer->name }}
                                            @if ($booking->uses_pt_quota)
                                                · Jatah PT
                                            @endif
                                            ·
                                        @elseif ($booking->uses_pt_quota)
                                            Jatah PT ·
                                        @endif
                                        Status latihan: {{ $session->workoutStatusLabel() }}
                                    </p>

                                    @if ($booking->isNoShow())
                                        <div class="lbf-callout" style="margin-top:0.75rem">
                                            <strong>Tidak latihan</strong>
                                            <br>
                                            Dikonfirmasi oleh PT
                                            @if ($booking->noShowMarker?->name)
                                                ({{ $booking->noShowMarker->name }})
                                            @elseif ($session->trainer?->name)
                                                ({{ $session->trainer->name }})
                                            @endif
                                            — member tidak hadir tanpa izin.
                                            @if ($booking->no_show_note)
                                                <br>
                                                <span class="lbf-session-card__sub">Catatan PT: {{ $booking->no_show_note }}</span>
                                            @endif
                                            @if ($booking->no_show_marked_at)
                                                <br>
                                                <span class="lbf-session-card__sub">Dicatat {{ $booking->no_show_marked_at->translatedFormat('d M Y, H:i') }}</span>
                                            @endif
                                            <br>
                                            <span class="lbf-session-card__sub">Jatah pertemuan PT tetap terhitung terpakai.</span>
                                        </div>
                                    @elseif ($booking->isExcused())
                                        <div class="lbf-callout" style="margin-top:0.75rem">
                                            <strong>{{ $booking->memberStatusLabel() }}</strong>
                                            <br>
                                            {{ $booking->excuse_reason }}
                                            @if ($booking->excused_at)
                                                <br>
                                                <span class="lbf-session-card__sub">Diajukan {{ $booking->excused_at->translatedFormat('d M Y, H:i') }}</span>
                                            @endif
                                            @if ($booking->isExcuseRejected())
                                                <br>
                                                <span class="lbf-session-card__sub">Jatah pertemuan PT tetap terhitung terpakai.</span>
                                            @elseif ($booking->isExcuseApproved())
                                                <br>
                                                <span class="lbf-session-card__sub">Jatah pertemuan PT tidak dikurangi.</span>
                                            @elseif ($booking->isExcusePending())
                                                <br>
                                                <span class="lbf-session-card__sub">Menunggu konfirmasi admin.</span>
                                            @endif
                                            @if ($booking->excuse_admin_note)
                                                <br>
                                                <span class="lbf-session-card__sub">Catatan admin: {{ $booking->excuse_admin_note }}</span>
                                            @endif
                                        </div>
                                    @elseif ($booking->feedback)
                                        <div class="lbf-callout" style="margin-top:0.75rem">
                                            <strong>Feedback dari {{ $booking->feedback->trainer?->name ?? 'PT' }}</strong>
                                            @if ($booking->feedback->rating)
                                                · Rating {{ $booking->feedback->rating }}/5
                                            @endif
                                            <br>
                                            {{ $booking->feedback->body }}
                                            @if ($booking->feedback->submitted_at)
                                                <br>
                                                <span class="lbf-session-card__sub">{{ $booking->feedback->submitted_at->translatedFormat('d M Y, H:i') }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <p class="lbf-session-card__sub" style="margin-top:0.5rem">Belum ada feedback dari PT.</p>
                                    @endif
                                </div>
                                <div class="lbf-session-card__actions">
                                    <span @class(['lbf-pill', $booking->memberStatusPillClass()])>{{ $booking->memberStatusLabel() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
