@extends('front.layouts.app')

@section('content')
@include('front.partials.page-header', [
    'title' => 'Buat Akun Member',
    'subtitle' => $registration->name,
    'description' => 'Langkah terakhir — buat password untuk login ke panel member.',
    'compact' => true,
])

<section class="lbf-content-section lbf-register-flow lbf-prospect-flow pt-0">
    <div class="container container-medium">
        @include('front.partials.register-steps', ['current' => 6])

        <div class="lbf-register-layout">
            <div class="lbf-register-layout__main">
                <div class="lbf-panel lbf-register-form">
                    @if (session('error'))
                        <div class="lbf-alert lbf-alert--error mb-25px">{{ session('error') }}</div>
                    @endif

                    <span class="lbf-step-badge">Langkah terakhir</span>
                    <h3 class="alt-font fw-700 text-dark-gray mb-8px">Atur Password Akun</h3>
                    <p class="text-dark-gray opacity-7 mb-25px">
                        Gunakan email <strong class="text-dark-gray">{{ $registration->email }}</strong> untuk login ke panel member.
                    </p>

                    <form method="POST" action="{{ route('register.account.store') }}">
                        @csrf
                        <div class="mb-20px">
                            <label class="lbf-label" for="password">Password <span>*</span></label>
                            <div class="lbf-input-group lbf-password-field">
                                <input type="password"
                                       id="password"
                                       name="password"
                                       class="form-control lbf-input @error('password') is-invalid @enderror"
                                       placeholder="Buat kata sandi untuk login"
                                       required
                                       autocomplete="new-password"
                                       minlength="8">
                                <button type="button"
                                        class="lbf-password-toggle"
                                        data-password-toggle
                                        aria-label="Tampilkan password"
                                        aria-pressed="false">
                                    <i class="fa-solid fa-eye" data-password-icon></i>
                                </button>
                            </div>
                            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <p class="lbf-form-hint mt-2 mb-0">Minimal 8 karakter, kombinasi yang mudah Anda ingat.</p>
                        </div>
                        <div class="mb-10px">
                            <label class="lbf-label" for="password_confirmation">Konfirmasi Password <span>*</span></label>
                            <div class="lbf-input-group lbf-password-field">
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       class="form-control lbf-input"
                                       placeholder="Ulangi kata sandi yang sama"
                                       required
                                       autocomplete="new-password"
                                       minlength="8">
                                <button type="button"
                                        class="lbf-password-toggle"
                                        data-password-toggle
                                        aria-label="Tampilkan konfirmasi password"
                                        aria-pressed="false">
                                    <i class="fa-solid fa-eye" data-password-icon></i>
                                </button>
                            </div>
                        </div>

                        @include('front.partials.register-action-bar', [
                            'previousUrl' => route('register.payment'),
                            'previousLabel' => 'Kembali ke Pembayaran',
                            'nextLabel' => 'Buat Akun',
                            'nextSubmit' => true,
                            'note' => 'Setelah akun dibuat, Anda akan diarahkan ke halaman login.',
                        ])
                    </form>
                </div>
            </div>

            <aside class="lbf-register-layout__summary">
                <div class="lbf-summary-card">
                    <span class="lbf-step-badge">Paket Dipilih</span>
                    <span class="lbf-summary-card__type">{{ $registration->type === 'gym' ? 'Gym' : 'Workout' }}</span>
                    <h4 class="lbf-summary-card__title alt-font fw-700 mb-5px">{{ $registration->package_name }}</h4>
                    <p class="lbf-summary-card__price mb-5px">{{ $registration->formatted_price }}</p>
                    <span class="lbf-summary-card__period d-block mb-15px">Bukti pembayaran terunggah</span>
                    <p class="fs-14 text-muted mb-0">Setelah akun dibuat, Anda dapat login kapan saja di panel member IBF Muslimah.</p>
                    <a href="{{ route('filament.member.auth.login') }}" class="lbf-summary-card__back mt-20px d-inline-flex">
                        Sudah punya akun? Login di sini
                    </a>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const group = btn.closest('.lbf-password-field');
            const input = group?.querySelector('input');
            const icon = btn.querySelector('[data-password-icon]');
            if (!input) return;

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');

            if (icon) {
                icon.classList.toggle('fa-eye', !show);
                icon.classList.toggle('fa-eye-slash', show);
            }
        });
    });
})();
</script>
@endpush
