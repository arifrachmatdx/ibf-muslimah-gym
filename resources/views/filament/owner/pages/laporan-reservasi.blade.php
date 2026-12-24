<x-filament-panels::page>
    @php
        $count = $this->rows->count();
        $isCustom = $this->period === 'custom';
    @endphp

    <div class="lbf-page lbf-owner-page lbf-pay-simple">
        <div class="lbf-pay-simple__intro">
            <h2>Laporan Reservasi</h2>
            <p>Tinggal 3 langkah: pilih waktu → cek hasil → simpan file.</p>
        </div>

        <section class="lbf-pay-step">
            <div class="lbf-pay-step__head">
                <span class="lbf-pay-step__num">1</span>
                <div>
                    <h3>Mau lihat pendaftaran kapan?</h3>
                    <p>Klik salah satu kotak di bawah.</p>
                </div>
            </div>

            <div class="lbf-pay-choices">
                @foreach ($this->quickPeriods as $key => $item)
                    <button
                        type="button"
                        wire:click="setPeriod('{{ $key }}')"
                        class="lbf-pay-choice {{ $this->period === $key ? 'is-active' : '' }}"
                    >
                        <strong>{{ $item['label'] }}</strong>
                        <span>{{ $item['hint'] }}</span>
                    </button>
                @endforeach
            </div>

            @if ($isCustom)
                <div class="lbf-pay-custom">
                    <p class="lbf-pay-custom__title">Isi tanggal sendiri</p>
                    <div class="lbf-pay-custom__row">
                        <label>
                            Dari tanggal
                            <input type="date" wire:model.live="dateFrom">
                        </label>
                        <label>
                            Sampai tanggal
                            <input type="date" wire:model.live="dateTo">
                        </label>
                    </div>
                </div>
            @endif
        </section>

        <section class="lbf-pay-step">
            <div class="lbf-pay-step__head">
                <span class="lbf-pay-step__num">2</span>
                <div>
                    <h3>Hasil: {{ $this->periodLabel }}</h3>
                    <p>{{ $this->periodRangeLabel }}</p>
                </div>
            </div>

            <div class="lbf-pay-summary">
                <div class="lbf-pay-summary__card">
                    <span>Jumlah member</span>
                    <strong>{{ $count }}</strong>
                </div>
                <div class="lbf-pay-summary__card">
                    <span>Filter bayar</span>
                    <strong style="font-size:1.05rem;line-height:1.35">
                        {{ $this->paymentStatus
                            ? (\App\Models\MembershipRegistration::paymentStatusOptions()[$this->paymentStatus] ?? $this->paymentStatus)
                            : 'Semua status' }}
                    </strong>
                </div>
            </div>

            <button type="button" class="lbf-pay-advanced-toggle" wire:click="toggleAdvanced">
                {{ $this->showAdvanced ? 'Tutup filter tambahan' : 'Filter tambahan (opsional)' }}
            </button>

            @if ($this->showAdvanced)
                <div class="lbf-pay-advanced" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                    <label>
                        Status daftar
                        <select wire:model.live="status">
                            <option value="">Semua</option>
                            @foreach (\App\Models\MembershipRegistration::statusOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Status bayar
                        <select wire:model.live="paymentStatus">
                            <option value="">Semua</option>
                            @foreach (\App\Models\MembershipRegistration::paymentStatusOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Program
                        <select wire:model.live="type">
                            <option value="">Semua</option>
                            <option value="gym">Gym</option>
                            <option value="workout">Workout</option>
                        </select>
                    </label>
                </div>
            @endif

            <div class="lbf-owner-table-wrap">
                <table class="lbf-owner-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kontak</th>
                            <th>Paket</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->rows as $row)
                            <tr>
                                <td>
                                    <strong>{{ $row->name }}</strong>
                                    <div class="lbf-owner-table__sub">{{ $row->type_label }}</div>
                                </td>
                                <td>
                                    {{ $row->email }}
                                    <div class="lbf-owner-table__sub">{{ $row->phone }}</div>
                                </td>
                                <td>
                                    {{ $row->package_name }}
                                    <div class="lbf-owner-table__sub">{{ $row->formatted_price }}</div>
                                </td>
                                <td><span class="lbf-badge">{{ $row->status_label }}</span></td>
                                <td><span class="lbf-badge">{{ $row->payment_status_label }}</span></td>
                                <td>{{ $row->created_at?->translatedFormat('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="lbf-empty">
                                        Belum ada pendaftaran di periode ini.<br>
                                        Coba pilih waktu lain di langkah 1.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="lbf-pay-step lbf-pay-step--download">
            <div class="lbf-pay-step__head">
                <span class="lbf-pay-step__num">3</span>
                <div>
                    <h3>Simpan laporan</h3>
                    <p>
                        @if ($count > 0)
                            Akan menyimpan <strong>{{ $count }} data</strong> ({{ $this->periodLabel }}).
                        @else
                            Belum bisa disimpan karena datanya kosong.
                        @endif
                    </p>
                </div>
            </div>

            <div class="lbf-pay-download">
                <button type="button" wire:click="exportExcel" class="lbf-btn lbf-btn--ghost" @if ($count === 0) disabled @endif>
                    Simpan ke Excel
                </button>
                <button type="button" wire:click="exportPdf" class="lbf-btn lbf-btn--gold" @if ($count === 0) disabled @endif>
                    Simpan ke PDF
                </button>
            </div>
        </section>
    </div>
</x-filament-panels::page>
