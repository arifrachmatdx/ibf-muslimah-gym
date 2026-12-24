<x-filament-panels::page>
    <div wire:poll.5s class="hidden" aria-hidden="true"></div>
    @php
        $registration = $this->getRegistration();
        $activePackages = $this->activePackages;
        $expiredPackages = $this->expiredPackages;
        $renewableTypes = $this->renewableTypes;
        $pending = $this->pendingChange;
        $payment = config('payment');
    @endphp

    <div class="lbf-page">
        <div class="lbf-member-hero">
            <span class="lbf-member-hero__eyebrow">Keanggotaan</span>
            <h2>Kelola Paket</h2>
            <p>
                Perpanjang paket yang masa aktifnya sudah habis tanpa daftar ulang.
                Tambah program lain kapan saja. Ganti paket hanya di bulan yang sama dengan aktivasi.
            </p>
        </div>

        @if (! $registration)
            <div class="lbf-callout">
                <strong>Data keanggotaan belum tersedia</strong>
                Hubungi admin IBF Muslimah.
            </div>
        @else
            <div class="lbf-panel">
                <div class="lbf-panel__head">
                    <div>
                        <h3 class="lbf-panel__title">Paket Aktif</h3>
                        <p class="lbf-panel__desc">Paket yang sedang digunakan untuk booking jadwal. Maksimal satu paket aktif per program.</p>
                    </div>
                </div>

                @forelse ($activePackages as $package)
                    <div class="lbf-meta-grid lbf-meta-grid--four" @if (! $loop->first) style="margin-top:1rem;padding-top:1rem;border-top:1px solid rgba(0,0,0,.06)" @endif>
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Program</div>
                            <div class="lbf-meta__value">{{ $package->type_label }}</div>
                        </div>
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Paket</div>
                            <div class="lbf-meta__value">{{ $package->package_name }}</div>
                        </div>
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Aktif sejak</div>
                            <div class="lbf-meta__value">{{ $package->starts_at?->translatedFormat('d M Y') ?? '—' }}</div>
                        </div>
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Berlaku sampai</div>
                            <div class="lbf-meta__value">
                                @if ($package->ends_at)
                                    {{ $package->ends_at->translatedFormat('d M Y, H:i') }}
                                @elseif (\App\Support\MembershipPackage::isVisitPackage($package->package_slug))
                                    1× kunjungan
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </div>
                    <p class="lbf-panel__desc" style="margin-top:.5rem;margin-bottom:0">{{ $package->validity_label }} · {{ $package->formatted_price }}</p>
                @empty
                    <p class="lbf-panel__desc mb-0">
                        @if ($expiredPackages->isNotEmpty())
                            Tidak ada paket aktif. Perpanjang paket yang sudah habis di bawah.
                        @else
                            Belum ada paket aktif. Ajukan penambahan paket di bawah.
                        @endif
                    </p>
                @endforelse
            </div>

            @if ($expiredPackages->isNotEmpty())
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">Paket Habis Masa Aktif</h3>
                            <p class="lbf-panel__desc">Login tetap bisa. Ajukan perpanjang tanpa membuat akun baru.</p>
                        </div>
                        <span class="lbf-pill lbf-pill--warning">Perlu diperpanjang</span>
                    </div>

                    @foreach ($expiredPackages->unique('type') as $package)
                        <div class="lbf-meta-grid lbf-meta-grid--four" @if (! $loop->first) style="margin-top:1rem;padding-top:1rem;border-top:1px solid rgba(0,0,0,.06)" @endif>
                            <div class="lbf-meta">
                                <div class="lbf-meta__label">Program</div>
                                <div class="lbf-meta__value">{{ $package->type_label }}</div>
                            </div>
                            <div class="lbf-meta">
                                <div class="lbf-meta__label">Paket terakhir</div>
                                <div class="lbf-meta__value">{{ $package->package_name }}</div>
                            </div>
                            <div class="lbf-meta">
                                <div class="lbf-meta__label">Berakhir</div>
                                <div class="lbf-meta__value">{{ $package->ends_at?->translatedFormat('d M Y, H:i') ?? '—' }}</div>
                            </div>
                            <div class="lbf-meta">
                                <div class="lbf-meta__label">Status</div>
                                <div class="lbf-meta__value">{{ $package->status_label }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($pending)
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">Pengajuan Menunggu Verifikasi</h3>
                            <p class="lbf-panel__desc">Anda belum bisa mengajukan lagi sampai admin memproses pengajuan ini.</p>
                        </div>
                        <span class="lbf-pill lbf-pill--warning">{{ $pending->request_type_label }}</span>
                    </div>
                    <div class="lbf-meta-grid">
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Jenis</div>
                            <div class="lbf-meta__value">
                                {{ array_key_exists($pending->to_type, $renewableTypes) && $pending->isAddRequest()
                                    ? 'Perpanjang Paket'
                                    : $pending->request_type_label }}
                            </div>
                        </div>
                        @if ($pending->isChangeRequest())
                            <div class="lbf-meta">
                                <div class="lbf-meta__label">Dari</div>
                                <div class="lbf-meta__value">{{ $pending->from_package_name ?? '—' }}</div>
                            </div>
                        @endif
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">{{ $pending->isAddRequest() ? 'Paket' : 'Ke' }}</div>
                            <div class="lbf-meta__value">{{ $pending->to_package_name }}</div>
                        </div>
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Total</div>
                            <div class="lbf-meta__value">{{ $pending->formatted_to_price }}</div>
                        </div>
                        <div class="lbf-meta">
                            <div class="lbf-meta__label">Diajukan</div>
                            <div class="lbf-meta__value">{{ $pending->payment_submitted_at?->translatedFormat('d M Y, H:i') }}</div>
                        </div>
                    </div>
                    @if ($pending->payment_status !== \App\Models\MembershipPackageChange::PAYMENT_VERIFIED)
                        <a href="https://wa.me/{{ config('payment.whatsapp_confirm') }}?text={{ urlencode('Konfirmasi '.$pending->request_type_label.' IBF - '.$registration->name.' - '.$pending->to_package_name) }}"
                           target="_blank"
                           rel="noopener"
                           class="lbf-btn lbf-btn--whatsapp"
                           style="margin-top:1rem">
                            Konfirmasi via WhatsApp
                        </a>
                    @endif
                </div>
            @else
                <div class="lbf-panel">
                    <div class="lbf-panel__head">
                        <div>
                            <h3 class="lbf-panel__title">
                                {{ count($renewableTypes) > 0 ? 'Perpanjang / Tambah / Ganti Paket' : 'Ajukan Tambah / Ganti Paket' }}
                            </h3>
                            <p class="lbf-panel__desc">
                                Transfer ke {{ $payment['bank_name'] }} {{ $payment['account_number'] }}
                                a.n. {{ $payment['account_name'] }}.
                            </p>
                        </div>
                    </div>

                    <div>
                        {{ $this->form }}

                        <div style="margin-top:1.25rem">
                            {{ $this->submitAction }}
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
