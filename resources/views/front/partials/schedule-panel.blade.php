@props([
    'program',
    'programLabel',
    'days',
    'schedule',
    'hasSessions' => false,
    'weekLabel' => null,
    'isFirst' => false,
    'gymHours' => null,
])

<div class="tab-pane fade {{ $isFirst ? 'show active' : '' }}" id="schedule_{{ $program }}">
    @if ($program === 'gym' && $gymHours)
        <div class="lbf-callout mb-25px">
            <strong>Jam operasional Gym: {{ $gymHours['open'] }}–{{ $gymHours['close'] }}</strong>
            <p class="mb-0 mt-5px">{{ $gymHours['note'] ?? '' }}</p>
        </div>
    @endif

    @if (! $hasSessions)
        <div class="lbf-empty-card lbf-empty-card--soft">
            <div class="lbf-empty-card__icon" aria-hidden="true">
                <i class="bi bi-calendar2-week"></i>
            </div>
            @if ($program === 'gym')
                <p class="lbf-empty-card__title">Kunjungan Gym fleksibel</p>
                <p class="lbf-empty-card__text">
                    Member dapat memilih jam kunjungan sendiri dalam jam operasional.
                    Sesi PT terjadwal akan muncul di sini setelah admin mempublikasikannya.
                </p>
            @else
                <p class="lbf-empty-card__title">Belum ada jadwal {{ $programLabel }}</p>
                <p class="lbf-empty-card__text">
                    Jadwal program {{ $programLabel }} belum dipublikasikan untuk minggu ini.
                    Coba program lain, atau lanjut pilih paket membership.
                </p>
            @endif
            <div class="lbf-empty-card__actions">
                <a href="{{ route('register.index', ['program' => $program]) }}" class="lbf-btn-register lbf-btn-register--next">
                    <span>Lihat Paket {{ $programLabel }}</span>
                </a>
            </div>
        </div>
    @else
        @include('front.partials.day-switcher', ['program' => $program, 'days' => $days])

        <div class="tab-content mt-25px">
            @foreach ($days as $dayKey => $dayLabel)
                @php $sessions = $schedule[$dayKey] ?? []; @endphp
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="schedule_{{ $program }}_{{ $dayKey }}">
                    @if (count($sessions) === 0)
                        <div class="lbf-empty-card lbf-empty-card--soft">
                            <div class="lbf-empty-card__icon lbf-empty-card__icon--sm" aria-hidden="true">
                                <i class="bi bi-moon-stars"></i>
                            </div>
                            <p class="lbf-empty-card__title">Libur / tidak ada kelas</p>
                            <p class="lbf-empty-card__text mb-0">
                                Tidak ada jadwal {{ $programLabel }} pada hari {{ $dayLabel }}.
                            </p>
                        </div>
                    @else
                        <div class="lbf-schedule-list">
                            @foreach ($sessions as $session)
                                <article class="lbf-schedule-item">
                                    <div class="lbf-schedule-item__time">
                                        <span class="lbf-schedule-item__clock">
                                            <i class="bi bi-clock"></i>
                                            {{ $session['time'] }}
                                        </span>
                                        @if (! empty($session['date']))
                                            <span class="lbf-schedule-item__date">{{ $session['date'] }}</span>
                                        @endif
                                    </div>
                                    <div class="lbf-schedule-item__body">
                                        <h4 class="lbf-schedule-item__title">{{ $session['class'] }}</h4>
                                        @if (! empty($session['trainer']) || ! empty($session['mode']))
                                            <p class="lbf-schedule-item__meta mb-0">
                                                @if (! empty($session['trainer']))
                                                    <span><i class="bi bi-person me-5px"></i>{{ $session['trainer'] }}</span>
                                                @endif
                                                @if (! empty($session['mode']))
                                                    <span class="lbf-badge">{{ $session['mode'] }}</span>
                                                @endif
                                            </p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
