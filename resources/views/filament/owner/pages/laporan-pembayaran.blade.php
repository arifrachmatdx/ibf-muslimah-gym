<x-filament-panels::page>
    @php
        $count = $this->rows->count();
        $isCustom = $this->period === 'custom';
    @endphp

    <div class="lbf-page lbf-owner-page lbf-pay-simple">
        <div class="lbf-pay-simple__intro">
            <h2>Laporan Pembayaran</h2>
            <p>Tinggal 3 langkah: pilih waktu → cek hasil → simpan file.</p>
        </div>

        {{-- STEP 1 --}}
        <section class="lbf-pay-step">
            <div class="lbf-pay-step__head">
                <span class="lbf-pay-step__num">1</span>
                <div>
                    <h3>Mau lihat pembayaran kapan?</h3>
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
                            <input type="date" wire:model.live="dateFrom" max="{{ now()->toDateString() }}">
                        </label>
                        <label>
                            Sampai tanggal
                            <input type="date" wire:model.live="dateTo" max="{{ now()->toDateString() }}">
                        </label>
                    </div>
                    <p class="lbf-pay-custom__hint">Maksimal jarak 1 tahun.</p>
                </div>
            @endif
        </section>

        {{-- STEP 2 --}}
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
                    <span>Ada berapa pembayaran?</span>
                    <strong>{{ $count }}</strong>
                </div>
                <div class="lbf-pay-summary__card">
                    <span>Total uang</span>
                    <strong>Rp {{ number_format($this->totalAmount, 0, ',', '.') }}</strong>
                </div>
            </div>

            <button type="button" class="lbf-pay-advanced-toggle" wire:click="toggleAdvanced">
                {{ $this->showAdvanced ? 'Tutup filter tambahan' : 'Filter tambahan (opsional)' }}
            </button>

            @if ($this->showAdvanced)
                <div class="lbf-pay-advanced">
                    <label>
                        Status bayar
                        <select wire:model.live="paymentStatus">
                            <option value="">Semua status</option>
                            <option value="{{ \App\Models\MembershipRegistration::PAYMENT_PENDING }}">Belum bayar</option>
                            <option value="{{ \App\Models\MembershipRegistration::PAYMENT_SUBMITTED }}">Menunggu dicek</option>
                            <option value="{{ \App\Models\MembershipRegistration::PAYMENT_VERIFIED }}">Sudah lunas</option>
                            <option value="{{ \App\Models\MembershipRegistration::PAYMENT_REJECTED }}">Ditolak</option>
                        </select>
                    </label>
                    <label>
                        Jenis pembayaran
                        <select wire:model.live="source">
                            <option value="">Semua jenis</option>
                            <option value="registration">Daftar baru</option>
                            <option value="package_change">Ganti paket</option>
                        </select>
                    </label>
                </div>
            @endif

            <div class="lbf-owner-table-wrap">
                <table class="lbf-owner-table">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Nama</th>
                            <th>Paket</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->rows as $row)
                            <tr>
                                <td><span class="lbf-badge">{{ $row['source'] }}</span></td>
                                <td>
                                    <strong>{{ $row['name'] }}</strong>
                                    <div class="lbf-owner-table__sub">{{ $row['email'] }}</div>
                                </td>
                                <td>{{ $row['package'] }}</td>
                                <td>Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                                <td>{{ $row['payment_status_label'] }}</td>
                                <td>{{ optional($row['submitted_at'])->translatedFormat('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="lbf-empty">
                                        Belum ada pembayaran di periode ini.<br>
                                        Coba pilih waktu lain di langkah 1.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- STEP 3 --}}
        <section class="lbf-pay-step lbf-pay-step--download">
            <div class="lbf-pay-step__head">
                <span class="lbf-pay-step__num">3</span>
                <div>
                    <h3>Simpan laporan</h3>
                    <p>
                        @if ($count > 0)
                            Akan menyimpan <strong>{{ $count }} pembayaran</strong>
                            ({{ $this->periodLabel }}).
                        @else
                            Belum bisa disimpan karena datanya kosong.
                        @endif
                    </p>
                </div>
            </div>

            <div class="lbf-pay-download">
                <button
                    type="button"
                    wire:click="exportExcel"
                    class="lbf-btn lbf-btn--ghost"
                    @if ($count === 0) disabled @endif
                >
                    Simpan ke Excel
                </button>
                <button
                    type="button"
                    wire:click="exportPdf"
                    class="lbf-btn lbf-btn--gold"
                    @if ($count === 0) disabled @endif
                >
                    Simpan ke PDF
                </button>
            </div>
        </section>
    </div>
</x-filament-panels::page>
