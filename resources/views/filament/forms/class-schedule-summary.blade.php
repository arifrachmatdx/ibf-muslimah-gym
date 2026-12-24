@php
    /** @var array{
     *   type: string,
     *   type_label: string,
     *   period: string,
     *   published: bool,
     *   total_slots: int,
     *   with_pt: int,
     *   is_gym: bool,
     *   days: list<array{heading: string, date: ?string, slots: list<array{time: string, title: string, trainer: ?string, capacity: ?string}>}>
     * } $summary
     */
@endphp

<div class="lbf-sched-summary">
    <div class="lbf-sched-summary__hero">
        <div class="lbf-sched-summary__hero-main">
            <p class="lbf-sched-summary__eyebrow">Ringkasan jadwal</p>
            <h3 class="lbf-sched-summary__title">{{ $summary['type_label'] }}</h3>
            <p class="lbf-sched-summary__period">{{ $summary['period'] }}</p>
        </div>
        <span @class([
            'lbf-sched-summary__badge',
            'lbf-sched-summary__badge--ok' => $summary['published'],
            'lbf-sched-summary__badge--muted' => ! $summary['published'],
        ])>
            {{ $summary['published'] ? 'Dipublikasikan' : 'Belum dipublikasikan' }}
        </span>
    </div>

    <div class="lbf-sched-summary__stats">
        <div class="lbf-sched-summary__stat">
            <span class="lbf-sched-summary__stat-value">{{ $summary['total_slots'] }}</span>
            <span class="lbf-sched-summary__stat-label">{{ $summary['is_gym'] ? 'Jam Kelas Terjadwal' : 'Total sesi' }}</span>
        </div>
        <div class="lbf-sched-summary__stat">
            <span class="lbf-sched-summary__stat-value">{{ $summary['with_pt'] }}</span>
            <span class="lbf-sched-summary__stat-label">Dengan PT</span>
        </div>
        <div class="lbf-sched-summary__stat">
            <span class="lbf-sched-summary__stat-value">7</span>
            <span class="lbf-sched-summary__stat-label">Hari periode</span>
        </div>
        <div class="lbf-sched-summary__stat">
            <span class="lbf-sched-summary__stat-value">Semua</span>
            <span class="lbf-sched-summary__stat-label">Paket program</span>
        </div>
    </div>

    @if (count($summary['days']) === 0)
        <div class="lbf-sched-summary__empty">
            Belum ada hari aktif. Kembali ke langkah sebelumnya untuk mengatur jadwal.
        </div>
    @else
        <div class="lbf-sched-summary__days-head">
            <h4>Detail per hari</h4>
            <span>{{ count($summary['days']) }} hari aktif</span>
        </div>

        <div class="lbf-sched-summary__days">
            @foreach ($summary['days'] as $day)
                <article class="lbf-sched-summary__day">
                    <header class="lbf-sched-summary__day-head">
                        <strong>{{ $day['heading'] }}</strong>
                        @if ($day['date'])
                            <span>{{ $day['date'] }}</span>
                        @endif
                    </header>
                    <ul class="lbf-sched-summary__slots">
                        @foreach ($day['slots'] as $slot)
                            <li class="lbf-sched-summary__slot">
                                <span class="lbf-sched-summary__slot-time">{{ $slot['time'] }}</span>
                                <div class="lbf-sched-summary__slot-body">
                                    <span class="lbf-sched-summary__slot-title">{{ $slot['title'] }}</span>
                                    <span class="lbf-sched-summary__slot-meta">
                                        {{ $slot['trainer'] ?: 'Tanpa PT' }}
                                        @if (filled($slot['capacity']))
                                            · Kuota {{ $slot['capacity'] }}
                                        @endif
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    @endif
</div>
