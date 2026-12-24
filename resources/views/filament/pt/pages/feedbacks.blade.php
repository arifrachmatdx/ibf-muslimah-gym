<x-filament-panels::page>
    @php
        $trainer = $this->getTrainer();
        $pending = $this->pendingBookings;
        $submitted = $this->submittedFeedbacks;
        $service = app(\App\Services\TrainerFeedbackService::class);
        $progressService = app(\App\Services\MemberProgressService::class);
    @endphp

    <div class="lbf-page">
        @if (! $trainer)
            <div class="lbf-callout">
                <strong>Profil PT belum terhubung</strong>
                Hubungi admin untuk mengaitkan akun login Anda.
            </div>
        @else
            <div class="lbf-member-hero">
                <span class="lbf-member-hero__eyebrow">Feedback</span>
                <h2>Feedback Latihan</h2>
                <p>
                    Latihan mulai/selesai otomatis sesuai jam sesi.
                    Isi feedback atau progress selama sesi, plus {{ \App\Models\ClassScheduleSession::feedbackGraceMinutes() }} menit setelah jam selesai.
                    Setelah itu, member jatah PT otomatis <strong>tidak hadir</strong>.
                </p>
            </div>

            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Menunggu Feedback</h3>
                        <p class="lbf-panel__desc">Sesi yang sudah Anda akhiri dan belum ada feedback.</p>
                    </div>
                    <span class="lbf-pill lbf-pill--warning">{{ $pending->count() }} pending</span>
                </div>

                @if ($pending->isEmpty())
                    <div class="lbf-empty">Tidak ada feedback yang menunggu.</div>
                @else
                    <div class="lbf-session-list">
                        @foreach ($pending as $booking)
                            <div class="lbf-session-card">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">{{ $booking->session?->session_date?->translatedFormat('D') }}</span>
                                    <span class="lbf-daychip__date">{{ $booking->session?->session_date?->format('d') }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $booking->user?->name }}</p>
                                    <p class="lbf-session-card__meta">
                                        {{ $booking->session?->class_name }}
                                        · {{ $booking->session?->day_label }}, {{ $booking->session?->session_date?->translatedFormat('d M Y') }}
                                        · {{ $booking->session?->time_range }}
                                    </p>
                                    <p class="lbf-session-card__sub">{{ $booking->user?->email }}</p>
                                </div>
                                <div class="lbf-session-card__actions" style="flex-wrap:wrap;gap:0.4rem">
                                    @php
                                        $canProgress = $progressService->canCreateEntry($trainer, $booking);
                                        $canEditProgress = $booking->progressEntry
                                            && $progressService->canEditEntry($trainer, $booking->progressEntry);
                                    @endphp
                                    {{ ($this->createFeedbackAction)(['bookingId' => $booking->id]) }}
                                    @if ($service->canMarkNoShow($trainer, $booking))
                                        {{ ($this->markNoShowAction)(['bookingId' => $booking->id]) }}
                                    @endif
                                    @if ($canProgress || $canEditProgress)
                                        {{ ($this->recordProgressAction)(['bookingId' => $booking->id]) }}
                                    @elseif ($booking->progressEntry)
                                        <span class="lbf-pill lbf-pill--success">Ada progress</span>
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
                        <h3 class="lbf-panel__title">Feedback Terkirim</h3>
                        <p class="lbf-panel__desc">Riwayat feedback yang sudah Anda kirim.</p>
                    </div>
                </div>

                @if ($submitted->isEmpty())
                    <div class="lbf-empty">Belum ada feedback terkirim.</div>
                @else
                    <div class="lbf-session-list">
                        @foreach ($submitted as $feedback)
                            <div class="lbf-session-card">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">{{ $feedback->session?->session_date?->translatedFormat('D') }}</span>
                                    <span class="lbf-daychip__date">{{ $feedback->session?->session_date?->format('d') }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $feedback->member?->name }}</p>
                                    <p class="lbf-session-card__meta">
                                        {{ $feedback->session?->class_name }}
                                        · {{ $feedback->session?->session_date?->translatedFormat('d M Y') }}
                                        @if ($feedback->rating)
                                            · Rating {{ $feedback->rating }}/5
                                        @endif
                                    </p>
                                    <p class="lbf-session-card__sub">{{ $feedback->body }}</p>
                                    <p class="lbf-session-card__sub">Dikirim {{ $feedback->submitted_at?->format('d M Y H:i') }}</p>
                                </div>
                                <div class="lbf-session-card__actions">
                                    @if ($service->canEditFeedback($trainer, $feedback))
                                        {{ ($this->editFeedbackAction)(['feedbackId' => $feedback->id]) }}
                                    @else
                                        <span class="lbf-pill lbf-pill--muted">Terkunci</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
