<x-filament-panels::page>
    <div wire:poll.5s class="hidden" aria-hidden="true"></div>
    @php
        $registration = $this->getRegistration();
        $user = auth()->user();
    @endphp

    <div class="lbf-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Panel Member</span>
            <h2>Halo, {{ $user->name }}</h2>
            <p>Selamat datang di IBF Muslimah. Cek status keanggotaan dan pilih jadwal latihan Anda di sini.</p>
        </div>

        @if ($registration)
            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Ringkasan Keanggotaan</h3>
                        <p class="lbf-panel__desc">Informasi paket dan status akun Anda saat ini.</p>
                    </div>
                    <div class="lbf-status-row" style="margin-top:0">
                        <span @class([
                            'lbf-pill',
                            'lbf-pill--success' => $registration->status === 'approved',
                            'lbf-pill--warning' => $registration->status === 'pending',
                            'lbf-pill--danger' => $registration->status === 'rejected',
                            'lbf-pill--gold' => ! in_array($registration->status, ['approved', 'pending', 'rejected'], true),
                        ])>{{ $registration->status_label }}</span>
                        <span @class([
                            'lbf-pill',
                            'lbf-pill--success' => $registration->payment_status === 'verified',
                            'lbf-pill--warning' => in_array($registration->payment_status, ['pending', 'submitted'], true),
                            'lbf-pill--danger' => $registration->payment_status === 'rejected',
                            'lbf-pill--muted' => ! in_array($registration->payment_status, ['verified', 'pending', 'submitted', 'rejected'], true),
                        ])>{{ $registration->payment_status_label }}</span>
                    </div>
                </div>

                <div class="lbf-meta-grid">
                    <div class="lbf-meta">
                        <div class="lbf-meta__label">Program</div>
                        <div class="lbf-meta__value">{{ $registration->type_label }}</div>
                    </div>
                    <div class="lbf-meta">
                        <div class="lbf-meta__label">Paket</div>
                        <div class="lbf-meta__value">{{ $registration->package_name }}</div>
                    </div>
                    <div class="lbf-meta">
                        <div class="lbf-meta__label">Harga</div>
                        <div class="lbf-meta__value">{{ $registration->formatted_price }}</div>
                    </div>
                    <div class="lbf-meta">
                        <div class="lbf-meta__label">Email</div>
                        <div class="lbf-meta__value">{{ $registration->email }}</div>
                    </div>
                    <div class="lbf-meta">
                        <div class="lbf-meta__label">Telepon</div>
                        <div class="lbf-meta__value">{{ $registration->phone ?: '—' }}</div>
                    </div>
                    <div class="lbf-meta">
                        <div class="lbf-meta__label">Tanggal Daftar</div>
                        <div class="lbf-meta__value">{{ $registration->created_at?->translatedFormat('d M Y, H:i') }}</div>
                    </div>
                </div>

                @if (! $registration->isVerified())
                    <div class="lbf-callout" style="margin-top:1rem">
                        <strong>Menunggu verifikasi admin</strong>
                        Fitur jadwal, riwayat, dan keanggotaan akan muncul setelah pembayaran Anda diverifikasi oleh tim IBF Muslimah.
                        @if ($registration->payment_status !== \App\Models\MembershipRegistration::PAYMENT_VERIFIED)
                            <a href="https://wa.me/{{ config('payment.whatsapp_confirm') }}?text={{ urlencode('Konfirmasi pembayaran membership IBF - '.$registration->name.' - '.$registration->package_name) }}"
                               target="_blank"
                               rel="noopener"
                               class="lbf-btn lbf-btn--whatsapp"
                               style="margin-top:0.85rem">
                                Konfirmasi via WhatsApp
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            @php
                $recentFeedbacks = $this->recentFeedbacks;
            @endphp
            @if ($recentFeedbacks->isNotEmpty())
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">Feedback dari PT</h3>
                            <p class="lbf-panel__desc">Catatan latihan terbaru dari personal trainer Anda.</p>
                        </div>
                    </div>
                    <div class="lbf-session-list">
                        @foreach ($recentFeedbacks as $feedback)
                            <div class="lbf-session-card">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">PT</span>
                                    <span class="lbf-daychip__date">{{ $feedback->rating ? $feedback->rating : '—' }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $feedback->session?->class_name ?? 'Latihan' }}</p>
                                    <p class="lbf-session-card__meta">
                                        Dari {{ $feedback->trainer?->name ?? 'PT' }}
                                        · {{ $feedback->submitted_at?->translatedFormat('d M Y H:i') }}
                                    </p>
                                    <p class="lbf-session-card__sub">{{ $feedback->body }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @else
            <div class="lbf-callout">
                <strong>Data keanggotaan belum terhubung</strong>
                Hubungi admin IBF Muslimah jika akun Anda sudah seharusnya punya membership.
            </div>
        @endif
    </div>
</x-filament-panels::page>
