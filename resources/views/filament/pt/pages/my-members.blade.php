<x-filament-panels::page>
    @php
        $trainer = $this->getTrainer();
        $members = $this->members;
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
                <span class="lbf-member-hero__eyebrow">Member</span>
                <h2>Member Aktif</h2>
                <p>Daftar member aktif yang masih terkait sesi Anda. Setelah ganti paket / sesi selesai, member hilang dari daftar ini, tetapi riwayat tetap ada di Jadwal Saya &amp; Feedback. Untuk paket Per Bulan + PT, Anda bisa mengkoreksi baseline berat badan.</p>
            </div>

            <div class="lbf-panel">
                @if ($members->isEmpty())
                    <div class="lbf-empty">Belum ada member yang terhubung ke sesi Anda.</div>
                @else
                    <div class="lbf-session-list">
                        @foreach ($members as $member)
                            @php
                                $eligible = $progressService->isEligibleMember($member);
                                $profile = $eligible ? $progressService->profileForMember($member) : null;
                            @endphp
                            <div class="lbf-session-card">
                                <div class="lbf-daychip">
                                    <span class="lbf-daychip__day">MB</span>
                                    <span class="lbf-daychip__date">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                                </div>
                                <div>
                                    <p class="lbf-session-card__title">{{ $member->name }}</p>
                                    <p class="lbf-session-card__meta">{{ $member->email }}</p>
                                    <p class="lbf-session-card__sub">
                                        {{ $member->membershipRegistration?->type_label ?? '—' }}
                                        · {{ $member->membershipRegistration?->package_name ?? 'Paket —' }}
                                        @if ($profile)
                                            · Baseline {{ $profile->formatted_baseline_weight }}
                                        @endif
                                    </p>
                                </div>
                                <div class="lbf-session-card__actions">
                                    @if ($eligible)
                                        {{ ($this->editBaselineAction)(['memberId' => $member->id]) }}
                                    @else
                                        <span class="lbf-pill lbf-pill--muted">Tanpa progress PT</span>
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
