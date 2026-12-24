<x-filament-panels::page>
    <div wire:poll.30s class="hidden" aria-hidden="true"></div>
    @php
        $trainer = $this->getTrainer();
        $sessions = $this->sessions;
        $service = app(\App\Services\TrainerFeedbackService::class);
    @endphp

    <div class="lbf-page">
        @if (! $trainer)
            <div class="lbf-callout">
                <strong>Profil PT belum terhubung</strong>
                Hubungi admin untuk mengaitkan akun login Anda.
            </div>
        @else
            <div class="lbf-member-hero">
                <span class="lbf-member-hero__eyebrow">Jadwal</span>
                <h2>Jadwal Saya</h2>
                <p>
                    Latihan <strong>mulai dan selesai otomatis</strong> sesuai jam sesi.
                    Isi <strong>feedback</strong> atau <strong>progress</strong> selama sesi, plus {{ \App\Models\ClassScheduleSession::feedbackGraceMinutes() }} menit setelah jam selesai.
                    Setelah itu, member jatah PT otomatis ditandai <strong>tidak hadir</strong>.
                </p>
            </div>

            @forelse ($sessions as $session)
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">{{ $session->class_name }}</h3>
                            <p class="lbf-panel__desc">
                                {{ $session->day_label }}, {{ $session->session_date->translatedFormat('d M Y') }}
                                · {{ $session->time_range }}
                                · {{ $session->schedule?->display_title }}
                            </p>
                        </div>
                        <div class="lbf-session-card__actions" style="flex-wrap:wrap">
                            <span @class([
                                'lbf-pill',
                                'lbf-pill--muted' => $session->isWorkoutScheduled(),
                                'lbf-pill--warning' => $session->isWorkoutInProgress(),
                                'lbf-pill--success' => $session->isWorkoutCompleted(),
                            ])>{{ $session->workoutStatusLabel() }}</span>
                            <span class="lbf-pill lbf-pill--gold">{{ $session->bookings->count() }} member</span>
                        </div>
                    </div>

                    @if ($session->isWorkoutInProgress() && $session->workout_started_at)
                        <p class="lbf-session-card__sub" style="margin-bottom:0.85rem">
                            Berlangsung sejak {{ $session->workout_started_at->format('H:i') }}
                            · isi feedback/progress sebelum {{ substr((string) $session->end_time, 0, 5) }}
                        </p>
                    @elseif ($session->isWorkoutCompleted() && $session->workout_ended_at)
                        <p class="lbf-session-card__sub" style="margin-bottom:0.85rem">
                            Selesai {{ $session->workout_ended_at->format('d M Y H:i') }}
                            @if ($session->workout_started_at)
                                · dimulai {{ $session->workout_started_at->format('H:i') }}
                            @endif
                        </p>
                    @elseif ($session->isWorkoutScheduled())
                        <p class="lbf-session-card__sub" style="margin-bottom:0.85rem">
                            Otomatis mulai pukul {{ substr((string) $session->start_time, 0, 5) }}
                        </p>
                    @endif

                    @if ($session->bookings->isEmpty())
                        <div class="lbf-empty">Belum ada member yang memilih sesi ini.</div>
                    @else
                        <div class="lbf-session-list">
                            @foreach ($session->bookings as $booking)
                                <div class="lbf-session-card">
                                    <div class="lbf-daychip">
                                        <span class="lbf-daychip__day">MB</span>
                                        <span class="lbf-daychip__date">{{ strtoupper(substr($booking->user?->name ?? '?', 0, 1)) }}</span>
                                    </div>
                                    <div>
                                        <p class="lbf-session-card__title">{{ $booking->user?->name }}</p>
                                        <p class="lbf-session-card__meta">{{ $booking->user?->email }}</p>
                                        <p class="lbf-session-card__sub">
                                            {{ $booking->user?->membershipRegistration?->package_name ?? 'Paket —' }}
                                            @if ($booking->uses_pt_quota)
                                                · Jatah PT
                                            @endif
                                            @if ($booking->isNoShow())
                                                · Tidak latihan
                                            @endif
                                            @if ($booking->feedback)
                                                · Feedback sudah dikirim
                                            @endif
                                            @if ($booking->progressEntry)
                                                · Progress sudah dicatat
                                            @endif
                                        </p>
                                    </div>
                                    <div class="lbf-session-card__actions" style="flex-wrap:wrap;gap:0.4rem">
                                        @if ($booking->isNoShow())
                                            <span class="lbf-pill lbf-pill--danger">Tidak latihan</span>
                                        @elseif ($booking->feedback)
                                            <span class="lbf-pill lbf-pill--success">Ada feedback</span>
                                        @elseif ($service->canCreateFeedback($trainer, $booking))
                                            {{ ($this->createFeedbackAction)(['bookingId' => $booking->id]) }}
                                        @elseif ($session->isWorkoutInProgress())
                                            <span class="lbf-pill lbf-pill--warning">Sedang latihan</span>
                                        @elseif ($session->isWorkoutScheduled())
                                            <span class="lbf-pill lbf-pill--muted">Menunggu jam mulai</span>
                                        @else
                                            <span class="lbf-pill lbf-pill--muted">—</span>
                                        @endif

                                        @if ($service->canMarkNoShow($trainer, $booking))
                                            {{ ($this->markNoShowAction)(['bookingId' => $booking->id]) }}
                                        @endif

                                        @php
                                            $progressService = app(\App\Services\MemberProgressService::class);
                                            $canProgress = $progressService->canCreateEntry($trainer, $booking);
                                            $canEditProgress = $booking->progressEntry
                                                && $progressService->canEditEntry($trainer, $booking->progressEntry);
                                        @endphp
                                        @if ($canProgress || $canEditProgress)
                                            {{ ($this->recordProgressAction)(['bookingId' => $booking->id]) }}
                                        @elseif ($booking->progressEntry)
                                            <span class="lbf-pill lbf-pill--gold">Ada progress</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="lbf-callout">
                    <strong>Belum ada jadwal</strong>
                    Belum ada sesi yang menugaskan Anda sebagai PT.
                </div>
            @endforelse
        @endif
    </div>
</x-filament-panels::page>
