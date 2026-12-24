<x-filament-panels::page>
    @php
        $activities = $this->recentActivities;
        $registrations = $this->latestRegistrations;
    @endphp

    <div class="lbf-page lbf-owner-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Panel Owner</span>
            <h2>Dashboard Owner</h2>
            <p>Ringkasan operasional calon member, pembayaran, jadwal, dan aktivitas panel.</p>
        </div>

        <div class="lbf-owner-grid">
            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Calon Member Terbaru</h3>
                        <p class="lbf-panel__desc">Menunggu verifikasi pembayaran dari admin</p>
                    </div>
                    <a href="{{ url('/owner/laporan-reservasi') }}" class="lbf-btn lbf-btn--ghost">Lihat laporan</a>
                </div>

                @forelse ($registrations as $item)
                    <div class="lbf-owner-list-item">
                        <div>
                            <strong>{{ $item->name }}</strong>
                            <p>{{ $item->package_name }} · {{ $item->type_label }}</p>
                        </div>
                        <div class="lbf-owner-list-item__meta">
                            <span class="lbf-badge">{{ $item->payment_status_label }}</span>
                            <small>{{ $item->created_at?->translatedFormat('d M Y') }}</small>
                        </div>
                    </div>
                @empty
                    <div class="lbf-empty">Tidak ada calon member menunggu verifikasi.</div>
                @endforelse
            </div>

            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Aktivitas Terbaru</h3>
                        <p class="lbf-panel__desc">Admin, Owner, dan PT</p>
                    </div>
                    <a href="{{ url('/owner/history-aktivitas') }}" class="lbf-btn lbf-btn--ghost">Semua</a>
                </div>

                @forelse ($activities as $activity)
                    <div class="lbf-owner-list-item">
                        <div>
                            <strong>{{ $activity->description }}</strong>
                            <p>{{ $activity->causer?->name ?? 'Sistem' }} · {{ strtoupper($activity->log_name) }}</p>
                        </div>
                        <small>{{ $activity->created_at?->diffForHumans() }}</small>
                    </div>
                @empty
                    <div class="lbf-empty">Belum ada aktivitas tercatat.</div>
                @endforelse
            </div>
        </div>
    </div>
</x-filament-panels::page>
