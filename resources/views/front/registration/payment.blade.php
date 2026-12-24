@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Pembayaran',
    'subtitle' => $registration->name,
    'description' => 'Transfer sesuai nominal lalu unggah bukti pembayaran.',
    'compact' => true,
])

<section class="lbf-content-section lbf-register-flow lbf-prospect-flow pt-0">
    <div class="container container-medium">
        @include('front.partials.register-steps', ['current' => 5])

        @if (session('success'))
            <div class="lbf-alert lbf-alert--success mb-25px">{{ session('success') }}</div>
        @endif

        @if ($paymentConfirmed ?? false)
            <div class="lbf-alert lbf-alert--success mb-25px">
                Bukti transfer sudah diunggah. Anda dapat melanjutkan ke pembuatan akun atau mengganti file bukti di bawah.
            </div>

            <div class="lbf-panel mb-25px">
                <span class="lbf-step-badge">Konfirmasi</span>
                <h3 class="alt-font fw-700 text-dark-gray mb-8px">Pembayaran sudah diunggah</h3>
                <p class="text-dark-gray opacity-7 mb-20px">
                    Opsional: kirim konfirmasi ke admin via WhatsApp agar pembayaran lebih cepat dicek.
                </p>
                <a href="https://wa.me/{{ $payment['whatsapp_confirm'] }}?text={{ urlencode('Konfirmasi pembayaran membership IBF - '.$registration->name.' - '.$registration->package_name) }}"
                   target="_blank" rel="noopener"
                   class="lbf-btn-register lbf-btn-register--whatsapp w-100 mt-0 mb-0">
                    <i class="fa-brands fa-whatsapp"></i>
                    <span>Konfirmasi via WhatsApp (opsional)</span>
                </a>
            </div>
        @endif

        <div class="lbf-register-layout lbf-register-layout--payment">
            <div class="lbf-register-layout__main">
                <form method="POST"
                      action="{{ route('register.payment.confirm') }}"
                      enctype="multipart/form-data"
                      class="lbf-panel lbf-payment-form">
                    @csrf

                    <span class="lbf-step-badge">Pembayaran</span>
                    <h3 class="alt-font fw-700 text-dark-gray mb-8px">Instruksi Transfer</h3>
                    <p class="text-dark-gray opacity-7 mb-25px">Transfer sesuai nominal, lalu unggah bukti. Nominal harus sama persis.</p>

                    <div class="lbf-payment-bank mb-25px">
                        <div class="lbf-payment-bank__icon">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                        <div>
                            <p class="lbf-payment-bank__label">Transfer ke rekening</p>
                            <p class="lbf-payment-bank__name">{{ $payment['bank_name'] }}</p>
                            <p class="lbf-payment-bank__number">{{ $payment['account_number'] }}</p>
                            <p class="lbf-payment-bank__holder mb-0">a.n. {{ $payment['account_name'] }}</p>
                        </div>
                    </div>

                    <div class="lbf-payment-amount mb-25px">
                        <span class="lbf-payment-amount__label">Nominal transfer</span>
                        <strong class="lbf-payment-amount__value">{{ $registration->formatted_price }}</strong>
                        <span class="lbf-payment-amount__hint">Pastikan nominal sesuai paket yang dipilih.</span>
                    </div>

                    <p class="mb-25px text-dark-gray opacity-8">{{ $payment['instructions'] }}</p>

                    <div class="lbf-upload-field mb-25px">
                        <label class="lbf-label" for="payment_proof">Bukti Transfer @if (! ($paymentConfirmed ?? false))<span>*</span>@endif</label>
                        <div class="lbf-upload-field__box">
                            <input type="file"
                                   id="payment_proof"
                                   name="payment_proof"
                                   class="lbf-upload-field__input @error('payment_proof') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.pdf,image/*,application/pdf"
                                   @if (! ($paymentConfirmed ?? false)) required @endif>
                            <label for="payment_proof" class="lbf-upload-field__trigger" data-upload-trigger>
                                <span class="lbf-upload-field__placeholder" data-upload-placeholder>
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <span class="lbf-upload-field__title">Klik untuk unggah bukti transfer</span>
                                    <span class="lbf-upload-field__hint">JPG, PNG, atau PDF · maks. {{ $uploadMaxMb }} MB</span>
                                </span>
                                <span class="lbf-upload-field__preview" data-upload-preview hidden>
                                    <button type="button"
                                            class="lbf-upload-field__preview-zoom"
                                            data-upload-zoom
                                            aria-label="Perbesar preview bukti transfer"
                                            hidden>
                                        <img src="" alt="Preview bukti transfer" data-upload-preview-img>
                                        <span class="lbf-upload-field__preview-zoom-hint">
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                            Klik untuk perbesar
                                        </span>
                                    </button>
                                    <span class="lbf-upload-field__preview-pdf" data-upload-preview-pdf hidden>
                                        <i class="fa-solid fa-file-pdf"></i>
                                        <span>File PDF dipilih</span>
                                    </span>
                                </span>
                                <span class="lbf-upload-field__filename" data-upload-filename>Belum ada file dipilih</span>
                            </label>
                        </div>
                        @error('payment_proof')
                            <p class="lbf-upload-field__error">{{ $message }}</p>
                        @enderror
                        <p class="lbf-upload-field__error" data-upload-error hidden></p>
                    </div>

                    <div id="lbf-proof-lightbox"
                         class="lbf-proof-lightbox"
                         aria-hidden="true"
                         role="dialog"
                         aria-modal="true"
                         aria-label="Preview bukti transfer">
                        <button type="button" class="lbf-proof-lightbox__close" data-lightbox-close aria-label="Tutup preview">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                        <div class="lbf-proof-lightbox__dialog" data-lightbox-dialog>
                            <img src="" alt="Bukti transfer" data-lightbox-img>
                        </div>
                    </div>

                    <div id="lbf-payment-confirm-modal"
                         class="lbf-confirm-modal lbf-payment-confirm-modal"
                         aria-hidden="true"
                         role="dialog"
                         aria-modal="true"
                         aria-labelledby="lbf-payment-confirm-title">
                        <div class="lbf-confirm-modal__dialog lbf-payment-confirm-modal__dialog">
                            <h3 id="lbf-payment-confirm-title" class="lbf-confirm-modal__title">Pastikan bukti transfer benar</h3>
                            <p class="lbf-confirm-modal__text mb-15px">
                                Periksa kembali bukti sebelum konfirmasi. Nominal harus
                                <strong>{{ $registration->formatted_price }}</strong>.
                            </p>

                            <div class="lbf-payment-confirm-modal__preview" data-confirm-preview>
                                <img src="" alt="Preview bukti transfer" data-confirm-preview-img hidden>
                                <div class="lbf-payment-confirm-modal__pdf" data-confirm-preview-pdf hidden>
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span data-confirm-preview-name>File PDF</span>
                                </div>
                                <div class="lbf-payment-confirm-modal__existing" data-confirm-preview-existing hidden>
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Menggunakan bukti transfer yang sudah diunggah sebelumnya.</span>
                                </div>
                            </div>

                            <ul class="lbf-payment-confirm-modal__checklist">
                                <li><i class="bi bi-check-lg"></i>Nominal transfer sesuai paket</li>
                                <li><i class="bi bi-check-lg"></i>Rekening tujuan benar</li>
                                <li><i class="bi bi-check-lg"></i>Bukti jelas dan terbaca</li>
                            </ul>

                            <div class="lbf-confirm-modal__actions">
                                <button type="button"
                                        class="btn btn-medium btn-round-edge btn-transparent-dark-gray"
                                        data-payment-confirm-cancel>
                                    Periksa lagi
                                </button>
                                <button type="button"
                                        class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow"
                                        data-payment-confirm-submit>
                                    Ya, bukti sudah benar
                                </button>
                            </div>
                        </div>
                    </div>

                    @include('front.partials.register-action-bar', [
                        'previousUrl' => route('register.edit', ['form_step' => 2]),
                        'previousLabel' => 'Kembali ke Riwayat Kesehatan',
                        'nextLabel' => ($paymentConfirmed ?? false) ? 'Lanjut ke Buat Akun' : 'Konfirmasi Pembayaran',
                        'nextSubmit' => true,
                        'note' => 'Data pendaftaran akan disimpan ke database setelah Anda membuat akun member.',
                    ])
                </form>
            </div>

            <aside class="lbf-register-layout__summary">
                <div class="lbf-summary-card">
                    <span class="lbf-step-badge">Ringkasan</span>
                    <h4 class="lbf-summary-card__title alt-font fw-700 mb-5px">{{ $registration->package_name }}</h4>
                    <p class="lbf-summary-card__price mb-5px">{{ $registration->formatted_price }}</p>
                    <span class="lbf-summary-card__period mb-20px d-block">{{ $registration->type_label }}</span>
                    <ul class="lbf-summary-card__features mb-0">
                        <li><i class="bi bi-check-lg"></i>{{ $registration->name }}</li>
                        <li><i class="bi bi-check-lg"></i>{{ $registration->email }}</li>
                        <li><i class="bi bi-check-lg"></i>{{ $registration->phone }}</li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.querySelector('.lbf-payment-form');
    const field = document.querySelector('.lbf-upload-field');
    const input = document.getElementById('payment_proof');
    if (!form || !field || !input) return;

    const paymentConfirmed = @json((bool) ($paymentConfirmed ?? false));
    const filenameEl = field.querySelector('[data-upload-filename]');
    const placeholderEl = field.querySelector('[data-upload-placeholder]');
    const previewEl = field.querySelector('[data-upload-preview]');
    const previewImg = field.querySelector('[data-upload-preview-img]');
    const previewPdf = field.querySelector('[data-upload-preview-pdf]');
    const zoomBtn = field.querySelector('[data-upload-zoom]');
    const errorEl = field.querySelector('[data-upload-error]');
    const trigger = field.querySelector('[data-upload-trigger]');
    const lightbox = document.getElementById('lbf-proof-lightbox');
    const lightboxImg = lightbox?.querySelector('[data-lightbox-img]');
    const confirmModal = document.getElementById('lbf-payment-confirm-modal');
    const confirmImg = confirmModal?.querySelector('[data-confirm-preview-img]');
    const confirmPdf = confirmModal?.querySelector('[data-confirm-preview-pdf]');
    const confirmPdfName = confirmModal?.querySelector('[data-confirm-preview-name]');
    const confirmExisting = confirmModal?.querySelector('[data-confirm-preview-existing]');
    const confirmCancel = confirmModal?.querySelector('[data-payment-confirm-cancel]');
    const confirmSubmit = confirmModal?.querySelector('[data-payment-confirm-submit]');
    let objectUrl = null;
    let allowSubmit = false;

    function showUploadError(message) {
        if (!errorEl) return;
        errorEl.textContent = message;
        errorEl.hidden = false;
        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        if (!confirmModal?.classList.contains('is-open')) {
            document.body.classList.remove('lbf-modal-open');
        }
        if (lightboxImg) lightboxImg.removeAttribute('src');
    }

    function openLightbox() {
        if (!lightbox || !lightboxImg || !objectUrl) return;
        lightboxImg.src = objectUrl;
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lbf-modal-open');
    }

    function closeConfirmModal() {
        if (!confirmModal) return;
        confirmModal.classList.remove('is-open');
        confirmModal.setAttribute('aria-hidden', 'true');
        if (!lightbox?.classList.contains('is-open')) {
            document.body.classList.remove('lbf-modal-open');
        }
        if (confirmImg) {
            confirmImg.hidden = true;
            confirmImg.removeAttribute('src');
        }
        if (confirmPdf) confirmPdf.hidden = true;
        if (confirmExisting) confirmExisting.hidden = true;
    }

    function openConfirmModal() {
        if (!confirmModal) return;

        const file = input.files?.[0];

        if (confirmImg) {
            confirmImg.hidden = true;
            confirmImg.removeAttribute('src');
        }
        if (confirmPdf) confirmPdf.hidden = true;
        if (confirmExisting) confirmExisting.hidden = true;

        if (file) {
            const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
            if (isPdf) {
                if (confirmPdf) confirmPdf.hidden = false;
                if (confirmPdfName) confirmPdfName.textContent = file.name;
            } else if (objectUrl && confirmImg) {
                confirmImg.src = objectUrl;
                confirmImg.hidden = false;
            }
        } else if (paymentConfirmed && confirmExisting) {
            confirmExisting.hidden = false;
        }

        confirmModal.classList.add('is-open');
        confirmModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lbf-modal-open');
    }

    function clearPreview() {
        closeLightbox();
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        if (previewImg) previewImg.removeAttribute('src');
        if (zoomBtn) zoomBtn.hidden = true;
        if (previewPdf) previewPdf.hidden = true;
        if (previewEl) previewEl.hidden = true;
        if (placeholderEl) placeholderEl.hidden = false;
        if (trigger) trigger.classList.remove('has-preview');
        if (filenameEl) filenameEl.textContent = 'Belum ada file dipilih';
    }

    function showPreview(file) {
        if (placeholderEl) placeholderEl.hidden = true;
        if (previewEl) previewEl.hidden = false;
        if (trigger) trigger.classList.add('has-preview');

        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

        if (isPdf) {
            if (zoomBtn) zoomBtn.hidden = true;
            if (previewImg) previewImg.removeAttribute('src');
            if (previewPdf) previewPdf.hidden = false;
            return;
        }

        if (previewPdf) previewPdf.hidden = true;
        objectUrl = URL.createObjectURL(file);
        if (previewImg) previewImg.src = objectUrl;
        if (zoomBtn) zoomBtn.hidden = false;
    }

    input.addEventListener('change', function () {
        const file = input.files?.[0];
        const maxBytes = {{ $uploadMaxBytes }};

        if (errorEl) {
            errorEl.textContent = '';
            errorEl.hidden = true;
        }

        clearPreview();

        if (!file) return;

        if (file.size > maxBytes) {
            input.value = '';
            showUploadError('Ukuran file melebihi {{ $uploadMaxMb }} MB. Silakan kompres gambar terlebih dahulu.');
            return;
        }

        if (filenameEl) {
            filenameEl.textContent = file.name + ' (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB)';
        }
        showPreview(file);
    });

    form.addEventListener('submit', function (event) {
        if (allowSubmit) return;

        event.preventDefault();

        const file = input.files?.[0];
        if (!file && !paymentConfirmed) {
            showUploadError('Unggah bukti transfer terlebih dahulu sebelum konfirmasi.');
            return;
        }

        openConfirmModal();
    });

    if (zoomBtn) {
        zoomBtn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            openLightbox();
        });
    }

    if (lightbox) {
        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox || event.target.closest('[data-lightbox-close]')) {
                closeLightbox();
            }
        });
    }

    if (confirmCancel) {
        confirmCancel.addEventListener('click', closeConfirmModal);
    }

    if (confirmSubmit) {
        confirmSubmit.addEventListener('click', function () {
            allowSubmit = true;
            closeConfirmModal();
            form.submit();
        });
    }

    if (confirmModal) {
        confirmModal.addEventListener('click', function (event) {
            if (event.target === confirmModal) {
                closeConfirmModal();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        if (lightbox?.classList.contains('is-open')) {
            closeLightbox();
            return;
        }
        if (confirmModal?.classList.contains('is-open')) {
            closeConfirmModal();
        }
    });
})();
</script>
@endpush
