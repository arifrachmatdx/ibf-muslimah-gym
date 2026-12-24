<x-filament-panels::page>
    @php
        $profile = $this->profile;
        $entries = $this->entries;
        $summary = $this->summary;
    @endphp

    <div class="lbf-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Progress</span>
            <h2>Progress Latihan</h2>
            <p>Baseline berat dari pendaftaran dan metrik yang dicatat PT setelah tiap pertemuan jatah PT.</p>
            <div class="lbf-member-hero__actions">
                <a href="{{ url('/member/workout-history') }}" class="lbf-btn lbf-btn--ghost">Riwayat Latihan</a>
                <a href="{{ url('/member/browse-schedules') }}" class="lbf-btn lbf-btn--gold">Pilih Jadwal</a>
            </div>
        </div>

        @if (! $profile)
            <div class="lbf-callout">
                <strong>Progress belum tersedia</strong>
                Fitur ini hanya untuk paket Gym Per Bulan + PT.
            </div>
        @else
            <div class="lbf-meta-grid">
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Baseline Berat</div>
                    <div class="lbf-meta__value">{{ $profile->formatted_baseline_weight }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Jumlah Catatan</div>
                    <div class="lbf-meta__value">{{ $summary['entry_count'] }}</div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Berat Terakhir</div>
                    <div class="lbf-meta__value">
                        @if ($summary['latest_weight'] !== null)
                            {{ rtrim(rtrim(number_format($summary['latest_weight'], 1, ',', '.'), '0'), ',') }} kg
                        @else
                            —
                        @endif
                    </div>
                </div>
                <div class="lbf-meta">
                    <div class="lbf-meta__label">Selisih vs Baseline</div>
                    <div class="lbf-meta__value">
                        @if ($summary['weight_delta'] !== null)
                            {{ $summary['weight_delta'] > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($summary['weight_delta'], 1, ',', '.'), '0'), ',') }} kg
                        @else
                            —
                        @endif
                    </div>
                </div>
            </div>

            <div class="lbf-panel" style="margin-top:1.25rem">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Baseline</h3>
                        <p class="lbf-panel__desc">Berat awal dari pendaftaran. PT dapat mengkoreksi jika perlu.</p>
                    </div>
                </div>
                <div class="lbf-session-card">
                    <div class="lbf-daychip">
                        <span class="lbf-daychip__day">BB</span>
                        <span class="lbf-daychip__date">{{ $profile->baseline_weight_kg !== null ? number_format($profile->baseline_weight_kg, 0) : '—' }}</span>
                    </div>
                    <div>
                        <p class="lbf-session-card__title">{{ $profile->formatted_baseline_weight }}</p>
                        <p class="lbf-session-card__meta">
                            @if ($profile->baseline_updated_at)
                                Diperbarui {{ $profile->baseline_updated_at->translatedFormat('d M Y, H:i') }}
                                @if ($profile->updatedByTrainer)
                                    · oleh {{ $profile->updatedByTrainer->name }}
                                @endif
                            @else
                                Dari data pendaftaran
                            @endif
                        </p>
                        @if ($profile->baseline_note)
                            <p class="lbf-session-card__sub">{{ $profile->baseline_note }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Riwayat Progress</h3>
                        <p class="lbf-panel__desc">Metrik dari pertemuan yang memakai jatah PT.</p>
                    </div>
                </div>

                @if ($entries->isEmpty())
                    <div class="lbf-empty">Belum ada progress dari PT. Setelah pertemuan jatah PT selesai dan PT mencatat metrik, catatan akan muncul di sini.</div>
                @else
                    <div class="lbf-session-list">
                        @foreach ($entries as $entry)
                            @php
                                $session = $entry->session;
                            @endphp
                            <div class="lbf-session-card lbf-session-card--mine">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">{{ $session?->session_date?->translatedFormat('D') ?? 'PT' }}</span>
                                    <span class="lbf-daychip__date">{{ $session?->session_date?->format('d') ?? '—' }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $session?->class_name ?? 'Latihan PT' }}</p>
                                    <p class="lbf-session-card__meta">
                                        {{ $session?->session_date?->translatedFormat('d M Y') ?? '—' }}
                                        @if ($entry->trainer)
                                            · PT: {{ $entry->trainer->name }}
                                        @endif
                                        · {{ $entry->submitted_at?->translatedFormat('d M Y, H:i') }}
                                    </p>

                                    <div class="lbf-meta-grid" style="margin-top:0.75rem">
                                        @foreach ($entry->metrics ?? [] as $metric)
                                            <div class="lbf-meta">
                                                <div class="lbf-meta__label">{{ $metric['label'] ?? '—' }}</div>
                                                <div class="lbf-meta__value" style="font-size:1rem">{{ $metric['value'] ?? '—' }}</div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($entry->note)
                                        <p class="lbf-session-card__sub" style="margin-top:0.75rem">{{ $entry->note }}</p>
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
