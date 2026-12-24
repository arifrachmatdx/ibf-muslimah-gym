@extends('front.layouts.app')

@php
    $isEditing = $isEditing ?? false;
    $registration = $registration ?? null;
    $historyErrorFields = [
        'has_illness', 'illness_description', 'under_doctor_supervision',
        'has_injury', 'injury_description', 'injury_recurrence', 'previous_sports',
    ];
    $initialFormStep = 1;

    if ($isEditing && ! $errors->any()) {
        $initialFormStep = max(1, min(2, (int) ($formStep ?? 2)));
    }

    if ($errors->any()) {
        $hasHistoryError = false;
        foreach ($historyErrorFields as $field) {
            if ($errors->has($field)) {
                $hasHistoryError = true;
                break;
            }
        }
        $initialFormStep = $hasHistoryError ? 2 : 1;
    }

    $regVal = function (string $field, mixed $default = '') use ($registration) {
        return old($field, optional($registration)->{$field} ?? $default);
    };
@endphp

@section('content')
@include('front.partials.page-header', [
    'title' => 'Formulir Pendaftaran',
    'subtitle' => $typeConfig['label'].' — Paket '.\App\Support\MembershipPackage::displayName($selectedPackage),
    'compact' => true,
])

<section class="lbf-content-section lbf-register-flow lbf-prospect-flow pt-0">
    <div class="container container-medium">
        @include('front.partials.register-steps', ['current' => $initialFormStep === 2 ? 4 : 3])

        <div class="lbf-register-layout">
            <aside class="lbf-register-layout__summary">
                <div class="lbf-summary-card" id="lbf-package-summary"
                     data-base-price="{{ $selectedPackage['price'] }}"
                     data-pt-price="{{ $ptAddon['price'] ?? 0 }}">
                    <span class="lbf-step-badge">Paket Dipilih</span>
                    <span class="lbf-summary-card__type">{{ $typeConfig['short_label'] }}</span>
                    <h4 class="lbf-summary-card__title alt-font fw-700 mb-5px" id="lbf-summary-name">{{ \App\Support\MembershipPackage::displayName($selectedPackage) }}</h4>
                    <p class="lbf-summary-card__price mb-5px" id="lbf-summary-price">{{ \App\Support\MembershipPackage::formatPrice($selectedPackage['price']) }}</p>
                    <span class="lbf-summary-card__period">{{ $selectedPackage['period'] }}</span>

                    @if ($allowsPtAddon)
                        <div class="lbf-pt-addon lbf-pt-addon--summary">
                            <p class="lbf-pt-addon__label">Personal Trainer (PT)</p>
                            <p class="lbf-pt-addon__desc">{{ $ptAddon['description'] }} Tambahan <strong>{{ \App\Support\MembershipPackage::formatPrice($ptAddon['price']) }}</strong>.</p>
                            <div class="lbf-radio-row">
                                <label class="lbf-radio-pill">
                                    <input type="radio" name="with_pt" value="0" form="lbf-registration-form" {{ old('with_pt', optional($registration)->with_pt ? '1' : '0') === '0' ? 'checked' : '' }} data-pt-toggle>
                                    <span>Tanpa PT</span>
                                </label>
                                <label class="lbf-radio-pill">
                                    <input type="radio" name="with_pt" value="1" form="lbf-registration-form" {{ old('with_pt', optional($registration)->with_pt ? '1' : '0') === '1' ? 'checked' : '' }} data-pt-toggle>
                                    <span>Dengan PT (+{{ \App\Support\MembershipPackage::formatPrice($ptAddon['price']) }})</span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <ul class="lbf-summary-card__features" id="lbf-summary-features">
                        @foreach ($selectedPackage['features'] as $feature)
                            @if ($feature['included'])
                                <li><i class="bi bi-check-lg"></i>{{ $feature['text'] }}</li>
                            @endif
                        @endforeach
                    </ul>
                    @if (! $isEditing)
                        <a href="{{ route('register.index', ['program' => $type]) }}" class="lbf-summary-card__back">
                            <i class="feather icon-feather-arrow-left"></i> Ganti paket
                        </a>
                    @endif
                </div>
            </aside>

            <div class="lbf-register-layout__main">
                <div class="lbf-panel lbf-register-form">
                    @if ($errors->any())
                        <div class="lbf-alert lbf-alert--error mb-30px">
                            <strong>Periksa kembali:</strong>
                            <ul class="mb-0 mt-10px">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="lbf-registration-form"
                          action="{{ $isEditing ? route('register.update') : route('register.store') }}"
                          method="POST"
                          novalidate>
                        @csrf
                        @if ($isEditing)
                            @method('PUT')
                        @else
                            <input type="hidden" name="type" value="{{ $type }}">
                            <input type="hidden" name="package_slug" value="{{ $selectedPackage['slug'] }}">
                        @endif

                        {{-- Tahap 1: Informasi Member --}}
                        <div class="lbf-form-step {{ $initialFormStep === 1 ? 'is-active' : '' }}" data-step="1">
                            <span class="lbf-step-badge">Tahap 1 dari 2</span>
                            <h3 class="alt-font fw-700 text-dark-gray mb-8px">Informasi Member</h3>
                            <p class="text-dark-gray opacity-7 mb-30px">Lengkapi data diri Anda terlebih dahulu.</p>

                            <div class="row lbf-form-row g-3">
                                <div class="col-md-6">
                                    <label class="lbf-label" for="first_name">Nama Depan <span>*</span></label>
                                    <input class="form-control lbf-input" type="text" id="first_name" name="first_name" value="{{ $regVal('first_name') }}" placeholder="Masukkan nama depan Anda" required maxlength="60" autocomplete="given-name" data-filter="letters" title="Hanya huruf dan spasi" oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s'\-.]/g,'')">
                                    @error('first_name')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Hanya huruf, tanpa angka atau simbol.</p>
                                </div>
                                <div class="col-md-6">
                                    <label class="lbf-label" for="last_name">Nama Belakang <span>*</span></label>
                                    <input class="form-control lbf-input" type="text" id="last_name" name="last_name" value="{{ $regVal('last_name') }}" placeholder="Masukkan nama belakang Anda" required maxlength="60" autocomplete="family-name" data-filter="letters" title="Hanya huruf dan spasi" oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s'\-.]/g,'')">
                                    @error('last_name')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Hanya huruf, tanpa angka atau simbol.</p>
                                </div>
                                <div class="col-md-6">
                                    <label class="lbf-label" for="birth_date">Tanggal Lahir <span>*</span></label>
                                    <input class="form-control lbf-input @error('birth_date') is-invalid @enderror" type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', optional(optional($registration)->birth_date)->format('Y-m-d')) }}" max="{{ date('Y-m-d', strtotime('-1 day')) }}" min="{{ date('Y-m-d', strtotime('-100 years')) }}" required>
                                    <p class="lbf-field-error" id="birth_date-feedback" @error('birth_date')@else hidden @enderror>@error('birth_date'){{ $message }}@enderror</p>
                                </div>
                                <div class="col-md-6">
                                    <label class="lbf-label" for="gender">Jenis Kelamin <span>*</span></label>
                                    <select class="form-control lbf-input" id="gender" name="gender" required>
                                        <option value="" disabled {{ old('gender') ? '' : 'selected' }}>Pilih jenis kelamin</option>
                                        <option value="perempuan" {{ $regVal('gender') === 'perempuan' ? 'selected' : '' }}>Perempuan</option>
                                        <option value="laki_laki" {{ $regVal('gender') === 'laki_laki' ? 'selected' : '' }}>Laki-laki</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="lbf-label" for="age">Usia <span>*</span></label>
                                    <input class="form-control lbf-input @error('age') is-invalid @enderror" type="number" id="age" name="age" value="{{ $regVal('age') }}" min="10" max="100" placeholder="Terisi otomatis dari tanggal lahir" readonly required>
                                    <p class="lbf-field-error" id="age-feedback" @error('age')@else hidden @enderror>@error('age'){{ $message }}@enderror</p>
                                    <p class="lbf-form-hint mt-2 mb-0">Terisi otomatis dari tanggal lahir (10–100 tahun).</p>
                                </div>
                                <div class="col-md-4">
                                    <label class="lbf-label" for="height_cm">Tinggi Badan <span>*</span></label>
                                    <div class="lbf-input-group">
                                        <input class="form-control lbf-input" type="text" id="height_cm" name="height_cm" value="{{ $regVal('height_cm') }}" inputmode="numeric" pattern="[0-9]*" maxlength="3" placeholder="Masukkan tinggi badan" required data-filter="digits" title="Hanya angka" oninput="this.value=this.value.replace(/\D/g,'')">
                                        <span class="lbf-input-group__suffix">cm</span>
                                    </div>
                                    @error('height_cm')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Hanya angka, misalnya 160.</p>
                                </div>
                                <div class="col-md-4">
                                    <label class="lbf-label" for="weight_kg">Berat Badan <span>*</span></label>
                                    <div class="lbf-input-group">
                                        <input class="form-control lbf-input" type="text" id="weight_kg" name="weight_kg" value="{{ $regVal('weight_kg') }}" inputmode="numeric" pattern="[0-9]*" maxlength="3" placeholder="Masukkan berat badan" required data-filter="digits" title="Hanya angka" oninput="this.value=this.value.replace(/\D/g,'')">
                                        <span class="lbf-input-group__suffix">kg</span>
                                    </div>
                                    @error('weight_kg')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Hanya angka, misalnya 55.</p>
                                </div>
                                <div class="col-12">
                                    <label class="lbf-label" for="address">Alamat Lengkap <span>*</span></label>
                                    <textarea class="form-control lbf-input" id="address" name="address" rows="2" placeholder="Tuliskan alamat lengkap tempat tinggal Anda" required maxlength="500" data-filter="address">{{ $regVal('address') }}</textarea>
                                    @error('address')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Boleh huruf, angka, dan tanda . , / # - ( ).</p>
                                </div>
                                <div class="col-12">
                                    <p class="lbf-form-hint mb-0">Kota dan provinsi wajib diisi. Kode pos opsional.</p>
                                </div>
                                <div class="col-md-4">
                                    <label class="lbf-label" for="city">Kota/Kabupaten <span>*</span></label>
                                    <input class="form-control lbf-input" type="text" id="city" name="city" value="{{ $regVal('city') }}" placeholder="Masukkan nama kota" required maxlength="60" data-filter="letters" title="Hanya huruf dan spasi" oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s'\-.]/g,'')">
                                    @error('city')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="lbf-label" for="province">Provinsi <span>*</span></label>
                                    <input class="form-control lbf-input" type="text" id="province" name="province" value="{{ $regVal('province') }}" placeholder="Masukkan nama provinsi" required maxlength="60" data-filter="letters" title="Hanya huruf dan spasi" oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s'\-.]/g,'')">
                                    @error('province')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="lbf-label" for="postal_code">Kode Pos <small>(opsional)</small></label>
                                    <input class="form-control lbf-input" type="text" id="postal_code" name="postal_code" value="{{ $regVal('postal_code') }}" placeholder="Masukkan 5 digit kode pos" maxlength="5" inputmode="numeric" pattern="[0-9]*" data-filter="digits" title="5 digit angka" oninput="this.value=this.value.replace(/\D/g,'').slice(0,5)">
                                    @error('postal_code')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="lbf-label" for="email">Email <span>*</span></label>
                                    <input class="form-control lbf-input @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ $regVal('email') }}" placeholder="Masukkan email aktif Anda" required maxlength="255" autocomplete="email">
                                    @error('email')
                                        <p class="lbf-field-error">{{ $message }} <a href="{{ route('filament.member.auth.login') }}">Login di sini</a></p>
                                    @enderror
                                    <p id="email-feedback" class="lbf-field-error" role="alert" hidden></p>
                                </div>
                                <div class="col-md-6">
                                    <label class="lbf-label" for="phone">Nomor Telepon <span>*</span></label>
                                    <input class="form-control lbf-input" type="tel" id="phone" name="phone" value="{{ $regVal('phone') }}" placeholder="Masukkan nomor WhatsApp aktif" required maxlength="13" inputmode="numeric" pattern="[0-9]*" data-filter="phone" title="Diawali 08, hanya angka" oninput="this.value=this.value.replace(/\D/g,'').slice(0,13)">
                                    @error('phone')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Pakai nomor WA yang aktif dan bisa dihubungi.</p>
                                </div>
                                <div class="col-12">
                                    <label class="lbf-label" for="need_for_exercise">Kebutuhan Latihan <span>*</span></label>
                                    <textarea class="form-control lbf-input" id="need_for_exercise" name="need_for_exercise" rows="3" placeholder="Ceritakan tujuan latihan yang ingin Anda capai" required maxlength="2000" data-filter="text" oninput="this.value=this.value.replace(/[0-9]/g,'')">{{ $regVal('need_for_exercise') }}</textarea>
                                    @error('need_for_exercise')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Hanya huruf dan tanda baca biasa, tanpa angka atau simbol khusus.</p>
                                </div>
                                <div class="col-12">
                                    @include('front.partials.register-action-bar', [
                                        'previousUrl' => $isEditing
                                            ? route('register.payment')
                                            : route('register.index', ['program' => $type]),
                                        'previousLabel' => $isEditing ? 'Kembali ke Pembayaran' : 'Kembali ke Pilih Paket',
                                        'nextLabel' => 'Lanjut ke Riwayat Kesehatan',
                                        'nextAttributes' => 'data-form-next',
                                    ])
                                </div>
                            </div>
                        </div>

                        {{-- Tahap 2: Riwayat --}}
                        <div class="lbf-form-step {{ $initialFormStep === 2 ? 'is-active' : '' }}" data-step="2">
                            <span class="lbf-step-badge">Tahap 2 dari 2</span>
                            <h3 class="alt-font fw-700 text-dark-gray mb-8px">Riwayat Kesehatan & Olahraga</h3>
                            <p class="text-dark-gray opacity-7 mb-30px">Jawab pertanyaan berikut dengan jujur agar program latihan aman untuk Anda.</p>

                            <div class="lbf-history-block">
                                <p class="lbf-history-block__question">
                                    <span class="lbf-history-block__num">1</span>
                                    Apakah memiliki riwayat penyakit? Jika ya, apa penyakitnya? Apakah masih dalam pengawasan dokter?
                                </p>
                                <div class="row lbf-form-row g-3">
                                    <div class="col-12">
                                        <label class="lbf-label">Riwayat penyakit <span>*</span></label>
                                        <div class="lbf-radio-row">
                                            <label class="lbf-radio-pill">
                                                <input type="radio" name="has_illness" value="tidak" {{ $regVal('has_illness', 'tidak') === 'tidak' ? 'checked' : '' }} required>
                                                <span>Tidak</span>
                                            </label>
                                            <label class="lbf-radio-pill">
                                                <input type="radio" name="has_illness" value="ya" {{ $regVal('has_illness') === 'ya' ? 'checked' : '' }}>
                                                <span>Ya</span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 lbf-conditional" data-show-when="has_illness" data-show-value="ya" style="{{ $regVal('has_illness') === 'ya' ? '' : 'display:none' }}">
                                        <label class="lbf-label" for="illness_description">Penjelasan penyakit <span>*</span></label>
                                        <textarea class="form-control lbf-input" id="illness_description" name="illness_description" rows="2" placeholder="Jelaskan riwayat penyakit yang pernah atau sedang dialami" maxlength="2000" data-filter="text" oninput="this.value=this.value.replace(/[0-9]/g,'')">{{ $regVal('illness_description') }}</textarea>
                                        @error('illness_description')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                        <p class="lbf-form-hint mt-2 mb-0">Hanya huruf, tanpa angka atau simbol khusus.</p>
                                        <label class="lbf-label mt-3">Masih dalam pengawasan dokter? <span>*</span></label>
                                        <div class="lbf-radio-row">
                                            <label class="lbf-radio-pill">
                                                <input type="radio" name="under_doctor_supervision" value="ya" {{ $regVal('under_doctor_supervision') === 'ya' ? 'checked' : '' }}>
                                                <span>Ya</span>
                                            </label>
                                            <label class="lbf-radio-pill">
                                                <input type="radio" name="under_doctor_supervision" value="tidak" {{ $regVal('under_doctor_supervision') === 'tidak' ? 'checked' : '' }}>
                                                <span>Tidak</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="lbf-history-block">
                                <p class="lbf-history-block__question">
                                    <span class="lbf-history-block__num">2</span>
                                    Apakah pernah mengalami cedera? Jika ya, apa cederanya? Apakah selalu kambuh atau kambuh secara bertahap?
                                </p>
                                <div class="row lbf-form-row g-3">
                                    <div class="col-12">
                                        <label class="lbf-label">Riwayat cedera <span>*</span></label>
                                        <div class="lbf-radio-row">
                                            <label class="lbf-radio-pill">
                                                <input type="radio" name="has_injury" value="tidak" {{ $regVal('has_injury', 'tidak') === 'tidak' ? 'checked' : '' }} required>
                                                <span>Tidak</span>
                                            </label>
                                            <label class="lbf-radio-pill">
                                                <input type="radio" name="has_injury" value="ya" {{ $regVal('has_injury') === 'ya' ? 'checked' : '' }}>
                                                <span>Ya</span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 lbf-conditional" data-show-when="has_injury" data-show-value="ya" style="{{ $regVal('has_injury') === 'ya' ? '' : 'display:none' }}">
                                        <label class="lbf-label" for="injury_description">Penjelasan cedera <span>*</span></label>
                                        <textarea class="form-control lbf-input" id="injury_description" name="injury_description" rows="2" placeholder="Jelaskan bagian tubuh dan jenis cedera yang dialami" maxlength="2000" data-filter="text" oninput="this.value=this.value.replace(/[0-9]/g,'')">{{ $regVal('injury_description') }}</textarea>
                                        @error('injury_description')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                        <p class="lbf-form-hint mt-2 mb-0">Hanya huruf, tanpa angka atau simbol khusus.</p>
                                        <label class="lbf-label mt-3" for="injury_recurrence">Pola kekambuhan <span>*</span></label>
                                        <select class="form-control lbf-input" id="injury_recurrence" name="injury_recurrence">
                                            <option value="" disabled {{ $regVal('injury_recurrence') ? '' : 'selected' }}>Pilih pola kekambuhan</option>
                                            <option value="tidak_kambuh" {{ $regVal('injury_recurrence') === 'tidak_kambuh' ? 'selected' : '' }}>Tidak pernah kambuh</option>
                                            <option value="selalu_kambuh" {{ $regVal('injury_recurrence') === 'selalu_kambuh' ? 'selected' : '' }}>Selalu kambuh</option>
                                            <option value="kambuh_bertahap" {{ $regVal('injury_recurrence') === 'kambuh_bertahap' ? 'selected' : '' }}>Kambuh secara bertahap</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="lbf-history-block">
                                <p class="lbf-history-block__question">
                                    <span class="lbf-history-block__num">3</span>
                                    Apakah ada jenis olahraga yang pernah diikuti sebelum mengikuti program ini?
                                </p>
                                <div class="col-12 px-0">
                                    <label class="lbf-label" for="previous_sports">Olahraga sebelumnya <small>(opsional)</small></label>
                                    <textarea class="form-control lbf-input" id="previous_sports" name="previous_sports" rows="2" placeholder="Tuliskan olahraga yang pernah diikuti, atau kosongkan jika belum pernah" maxlength="2000" data-filter="text" oninput="this.value=this.value.replace(/[0-9]/g,'')">{{ $regVal('previous_sports') }}</textarea>
                                    @error('previous_sports')<p class="lbf-field-error">{{ $message }}</p>@enderror
                                    <p class="lbf-form-hint mt-2 mb-0">Hanya huruf, tanpa angka atau simbol khusus.</p>
                                </div>
                            </div>

                            <div class="col-12">
                                @include('front.partials.register-action-bar', [
                                    'previousLabel' => 'Kembali ke Informasi Member',
                                    'previousButton' => true,
                                    'previousAttributes' => 'data-form-prev',
                                    'nextLabel' => 'Lanjut ke Pembayaran',
                                    'nextSubmit' => true,
                                    'note' => 'Data akan disimpan setelah pembayaran dikonfirmasi dan akun member dibuat.',
                                ])
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<div id="lbf-phone-confirm-modal"
     class="lbf-confirm-modal"
     aria-hidden="true"
     role="dialog"
     aria-modal="true"
     aria-labelledby="lbf-phone-confirm-title">
    <div class="lbf-confirm-modal__dialog">
        <h3 id="lbf-phone-confirm-title" class="lbf-confirm-modal__title">Konfirmasi nomor WhatsApp</h3>
        <p class="lbf-confirm-modal__text mb-10px">
            Pastikan nomor WhatsApp berikut sudah benar agar kami dapat menghubungi Anda:
        </p>
        <p class="lbf-phone-confirm-number" id="lbf-phone-confirm-number" aria-live="polite"></p>
        <p class="lbf-confirm-modal__text">Apakah nomor ini sudah benar?</p>
        <div class="lbf-confirm-modal__actions">
            <button type="button"
                    class="btn btn-medium btn-round-edge btn-transparent-dark-gray"
                    data-phone-confirm-cancel>
                Periksa lagi
            </button>
            <button type="button"
                    class="btn btn-medium btn-round-edge btn-base-color btn-box-shadow"
                    data-phone-confirm-submit>
                Ya, sudah benar
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('lbf-registration-form');
    if (!form) return;

    function cleanValue(type, value) {
        value = String(value || '');

        if (type === 'digits' || type === 'phone') {
            return value.replace(/[^0-9]/g, '');
        }

        if (type === 'letters') {
            return value.replace(/[^A-Za-z\u00C0-\u024F\s'\-.]/g, '');
        }

        if (type === 'text') {
            return value
                .replace(/[0-9]/g, '')
                .replace(/[^A-Za-z\u00C0-\u024F\s.,!?\-'\/():;\"]/g, '');
        }

        if (type === 'address') {
            return value.replace(/[^A-Za-z\u00C0-\u024F0-9\s.,\/#\-()]/g, '');
        }

        return value;
    }

    form.querySelectorAll('[data-filter]').forEach(function (el) {
        var type = el.getAttribute('data-filter');
        if (!type) return;

        function apply() {
            var cleaned = cleanValue(type, el.value);

            if (type === 'phone' && cleaned.length > 13) {
                cleaned = cleaned.slice(0, 13);
            }

            if (type === 'digits') {
                var maxLen = parseInt(el.getAttribute('maxlength') || '0', 10);
                if (maxLen > 0 && cleaned.length > maxLen) {
                    cleaned = cleaned.slice(0, maxLen);
                }
            }

            if (cleaned !== el.value) {
                el.value = cleaned;
            }
        }

        el.addEventListener('keydown', function (event) {
            if (event.ctrlKey || event.metaKey || event.altKey) return;
            if (event.key.length !== 1) return;

            if (type === 'digits' || type === 'phone') {
                if (!/[0-9]/.test(event.key)) {
                    event.preventDefault();
                }
                return;
            }

            if (type === 'letters' || type === 'text') {
                if (/[0-9]/.test(event.key)) {
                    event.preventDefault();
                }
            }
        });

        el.addEventListener('input', apply);
        el.addEventListener('blur', apply);
        apply();
    });

    var steps = form.querySelectorAll('.lbf-form-step');
    var stepNavItems = document.querySelectorAll('.lbf-steps__item');
    var birthInput = document.getElementById('birth_date');
    var ageInput = document.getElementById('age');

    function setStep(step) {
        steps.forEach(function (el) {
            el.classList.toggle('is-active', el.dataset.step === String(step));
        });
        var activeNum = step === 1 ? 3 : 4;
        stepNavItems.forEach(function (el, i) {
            var num = i + 1;
            el.classList.toggle('is-current', num === activeNum);
            el.classList.toggle('is-done', num < activeNum);
        });
        window.scrollTo({ top: form.offsetTop - 120, behavior: 'smooth' });
    }

    function setBirthDateError(message) {
        var birthFeedback = document.getElementById('birth_date-feedback');
        var ageFeedback = document.getElementById('age-feedback');

        if (birthInput) {
            birthInput.classList.toggle('is-invalid', !!message);
            birthInput.setCustomValidity(message || '');
        }

        if (ageInput) {
            ageInput.classList.toggle('is-invalid', !!message);
        }

        if (birthFeedback) {
            if (message) {
                birthFeedback.hidden = false;
                birthFeedback.textContent = message;
            } else if (!birthFeedback.dataset.serverError) {
                birthFeedback.hidden = true;
                birthFeedback.textContent = '';
            }
        }

        if (ageFeedback && !ageFeedback.dataset.serverError) {
            ageFeedback.hidden = true;
            ageFeedback.textContent = '';
        }
    }

    function calcAge() {
        if (!birthInput || !ageInput) return false;

        if (!birthInput.value) {
            ageInput.value = '';
            setBirthDateError('');
            return false;
        }

        var parts = birthInput.value.split('-');
        if (parts.length !== 3) {
            ageInput.value = '';
            setBirthDateError('Format tanggal lahir tidak valid.');
            return false;
        }

        var year = Number(parts[0]);
        var month = Number(parts[1]) - 1;
        var day = Number(parts[2]);
        var born = new Date(year, month, day);

        if (
            Number.isNaN(born.getTime())
            || born.getFullYear() !== year
            || born.getMonth() !== month
            || born.getDate() !== day
        ) {
            ageInput.value = '';
            setBirthDateError('Tanggal lahir tidak valid. Periksa kembali tanggal yang Anda isi.');
            return false;
        }

        var today = new Date();
        today.setHours(0, 0, 0, 0);
        born.setHours(0, 0, 0, 0);

        if (born.getTime() >= today.getTime()) {
            ageInput.value = '';
            setBirthDateError('Tanggal lahir salah. Tidak boleh hari ini atau tanggal di masa depan.');
            return false;
        }

        var age = today.getFullYear() - born.getFullYear();
        var monthDiff = today.getMonth() - born.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < born.getDate())) {
            age--;
        }

        if (age < 10) {
            ageInput.value = '';
            setBirthDateError('Tanggal lahir salah. Usia minimal 10 tahun.');
            return false;
        }

        if (age > 100) {
            ageInput.value = '';
            setBirthDateError('Tanggal lahir salah. Usia maksimal 100 tahun.');
            return false;
        }

        ageInput.value = age;
        setBirthDateError('');
        return true;
    }

    if (birthInput) {
        birthInput.addEventListener('input', calcAge);
        birthInput.addEventListener('change', calcAge);
        birthInput.addEventListener('blur', calcAge);
    }
    calcAge();

    var phoneInput = document.getElementById('phone');
    var phoneConfirmModal = document.getElementById('lbf-phone-confirm-modal');
    var phoneConfirmNumber = document.getElementById('lbf-phone-confirm-number');
    var phoneConfirmCancel = phoneConfirmModal
        ? phoneConfirmModal.querySelector('[data-phone-confirm-cancel]')
        : null;
    var phoneConfirmSubmit = phoneConfirmModal
        ? phoneConfirmModal.querySelector('[data-phone-confirm-submit]')
        : null;

    function openPhoneConfirmModal() {
        if (!phoneConfirmModal || !phoneInput) return;
        if (phoneConfirmNumber) {
            phoneConfirmNumber.textContent = phoneInput.value || '—';
        }
        phoneConfirmModal.classList.add('is-open');
        phoneConfirmModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lbf-modal-open');
        if (phoneConfirmSubmit) {
            phoneConfirmSubmit.focus();
        }
    }

    function closePhoneConfirmModal() {
        if (!phoneConfirmModal) return;
        phoneConfirmModal.classList.remove('is-open');
        phoneConfirmModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('lbf-modal-open');
    }

    async function proceedToHealthHistory() {
        var emailInput = document.getElementById('email');
        var emailFeedback = document.getElementById('email-feedback');
        var nextButton = form.querySelector('[data-form-next]');

        if (!emailInput) {
            setStep(2);
            return;
        }

        if (nextButton) {
            nextButton.disabled = true;
        }

        try {
            var response = await fetch(@json(route('register.check-email')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': (form.querySelector('input[name="_token"]') || {}).value || '',
                },
                body: JSON.stringify({ email: emailInput.value }),
            });

            var data = await response.json();

            if (!data.available) {
                emailInput.classList.add('is-invalid');
                if (emailFeedback) {
                    emailFeedback.innerHTML = data.message + ' <a href="' + data.login_url + '">Login di sini</a>';
                    emailFeedback.hidden = false;
                }
                emailInput.focus();
                emailInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            emailInput.classList.remove('is-invalid');
            if (emailFeedback) {
                emailFeedback.hidden = true;
                emailFeedback.textContent = '';
            }
            setStep(2);
        } catch (error) {
            setStep(2);
        } finally {
            if (nextButton) {
                nextButton.disabled = false;
            }
        }
    }

    var formNextBtn = form.querySelector('[data-form-next]');
    if (formNextBtn) {
        formNextBtn.addEventListener('click', function () {
            var step1 = form.querySelector('[data-step="1"]');
            var required = step1.querySelectorAll('[required]');
            var valid = true;

            if (!calcAge()) {
                valid = false;
                if (birthInput) {
                    birthInput.focus();
                    birthInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    birthInput.reportValidity();
                }
            }

            required.forEach(function (field) {
                if (!field.checkValidity()) {
                    valid = false;
                    field.reportValidity();
                }
            });
            if (!valid) return;

            if (phoneConfirmModal && phoneInput) {
                openPhoneConfirmModal();
                return;
            }

            proceedToHealthHistory();
        });
    }

    if (phoneConfirmCancel) {
        phoneConfirmCancel.addEventListener('click', function () {
            closePhoneConfirmModal();
            if (phoneInput) {
                phoneInput.focus();
                phoneInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    if (phoneConfirmSubmit) {
        phoneConfirmSubmit.addEventListener('click', function () {
            closePhoneConfirmModal();
            proceedToHealthHistory();
        });
    }

    if (phoneConfirmModal) {
        phoneConfirmModal.addEventListener('click', function (event) {
            if (event.target === phoneConfirmModal) {
                closePhoneConfirmModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && phoneConfirmModal.classList.contains('is-open')) {
                closePhoneConfirmModal();
            }
        });
    }

    var emailField = document.getElementById('email');
    if (emailField) {
        emailField.addEventListener('input', function () {
            this.classList.remove('is-invalid');
            var emailFeedback = document.getElementById('email-feedback');
            if (emailFeedback) {
                emailFeedback.hidden = true;
                emailFeedback.textContent = '';
            }
        });
    }

    var formPrevBtn = form.querySelector('[data-form-prev]');
    if (formPrevBtn) {
        formPrevBtn.addEventListener('click', function () {
            setStep(1);
        });
    }

    var conditionalToggles = [];

    form.querySelectorAll('[data-show-when]').forEach(function (block) {
        var name = block.dataset.showWhen;
        var value = block.dataset.showValue;
        var toggle = function () {
            var selected = form.querySelector('input[name="' + name + '"]:checked');
            var show = selected && selected.value === value;
            block.style.display = show ? '' : 'none';
            block.querySelectorAll('textarea, select').forEach(function (el) {
                el.required = show;
            });
            block.querySelectorAll('input[type="radio"]').forEach(function (el) {
                el.required = show;
            });
        };
        form.querySelectorAll('input[name="' + name + '"]').forEach(function (radio) {
            radio.addEventListener('change', toggle);
        });
        toggle();
        conditionalToggles.push(toggle);
    });

    form.addEventListener('submit', function () {
        conditionalToggles.forEach(function (fn) { fn(); });
    });

    var summary = document.getElementById('lbf-package-summary');
    var summaryPrice = document.getElementById('lbf-summary-price');
    var summaryName = document.getElementById('lbf-summary-name');
    var ptToggles = document.querySelectorAll('[data-pt-toggle]');

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount).toLocaleString('id-ID');
    }

    function updatePtSummary() {
        if (!summary || !summaryPrice) return;
        var basePrice = Number(summary.dataset.basePrice || 0);
        var ptPrice = Number(summary.dataset.ptPrice || 0);
        var withPtChecked = document.querySelector('input[name="with_pt"]:checked');
        var withPt = withPtChecked && withPtChecked.value === '1';
        var total = basePrice + (withPt ? ptPrice : 0);

        summaryPrice.textContent = formatRupiah(total);

        if (summaryName) {
            var baseName = @json(\App\Support\MembershipPackage::displayName($selectedPackage));
            summaryName.textContent = withPt ? baseName + ' + PT' : baseName;
        }
    }

    ptToggles.forEach(function (radio) {
        radio.addEventListener('change', updatePtSummary);
    });

    updatePtSummary();
})();
</script>
@endpush
