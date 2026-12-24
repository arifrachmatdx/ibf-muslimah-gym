<x-filament-panels::page>
    <div class="lbf-page lbf-owner-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Audit</span>
            <h2>History Aktivitas</h2>
            <p>Aktivitas dari panel Admin, Owner, dan PT.</p>
        </div>

        <div class="lbf-panel lbf-owner-filters">
            {{ $this->form }}
        </div>

        <div class="lbf-panel">
            <div class="lbf-panel__head">
                <div>
                    <h3 class="lbf-panel__title">Log Aktivitas</h3>
                    <p class="lbf-panel__desc">Menampilkan maksimal 200 aktivitas terakhir</p>
                </div>
            </div>

            <div class="lbf-owner-table-wrap">
                <table class="lbf-owner-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Panel</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Jenis</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->rows as $row)
                            <tr>
                                <td>{{ $row->created_at?->translatedFormat('d M Y H:i') }}</td>
                                <td><span class="lbf-badge">{{ strtoupper($row->log_name) }}</span></td>
                                <td>{{ $row->causer?->name ?? 'Sistem' }}</td>
                                <td>{{ \App\Support\PanelActivityLogger::humanDescription($row) }}</td>
                                <td>{{ \App\Support\PanelActivityLogger::humanEvent($row->event) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"><div class="lbf-empty">Belum ada aktivitas pada filter ini.</div></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
