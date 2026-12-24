<x-filament-panels::page>
    <div wire:poll.5s class="hidden" aria-hidden="true"></div>
    @php
        $registration = $this->getRegistration();
        $activePackages = $this->activePackages;
        $schedules = $this->schedules;
        $myBookings = $this->myBookings;
        $quota = $this->bookingQuota;
        $quotaFull = $quota['limit'] !== null && ($quota['remaining'] ?? null) === 0;
        $programLabels = $activePackages->pluck('type_label')->unique()->implode(' · ');
        $packageNames = $activePackages->pluck('package_name')->implode(' · ');
    @endphp

    <div class="lbf-page">
        @if (! $registration)
            <div class="lbf-callout">
                <strong>Data keanggotaan belum tersedia</strong>
                Akun Anda belum terhubung ke pendaftaran membership. Hubungi admin IBF Muslimah.
            </div>
        @else
            <div class="lbf-member-hero">
                <span class="lbf-member-hero__eyebrow">{{ $programLabels ?: $registration->type_label }}</span>
                <h2>Pilih Jadwal Latihan</h2>
                <p>Semua jadwal tersedia dari <strong>hari ini</strong> ke depan
                    (hari ini ditutup setelah jam {{ config('schedule.gym_hours.close', '16:00') }}).
                    @if ($quota['has_pt_quota'] ?? false)
                        Pertemuan PT dibatasi 8× / bulan.
                    @endif
                </p>
            </div>

            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Paket Anda</h3>
                        <p class="lbf-panel__desc">{{ $packageNames ?: $registration->package_name }} · {{ $registration->status_label }}</p>
                    </div>
                    <span @class([
                        'lbf-pill',
                        'lbf-pill--success' => $registration->payment_status === 'verified',
                        'lbf-pill--warning' => in_array($registration->payment_status, ['pending', 'submitted'], true),
                        'lbf-pill--danger' => $registration->payment_status === 'rejected',
                        'lbf-pill--muted' => ! in_array($registration->payment_status, ['verified', 'pending', 'submitted', 'rejected'], true),
                    ])>{{ $registration->payment_status_label }}</span>
                </div>

                <div @class(['lbf-quota', 'lbf-quota--full' => $quotaFull])>
                    <div>
                        <div class="lbf-quota__label">Kuota Jadwal</div>
                        <div class="lbf-quota__value">
                            @if ($quota['limit'] === null)
                                Tanpa batas
                            @else
                                {{ $quota['used'] }} / {{ $quota['limit'] }} terpakai
                            @endif
                        </div>
                        <p class="lbf-quota__hint">{{ $quota['label'] }}</p>
                    </div>
                    @if ($quotaFull)
                        <span class="lbf-pill lbf-pill--danger">Kuota habis</span>
                    @elseif ($quota['limit'] === null)
                        <span class="lbf-pill lbf-pill--gold">Tanpa batas</span>
                    @else
                        <span class="lbf-pill lbf-pill--gold">Sisa {{ $quota['remaining'] }}</span>
                    @endif
                </div>

                @if ($quota['has_pt_quota'] ?? false)
                    @php
                        $ptFull = ($quota['pt_remaining'] ?? 0) === 0;
                    @endphp
                    <div @class(['lbf-quota', 'lbf-quota--full' => $ptFull]) style="margin-top:0.75rem">
                        <div>
                            <div class="lbf-quota__label">Kuota Pertemuan PT</div>
                            <div class="lbf-quota__value">
                                {{ $quota['pt_used'] }} / {{ $quota['pt_limit'] }} terpakai bulan ini
                            </div>
                            <p class="lbf-quota__hint">
                                Saat pilih jadwal, Anda menentukan apakah memakai jatah PT atau hanya latihan biasa.
                            </p>
                        </div>
                        @if ($ptFull)
                            <span class="lbf-pill lbf-pill--danger">PT habis</span>
                        @else
                            <span class="lbf-pill lbf-pill--gold">Sisa {{ $quota['pt_remaining'] }}</span>
                        @endif
                    </div>
                @endif
            </div>

            @if ($myBookings->isNotEmpty())
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">Jadwal Saya</h3>
                            <p class="lbf-panel__desc">
                                Booking aktif Anda.
                                Selesai? Lihat di <a href="{{ url('/member/workout-history') }}">Riwayat Latihan</a>.
                            </p>
                        </div>
                    </div>

                    <ul class="lbf-rule-list" aria-label="Aturan jadwal">
                        <li>
                            <span class="lbf-rule-list__label">Batalkan</span>
                            <span class="lbf-rule-list__text">
                                1× kesempatan · min. 15 menit sebelum mulai
                                @if ($quota['cancel_used'] ?? false)
                                    · <em>sudah dipakai</em>
                                @endif
                            </span>
                        </li>
                        @if ($quota['has_pt_quota'] ?? false)
                            <li>
                                <span class="lbf-rule-list__label">Izin</span>
                                <span class="lbf-rule-list__text">
                                    Hari H · jatah PT · sampai sesi selesai · menunggu konfirmasi admin
                                </span>
                            </li>
                        @endif
                    </ul>

                    <div class="lbf-session-list">
                        @foreach ($myBookings as $booking)
                            @php
                                $cancel = $this->cancelAvailabilityFor($booking->id);
                                $excuse = $this->excuseAvailabilityFor($booking->id);
                                $session = $booking->session;
                                $isOpenGym = $booking->isOpenGym();
                                $cancelUsed = ! $cancel['allowed'] && str_contains((string) ($cancel['reason'] ?? ''), 'sudah digunakan');
                            @endphp
                            <div class="lbf-session-card lbf-session-card--mine">
                                <div class="lbf-daychip">
                                    @if ($isOpenGym)
                                        <span class="lbf-daychip__day">{{ $booking->open_date?->translatedFormat('D') }}</span>
                                        <span class="lbf-daychip__date">{{ $booking->open_date?->format('d') }}</span>
                                    @else
                                        <span class="lbf-daychip__day">{{ $session->session_date->translatedFormat('D') }}</span>
                                        <span class="lbf-daychip__date">{{ $session->session_date->format('d') }}</span>
                                    @endif
                                </div>
                                <div class="lbf-session-card__body">
                                    @if ($isOpenGym)
                                        <p class="lbf-session-card__title">Kunjungan Gym</p>
                                        <p class="lbf-session-card__meta">
                                            {{ $booking->open_date?->translatedFormat('d M Y') }}
                                            · {{ $booking->open_time_range }}
                                        </p>
                                    @else
                                        <p class="lbf-session-card__title">{{ $session->class_name }}</p>
                                        <p class="lbf-session-card__meta">
                                            {{ $session->day_label }}, {{ $session->session_date->translatedFormat('d M Y') }}
                                            · {{ $session->time_range }}
                                        </p>
                                        @if ($booking->uses_pt_quota && $booking->selectedTrainer)
                                            <p class="lbf-session-card__sub">PT: {{ $booking->selectedTrainer->name }}</p>
                                        @elseif ($session->trainersLabel() !== '')
                                            <p class="lbf-session-card__sub">{{ $session->trainersLabel() }}</p>
                                        @endif
                                    @endif

                                    <div class="lbf-tag-row">
                                        <span @class(['lbf-pill', $booking->memberStatusPillClass()])>
                                            {{ $booking->memberStatusLabel() }}
                                        </span>
                                        @if ($booking->uses_pt_quota)
                                            <span class="lbf-pill lbf-pill--gold">Jatah PT</span>
                                        @endif
                                        @if ($cancelUsed)
                                            <span class="lbf-pill lbf-pill--muted">Batal sudah dipakai</span>
                                        @elseif ($cancel['allowed'] && $cancel['deadline'])
                                            <span class="lbf-pill lbf-pill--muted">
                                                Batal s/d {{ $cancel['deadline']->format('H:i') }}
                                            </span>
                                        @elseif (! $cancel['allowed'] && filled($cancel['reason']) && ! $cancelUsed)
                                            <span class="lbf-pill lbf-pill--warning" title="{{ $cancel['reason'] }}">
                                                Tidak bisa dibatalkan
                                            </span>
                                        @endif
                                    </div>

                                    @if ($booking->feedback)
                                        <div class="lbf-callout lbf-callout--compact">
                                            <strong>Feedback dari {{ $booking->feedback->trainer?->name ?? 'PT' }}</strong>
                                            @if ($booking->feedback->rating)
                                                Rating {{ $booking->feedback->rating }}/5
                                                <br>
                                            @endif
                                            {{ $booking->feedback->body }}
                                        </div>
                                    @endif
                                </div>
                                <div class="lbf-session-card__actions">
                                    @if ($cancel['allowed'])
                                        {{ ($this->cancelBookingAction)(['bookingId' => $booking->id]) }}
                                    @endif
                                    @if ($excuse['allowed'])
                                        {{ ($this->submitExcuseAction)(['bookingId' => $booking->id]) }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @forelse ($schedules as $schedule)
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">
                                Jadwal {{ $schedule->type_label }}
                            </h3>
                            <p class="lbf-panel__desc">
                                Dari hari ini ke depan · paket {{ $schedule->type_label }} Anda
                                @if ($schedule->week_label)
                                    · periode admin {{ $schedule->week_label }}
                                @endif
                            </p>
                        </div>
                        <span class="lbf-pill lbf-pill--{{ $schedule->type === 'gym' ? 'success' : 'info' }}">{{ $schedule->type_label }}</span>
                    </div>

                    <div class="lbf-day-groups">
                        @php
                            $sessionsByDate = $schedule->sessions->groupBy(fn ($session) => $session->session_date->format('Y-m-d'));
                        @endphp
                        @forelse ($sessionsByDate as $dateKey => $daySessions)
                            @php
                                $first = $daySessions->first();
                                $isToday = $first->session_date->isToday();
                                $isTomorrow = $first->session_date->isTomorrow();
                                $slotCount = $daySessions->count();
                            @endphp
                            <details class="lbf-day-group" @if ($isToday || $isTomorrow || $loop->index < 2) open @endif>
                                <summary class="lbf-day-group__summary">
                                    <div class="lbf-daychip">
                                        <span class="lbf-daychip__day">{{ $first->session_date->translatedFormat('D') }}</span>
                                        <span class="lbf-daychip__date">{{ $first->session_date->format('d') }}</span>
                                    </div>
                                    <div class="lbf-day-group__meta">
                                        <p class="lbf-day-group__title">{{ $first->day_label }}, {{ $first->session_date->translatedFormat('d M Y') }}</p>
                                        <p class="lbf-day-group__sub">
                                            {{ $slotCount }} latihan
                                            @if ($isToday && $this->isTodayOperationalClosed())
                                                · Hari ini · tutup setelah {{ config('schedule.gym_hours.close', '16:00') }}
                                            @elseif ($isToday)
                                                · Hari ini · bisa dipilih
                                            @elseif ($isTomorrow)
                                                · Besok · bisa dipilih
                                            @else
                                                · bisa dipilih
                                            @endif
                                        </p>
                                    </div>
                                    <span class="lbf-day-group__chevron" aria-hidden="true"></span>
                                </summary>

                                <div class="lbf-day-group__body lbf-session-list">
                                    @foreach ($daySessions as $session)
                                        @php
                                            $booked = $this->isBooked($session->id);
                                            $booking = $booked ? $this->bookingForSession($session->id) : null;
                                            $full = $session->isFull();
                                            $past = $session->session_date->isPast() && ! $session->session_date->isToday();
                                            $quotaBlocked = ! $booked && ! $quota['can_book'];
                                            $outsideWindow = ! $booked && ! $past && ! $this->canBookSession($session);
                                            $sessionEnded = ! $booked && $isToday && $session->hasEnded();
                                        @endphp
                                        <div @class([
                                            'lbf-session-card',
                                            'lbf-session-card--booked' => $booked && ! ($booking?->isFinished() ?? false),
                                            'lbf-session-card--full' => $full && ! $booked,
                                        ])>
                                            <div class="lbf-daychip lbf-daychip--time">
                                                <span class="lbf-daychip__day">Jam</span>
                                                <span class="lbf-daychip__date">{{ substr((string) $session->start_time, 0, 5) }}</span>
                                            </div>
                                            <div>
                                                <p class="lbf-session-card__title">{{ $session->class_name }}</p>
                                                <p class="lbf-session-card__meta">{{ $session->time_range }}</p>
                                                <p class="lbf-session-card__sub">
                                                    @if ($session->trainersLabel() !== '')
                                                        {{ $session->trainersLabel() }} ·
                                                    @endif
                                                    {{ $session->availabilityLabel() }}
                                                </p>
                                            </div>
                                            <div class="lbf-session-card__actions">
                                                @if ($booking)
                                                    <span @class(['lbf-pill', $booking->memberStatusPillClass()])>{{ $booking->memberStatusLabel() }}</span>
                                                @elseif ($past)
                                                    <span class="lbf-pill lbf-pill--muted">Sudah lewat</span>
                                                @elseif ($sessionEnded || ($isToday && $this->isTodayOperationalClosed()))
                                                    <span class="lbf-pill lbf-pill--muted">Jam operasional selesai</span>
                                                @elseif ($full)
                                                    <span class="lbf-pill lbf-pill--danger">Kuota penuh</span>
                                                @elseif ($quotaBlocked)
                                                    <span class="lbf-pill lbf-pill--warning">Kuota paket habis</span>
                                                @elseif ($outsideWindow)
                                                    <span class="lbf-pill lbf-pill--muted">{{ $this->bookingClosedLabel($session) }}</span>
                                                @else
                                                    {{ ($this->bookSessionAction)(['sessionId' => $session->id]) }}
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @empty
                            <div class="lbf-empty">Belum ada sesi pada periode jadwal ini.</div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="lbf-callout">
                    <strong>Belum ada jadwal</strong>
                    Belum ada jadwal publik untuk program {{ $programLabels ?: $registration->type_label }}. Silakan cek lagi nanti.
                </div>
            @endforelse
        @endif
    </div>
</x-filament-panels::page>
