<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmPaymentRequest;
use App\Http\Requests\CreateMemberAccountRequest;
use App\Http\Requests\StoreMembershipRegistrationRequest;
use App\Http\Requests\UpdateMembershipRegistrationRequest;
use App\Models\User;
use App\Services\MemberAccountService;
use App\Services\RegistrationDraftService;
use App\Support\MembershipPackage;
use App\Support\PanelSwitchFeedback;
use App\Support\PhpUploadLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(
        private MemberAccountService $memberAccountService,
        private RegistrationDraftService $draftService,
    ) {}

    public function index(): View
    {
        $activeProgram = request('program', 'gym');

        if (! array_key_exists($activeProgram, MembershipPackage::types())) {
            $activeProgram = 'gym';
        }

        return view('front.registration.index', [
            'title' => 'Daftar Membership — IBF Muslimah',
            'metaDescription' => 'Daftar membership IBF Muslimah Gym atau IBF Workout. Pilih paket yang sesuai kebutuhan Anda.',
            'types' => MembershipPackage::types(),
            'gymPackages' => MembershipPackage::packages('gym'),
            'workoutPackages' => MembershipPackage::packages('workout'),
            'activeProgram' => $activeProgram,
        ]);
    }

    public function create(string $type, string $package): View|RedirectResponse
    {
        MembershipPackage::validateType($type);

        $selectedPackage = MembershipPackage::find($type, $package);

        if (! $selectedPackage) {
            return redirect()
                ->route('register.index', ['program' => $type])
                ->with('error', 'Paket tidak ditemukan. Silakan pilih paket lain.');
        }

        $this->draftService->clear();

        $typeConfig = MembershipPackage::types()[$type];

        return view('front.registration.form', [
            'title' => "Formulir Pendaftaran — {$typeConfig['short_label']}",
            'metaDescription' => "Lengkapi formulir pendaftaran {$typeConfig['label']} paket ".MembershipPackage::displayName($selectedPackage).'.',
            'type' => $type,
            'typeConfig' => $typeConfig,
            'selectedPackage' => $selectedPackage,
            'allowsPtAddon' => MembershipPackage::allowsPtAddon($selectedPackage),
            'ptAddon' => MembershipPackage::ptAddon(),
        ]);
    }

    public function checkEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower($validated['email']);
        $exists = User::query()->where('email', $email)->exists();

        return response()->json([
            'available' => ! $exists,
            'message' => $exists
                ? 'Email sudah terdaftar. Silakan login ke panel member.'
                : null,
            'login_url' => route('filament.member.auth.login'),
        ]);
    }

    public function store(StoreMembershipRegistrationRequest $request): RedirectResponse
    {
        $package = MembershipPackage::find(
            $request->validated('type'),
            $request->validated('package_slug')
        );

        $withPt = $request->boolean('with_pt') && MembershipPackage::allowsPtAddon($package);
        $fullName = trim($request->validated('first_name').' '.$request->validated('last_name'));

        $this->draftService->put([
            ...$request->safe()->except(['package_slug', 'with_pt']),
            'name' => $fullName,
            'package_slug' => $package['slug'],
            'package_name' => MembershipPackage::displayName($package, $withPt),
            'package_price' => MembershipPackage::resolvePrice($package, $withPt),
            'with_pt' => $withPt,
        ]);

        return redirect()->route('register.payment');
    }

    public function editRegistration(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNoDraft()) {
            return $redirect;
        }

        $draft = $this->draftService->get();
        $selectedPackage = MembershipPackage::find($draft['type'], $draft['package_slug']);

        if (! $selectedPackage) {
            $this->draftService->clear();

            return redirect()->route('register.index')
                ->with('error', 'Paket pendaftaran tidak ditemukan. Silakan mulai dari awal.');
        }

        $typeConfig = MembershipPackage::types()[$draft['type']];

        return view('front.registration.form', [
            'title' => "Ubah Data Pendaftaran — {$typeConfig['short_label']}",
            'metaDescription' => 'Perbarui data pendaftaran sebelum melanjutkan pembayaran.',
            'type' => $draft['type'],
            'typeConfig' => $typeConfig,
            'selectedPackage' => $selectedPackage,
            'allowsPtAddon' => MembershipPackage::allowsPtAddon($selectedPackage),
            'ptAddon' => MembershipPackage::ptAddon(),
            'isEditing' => true,
            'registration' => $this->draftService->toModel(),
            'formStep' => (int) request('form_step', 2),
        ]);
    }

    public function updateRegistration(UpdateMembershipRegistrationRequest $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfNoDraft()) {
            return $redirect;
        }

        $draft = $this->draftService->get();
        $package = MembershipPackage::find($draft['type'], $draft['package_slug']);
        $withPt = $request->boolean('with_pt') && MembershipPackage::allowsPtAddon($package);
        $fullName = trim($request->validated('first_name').' '.$request->validated('last_name'));

        if (! empty($draft['payment_proof_temp_path'])) {
            Storage::disk('local')->delete($draft['payment_proof_temp_path']);
        }

        $this->draftService->put([
            ...$draft,
            ...$request->safe()->except(['with_pt']),
            'name' => $fullName,
            'package_name' => MembershipPackage::displayName($package, $withPt),
            'package_price' => MembershipPackage::resolvePrice($package, $withPt),
            'with_pt' => $withPt,
            'payment_confirmed_at' => null,
            'payment_proof_temp_path' => null,
        ]);

        return redirect()
            ->route('register.payment')
            ->with('success', 'Data pendaftaran berhasil diperbarui.');
    }

    public function payment(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNoDraft(requireMemberData: true)) {
            return $redirect;
        }

        return view('front.registration.payment', [
            'title' => 'Pembayaran — IBF Muslimah',
            'registration' => $this->draftService->toModel(),
            'payment' => config('payment'),
            'uploadMaxMb' => PhpUploadLimit::maxMegabytes(),
            'uploadMaxBytes' => PhpUploadLimit::maxBytes(),
            'paymentConfirmed' => $this->draftService->isPaymentConfirmed(),
        ]);
    }

    public function confirmPayment(ConfirmPaymentRequest $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfNoDraft(requireMemberData: true)) {
            return $redirect;
        }

        if ($request->hasFile('payment_proof')) {
            $this->draftService->storePaymentProof($request->file('payment_proof'));
        } elseif (! $this->draftService->isPaymentConfirmed()) {
            return back()->withErrors([
                'payment_proof' => 'Unggah bukti transfer terlebih dahulu.',
            ]);
        }

        return redirect()
            ->route('register.account')
            ->with('success', 'Terima kasih. Lanjutkan pembuatan akun member Anda.');
    }

    public function createAccount(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfNoDraft(requireMemberData: true)) {
            return $redirect;
        }

        if (! $this->draftService->isPaymentConfirmed()) {
            return redirect()->route('register.payment')
                ->with('error', 'Unggah bukti pembayaran terlebih dahulu.');
        }

        return view('front.registration.create-account', [
            'title' => 'Buat Akun Member — IBF Muslimah',
            'registration' => $this->draftService->toModel(),
        ]);
    }

    public function storeAccount(CreateMemberAccountRequest $request): RedirectResponse
    {
        if ($redirect = $this->redirectIfNoDraft(requireMemberData: true)) {
            return $redirect;
        }

        if (! $this->draftService->isPaymentConfirmed()) {
            return redirect()->route('register.payment')
                ->with('error', 'Unggah bukti pembayaran terlebih dahulu.');
        }

        $draft = $this->draftService->get();

        try {
            $this->memberAccountService->completeRegistration(
                $draft,
                $request->validated('password')
            );
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->draftService->clear();

        PanelSwitchFeedback::flashRegistrationSuccess();

        return redirect()->route('filament.member.auth.login');
    }

    public function success(): View|RedirectResponse
    {
        if (! session('registration_summary')) {
            return redirect()->route('register.index');
        }

        return view('front.registration.success', [
            'title' => 'Pendaftaran Berhasil — IBF Muslimah',
            'summary' => session('registration_summary'),
        ]);
    }

    private function redirectIfNoDraft(bool $requireMemberData = false): ?RedirectResponse
    {
        if (! $this->draftService->exists()) {
            return redirect()->route('register.index')
                ->with('error', 'Sesi pendaftaran berakhir. Silakan mulai dari awal.');
        }

        if ($requireMemberData && ! $this->draftService->hasMemberData()) {
            return redirect()->route('register.index')
                ->with('error', 'Data pendaftaran belum lengkap. Silakan isi formulir terlebih dahulu.');
        }

        return null;
    }
}
