<x-filament-panels::page>
    <div wire:poll.30s class="hidden" aria-hidden="true"></div>
    @php
        $wa = app(\App\Services\MemberWhatsAppService::class);
        $tomorrow = $this->tomorrowBookings;
        $overdue = $this->overdueRegistrations;
    @endphp

    <div class="lbf-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Komunikasi</span>
            <h2>Pengingat WhatsApp</h2>
            <p>
                Klik tombol untuk membuka WhatsApp Web/App dengan pesan siap kirim.
                Admin tetap mengirim secara manual ke nomor member.
            </p>
        </div>

        <div class="lbf-panel">
            <div class="lbf-panel__head">
                <div>
                    <h3 class="lbf-panel__title">Pengingat latihan H-1</h3>
                    <p class="lbf-panel__desc">
                        Member yang sudah memilih jadwal untuk
                        <strong>{{ now()->addDay()->translatedFormat('l, d M Y') }}</strong>.
                    </p>
                </div>
                <span class="lbf-pill lbf-pill--{{ $tomorrow->isEmpty() ? 'muted' : 'warning' }}">
                    {{ $tomorrow->count() }} member
                </span>
            </div>

            @if ($tomorrow->isEmpty())
                <div class="lbf-empty">Tidak ada jadwal member untuk besok.</div>
            @else
                <div class="lbf-session-list">
                    @foreach ($tomorrow as $booking)
                        @php
                            $phone = $wa->memberPhone($booking);
                            $url = $wa->trainingReminderUrl($booking);
                            $session = $booking->session;
                        @endphp
                        <div class="lbf-session-card">
                            <div class="lbf-daychip">
                                @if ($booking->isOpenGym())
                                    <span class="lbf-daychip__day">{{ $booking->open_date?->translatedFormat('D') }}</span>
                                    <span class="lbf-daychip__date">{{ $booking->open_date?->format('d') }}</span>
                                @else
                                    <span class="lbf-daychip__day">{{ $session?->session_date?->translatedFormat('D') }}</span>
                                    <span class="lbf-daychip__date">{{ $session?->session_date?->format('d') }}</span>
                                @endif
                            </div>
                            <div class="lbf-session-card__body">
                                <p class="lbf-session-card__title">{{ $booking->user?->name }}</p>
                                <p class="lbf-session-card__meta">
                                    @if ($booking->isOpenGym())
                                        Kunjungan Gym · {{ $booking->open_time_range }}
                                    @else
                                        {{ $session?->class_name }} · {{ $session?->time_range }}
                                    @endif
                                    @if ($booking->uses_pt_quota)
                                        · Jatah PT
                                    @endif
                                </p>
                                <p class="lbf-session-card__sub">
                                    {{ $phone ?: 'Nomor WA belum ada' }}
                                    · {{ $booking->user?->email }}
                                </p>
                            </div>
                            <div class="lbf-session-card__actions">
                                @if ($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="lbf-btn lbf-btn--gold">
                                        Kirim WA
                                    </a>
                                @else
                                    <span class="lbf-pill lbf-pill--danger">No. WA kosong</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="lbf-panel">
            <div class="lbf-panel__head">
                <div>
                    <h3 class="lbf-panel__title">Belum pilih jadwal (≥ {{ \App\Services\MemberWhatsAppService::OVERDUE_DAYS }} hari)</h3>
                    <p class="lbf-panel__desc">
                        Paket per bulan / per bulan + PT yang sudah diverifikasi tapi belum pernah memilih jadwal.
                    </p>
                </div>
                <span class="lbf-pill lbf-pill--{{ $overdue->isEmpty() ? 'muted' : 'warning' }}">
                    {{ $overdue->count() }} member
                </span>
            </div>

            @if ($overdue->isEmpty())
                <div class="lbf-empty">Tidak ada member yang perlu diingatkan saat ini.</div>
            @else
                <div class="lbf-session-list">
                    @foreach ($overdue as $registration)
                        @php
                            $url = $wa->chooseScheduleReminderUrl($registration);
                            $days = $registration->payment_verified_at
                                ? $registration->payment_verified_at->diffInDays(now())
                                : null;
                        @endphp
                        <div class="lbf-session-card">
                            <div class="lbf-daychip">
                                <span class="lbf-daychip__day">MB</span>
                                <span class="lbf-daychip__date">{{ strtoupper(substr($registration->name ?? '?', 0, 1)) }}</span>
                            </div>
                            <div class="lbf-session-card__body">
                                <p class="lbf-session-card__title">{{ $registration->name }}</p>
                                <p class="lbf-session-card__meta">
                                    {{ $registration->package_name }}
                                    · Verifikasi {{ $registration->payment_verified_at?->translatedFormat('d M Y') }}
                                    @if ($days !== null)
                                        · {{ $days }} hari lalu
                                    @endif
                                </p>
                                <p class="lbf-session-card__sub">
                                    {{ $registration->phone ?: 'Nomor WA belum ada' }}
                                    · {{ $registration->email }}
                                </p>
                            </div>
                            <div class="lbf-session-card__actions">
                                @if ($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="lbf-btn lbf-btn--gold">
                                        Kirim WA
                                    </a>
                                @else
                                    <span class="lbf-pill lbf-pill--danger">No. WA kosong</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
