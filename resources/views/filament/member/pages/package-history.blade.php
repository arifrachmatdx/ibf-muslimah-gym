<x-filament-panels::page>
    <div wire:poll.5s class="hidden" aria-hidden="true"></div>
    @php
        $registration = $this->getRegistration();
        $history = $this->history;
        $stats = $this->historyStats;
    @endphp

    <div class="lbf-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Keanggotaan</span>
            <h2>Riwayat Paket</h2>
            <p>Semua pengajuan tambah paket dan ganti paket, beserta status verifikasi admin.</p>
            <div class="lbf-member-hero__actions">
                <a href="{{ route('filament.member.pages.change-package') }}" class="lbf-btn lbf-btn--gold">Kelola Paket</a>
            </div>
        </div>

        @if (! $registration)
            <div class="lbf-callout">
                <strong>Data keanggotaan belum tersedia</strong>
                Hubungi admin IBF Muslimah.
            </div>
        @else
            <div class="lbf-meta-grid lbf-meta-grid--four">
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Total Pengajuan</div>
                    <div class="lbf-meta__value">{{ $stats['total'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Menunggu</div>
                    <div class="lbf-meta__value">{{ $stats['pending'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Disetujui</div>
                    <div class="lbf-meta__value">{{ $stats['approved'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Ditolak</div>
                    <div class="lbf-meta__value">{{ $stats['rejected'] }}</div>
                </div>
            </div>

            <div class="lbf-panel" style="margin-top:1.25rem">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Daftar Pengajuan</h3>
                        <p class="lbf-panel__desc">Diurutkan dari yang paling baru.</p>
                    </div>
                </div>

                @if ($history->isEmpty())
                    <div class="lbf-empty">
                        Belum ada riwayat pengajuan paket.
                        <a href="{{ route('filament.member.pages.change-package') }}" class="lbf-btn lbf-btn--gold" style="margin-top:0.75rem;display:inline-flex">Ajukan Paket</a>
                    </div>
                @else
                    <div class="lbf-session-list">
                        @foreach ($history as $item)
                            <div class="lbf-session-card lbf-session-card--mine">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">{{ $item->isAddRequest() ? 'TBH' : 'GNT' }}</span>
                                    <span class="lbf-daychip__date">{{ $item->payment_submitted_at?->format('d') ?? $item->created_at?->format('d') ?? '—' }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $item->request_type_label }}</p>
                                    <p class="lbf-session-card__meta">
                                        @if ($item->code)
                                            {{ $item->code }} ·
                                        @endif
                                        @if ($item->isChangeRequest())
                                            {{ $item->from_package_name ?? '—' }} → {{ $item->to_package_name }}
                                        @else
                                            {{ $item->to_type_label }} · {{ $item->to_package_name }}
                                        @endif
                                        · {{ $item->formatted_to_price }}
                                        @if ($item->to_with_pt)
                                            · +PT
                                        @endif
                                    </p>
                                    <p class="lbf-session-card__sub">
                                        Diajukan {{ $item->payment_submitted_at?->translatedFormat('d M Y, H:i') ?? $item->created_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                                        @if ($item->payment_verified_at)
                                            · Diproses {{ $item->payment_verified_at->translatedFormat('d M Y, H:i') }}
                                        @endif
                                    </p>
                                    <p class="lbf-session-card__sub" style="margin-top:0.25rem">
                                        Pembayaran: {{ $item->payment_status_label }}
                                    </p>
                                </div>
                                <div class="lbf-session-card__actions">
                                    <span @class([
                                        'lbf-pill',
                                        'lbf-pill--warning' => $item->status === \App\Models\MembershipPackageChange::STATUS_PENDING,
                                        'lbf-pill--success' => $item->status === \App\Models\MembershipPackageChange::STATUS_APPROVED,
                                        'lbf-pill--danger' => $item->status === \App\Models\MembershipPackageChange::STATUS_REJECTED,
                                    ])>{{ $item->status_label }}</span>
                                    <span @class([
                                        'lbf-pill',
                                        'lbf-pill--gold' => $item->isAddRequest(),
                                        'lbf-pill--muted' => $item->isChangeRequest(),
                                    ])>{{ $item->request_type_label }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
