<?php

namespace App\Services;

use App\Models\MemberPackage;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use App\Models\User;
use App\Support\MembershipPackage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PackageChangeService
{
    public function pendingFor(User $user): ?MembershipPackageChange
    {
        return MembershipPackageChange::query()
            ->where('user_id', $user->id)
            ->where('status', MembershipPackageChange::STATUS_PENDING)
            ->where('payment_status', MembershipPackageChange::PAYMENT_SUBMITTED)
            ->latest('id')
            ->first();
    }

    /**
     * @return Collection<int, MemberPackage>
     */
    public function activePackagesFor(User $user): Collection
    {
        app(PackageExpiryService::class)->expireDuePackagesFor($user);

        return MemberPackage::query()
            ->where('user_id', $user->id)
            ->currentlyValid()
            ->orderBy('starts_at')
            ->get();
    }

    public function activePackageForType(User $user, string $type): ?MemberPackage
    {
        app(PackageExpiryService::class)->expireDuePackagesFor($user);

        return MemberPackage::query()
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->currentlyValid()
            ->latest('starts_at')
            ->first();
    }

    /**
     * Paket yang sudah habis masa aktifnya (bisa diperpanjang).
     *
     * @return Collection<int, MemberPackage>
     */
    public function expiredPackagesFor(User $user): Collection
    {
        app(PackageExpiryService::class)->expireDuePackagesFor($user);

        return MemberPackage::query()
            ->where('user_id', $user->id)
            ->where('status', MemberPackage::STATUS_EXPIRED)
            ->orderByDesc('ends_at')
            ->get();
    }

    /**
     * Tipe program yang bisa diperpanjang (pernah habis & belum punya paket aktif).
     *
     * @return array<string, string>
     */
    public function renewableTypesFor(User $user): array
    {
        $activeTypes = $this->activePackagesFor($user)->pluck('type')->all();

        return $this->expiredPackagesFor($user)
            ->pluck('type')
            ->unique()
            ->reject(fn (string $type): bool => in_array($type, $activeTypes, true))
            ->mapWithKeys(fn (string $type): array => [
                $type => (MembershipPackage::types()[$type]['label'] ?? $type).' (perpanjang)',
            ])
            ->all();
    }

    public function canChangePackage(MemberPackage $package, ?\DateTimeInterface $at = null): bool
    {
        return $package->isCurrentlyValid() && $package->canChangeThisMonth($at);
    }

    public function ensureInitialPackage(MembershipRegistration $registration): ?MemberPackage
    {
        if (! $registration->user_id || ! $registration->isVerified()) {
            return null;
        }

        if ($registration->user) {
            app(PackageExpiryService::class)->expireDuePackagesFor($registration->user);
        }

        $existing = MemberPackage::query()
            ->where('membership_registration_id', $registration->id)
            ->currentlyValid()
            ->first();

        if ($existing) {
            return $existing;
        }

        // Jangan buat paket baru otomatis jika semua paket tipe ini sudah expired —
        // member harus perpanjang lewat Kelola Paket.
        $hadPackage = MemberPackage::query()
            ->where('membership_registration_id', $registration->id)
            ->exists();

        if ($hadPackage) {
            return null;
        }

        $startsAt = $registration->payment_verified_at ?? now();

        return MemberPackage::create([
            'user_id' => $registration->user_id,
            'membership_registration_id' => $registration->id,
            'type' => $registration->type,
            'package_slug' => $registration->package_slug,
            'package_name' => $registration->package_name,
            'package_price' => $registration->package_price,
            'with_pt' => (bool) $registration->with_pt,
            'status' => MemberPackage::STATUS_ACTIVE,
            'starts_at' => $startsAt,
            'ends_at' => MembershipPackage::resolveEndsAt($registration->package_slug, $startsAt),
        ]);
    }

    public function submitAdd(
        User $user,
        string $type,
        string $packageSlug,
        bool $withPt,
        UploadedFile|string $paymentProof,
    ): MembershipPackageChange {
        $registration = $this->requireRegistration($user);
        $this->assertNoPending($user);

        MembershipPackage::validateType($type);
        $package = $this->resolvePackage($type, $packageSlug);
        $withPt = $withPt && MembershipPackage::allowsPtAddon($package);

        if ($this->activePackageForType($user, $type)) {
            throw ValidationException::withMessages([
                'package' => 'Anda sudah punya paket aktif untuk program ini. Gunakan Ganti Paket, atau pilih program lain.',
            ]);
        }

        if ($this->matchesAnyActive($user, $type, $packageSlug, $withPt)) {
            throw ValidationException::withMessages([
                'package' => 'Paket ini sama dengan paket aktif Anda. Pilih paket lain.',
            ]);
        }

        $proofPath = $this->storePaymentProof($paymentProof);
        $isRenewal = array_key_exists($type, $this->renewableTypesFor($user));

        $change = MembershipPackageChange::create([
            'membership_registration_id' => $registration->id,
            'user_id' => $user->id,
            'request_type' => MembershipPackageChange::REQUEST_ADD,
            'target_member_package_id' => null,
            'from_type' => null,
            'from_package_slug' => null,
            'from_package_name' => null,
            'from_package_price' => null,
            'from_with_pt' => null,
            'to_type' => $type,
            'to_package_slug' => $package['slug'],
            'to_package_name' => MembershipPackage::displayName($package, $withPt),
            'to_package_price' => MembershipPackage::resolvePrice($package, $withPt),
            'to_with_pt' => $withPt,
            'status' => MembershipPackageChange::STATUS_PENDING,
            'payment_status' => MembershipPackageChange::PAYMENT_SUBMITTED,
            'payment_proof_path' => $proofPath,
            'payment_submitted_at' => now(),
        ]);

        $notifyTitle = $isRenewal ? 'Pengajuan perpanjang paket' : 'Pengajuan tambah paket';

        app(RealtimeNotifier::class)->notifyAdmins(
            $notifyTitle,
            $user->name.' mengajukan '.$change->to_package_name.'.',
            'info'
        );
        app(RealtimeNotifier::class)->notifyOwners(
            $notifyTitle,
            $user->name.' mengajukan '.$change->to_package_name.'.',
            'info'
        );

        return $change;
    }

    public function submitChange(
        User $user,
        int $targetMemberPackageId,
        string $type,
        string $packageSlug,
        bool $withPt,
        UploadedFile|string $paymentProof,
    ): MembershipPackageChange {
        $registration = $this->requireRegistration($user);
        $this->assertNoPending($user);

        $target = MemberPackage::query()
            ->where('user_id', $user->id)
            ->whereKey($targetMemberPackageId)
            ->currentlyValid()
            ->first();

        if (! $target) {
            throw ValidationException::withMessages([
                'target_member_package_id' => 'Paket yang ingin diganti tidak ditemukan.',
            ]);
        }

        if (! $this->canChangePackage($target)) {
            throw ValidationException::withMessages([
                'target_member_package_id' => 'Ganti paket hanya boleh dilakukan di bulan yang sama dengan aktivasi paket. Pembukuan sudah tutup untuk bulan sebelumnya.',
            ]);
        }

        MembershipPackage::validateType($type);
        $package = $this->resolvePackage($type, $packageSlug);
        $withPt = $withPt && MembershipPackage::allowsPtAddon($package);

        if ($type !== $target->type) {
            throw ValidationException::withMessages([
                'type' => 'Ganti paket harus tetap pada program yang sama. Untuk program lain, gunakan Tambah Paket.',
            ]);
        }

        if ($this->isSameAsPackage($target, $type, $packageSlug, $withPt)) {
            throw ValidationException::withMessages([
                'package' => 'Paket ini sama dengan paket yang dipilih. Pilih paket lain.',
            ]);
        }

        $proofPath = $this->storePaymentProof($paymentProof);

        $change = MembershipPackageChange::create([
            'membership_registration_id' => $registration->id,
            'user_id' => $user->id,
            'request_type' => MembershipPackageChange::REQUEST_CHANGE,
            'target_member_package_id' => $target->id,
            'from_type' => $target->type,
            'from_package_slug' => $target->package_slug,
            'from_package_name' => $target->package_name,
            'from_package_price' => $target->package_price,
            'from_with_pt' => (bool) $target->with_pt,
            'to_type' => $type,
            'to_package_slug' => $package['slug'],
            'to_package_name' => MembershipPackage::displayName($package, $withPt),
            'to_package_price' => MembershipPackage::resolvePrice($package, $withPt),
            'to_with_pt' => $withPt,
            'status' => MembershipPackageChange::STATUS_PENDING,
            'payment_status' => MembershipPackageChange::PAYMENT_SUBMITTED,
            'payment_proof_path' => $proofPath,
            'payment_submitted_at' => now(),
        ]);

        app(RealtimeNotifier::class)->notifyAdmins(
            'Pengajuan ganti paket',
            $user->name.' mengajukan ganti ke '.$change->to_package_name.'.',
            'warning'
        );
        app(RealtimeNotifier::class)->notifyOwners(
            'Pengajuan ganti paket',
            $user->name.' mengajukan ganti ke '.$change->to_package_name.'.',
            'warning'
        );

        return $change;
    }

    /**
     * @deprecated Use submitAdd() or submitChange()
     */
    public function submit(
        User $user,
        string $type,
        string $packageSlug,
        bool $withPt,
        UploadedFile|string $paymentProof,
        string $requestType = MembershipPackageChange::REQUEST_CHANGE,
        ?int $targetMemberPackageId = null,
    ): MembershipPackageChange {
        if ($requestType === MembershipPackageChange::REQUEST_ADD) {
            return $this->submitAdd($user, $type, $packageSlug, $withPt, $paymentProof);
        }

        if (! $targetMemberPackageId) {
            $active = $this->activePackageForType($user, $type)
                ?? $this->activePackagesFor($user)->first();

            if (! $active) {
                throw ValidationException::withMessages([
                    'package' => 'Tidak ada paket aktif yang dapat diganti. Gunakan Tambah Paket.',
                ]);
            }

            $targetMemberPackageId = $active->id;
        }

        return $this->submitChange(
            $user,
            $targetMemberPackageId,
            $type,
            $packageSlug,
            $withPt,
            $paymentProof
        );
    }

    public function verify(MembershipPackageChange $change): void
    {
        if (! $change->isAwaitingReview()) {
            throw ValidationException::withMessages([
                'change' => 'Pengajuan ini sudah diproses.',
            ]);
        }

        DB::transaction(function () use ($change): void {
            $change->loadMissing(['registration', 'targetPackage']);
            $registration = $change->registration;

            if (! $registration) {
                throw ValidationException::withMessages([
                    'change' => 'Data keanggotaan tidak ditemukan.',
                ]);
            }

            if ($change->isAddRequest()) {
                // Pastikan paket lama yang sudah lewat tidak menghalangi perpanjangan.
                if ($change->user) {
                    app(PackageExpiryService::class)->expireDuePackagesFor($change->user);
                }

                if ($this->activePackageForType($change->user, $change->to_type)) {
                    throw ValidationException::withMessages([
                        'change' => 'Member sudah punya paket aktif untuk program tersebut.',
                    ]);
                }

                $this->createActivePackage($change, $registration);
            } else {
                $target = $change->targetPackage;

                if (! $target || ! $target->isCurrentlyValid()) {
                    throw ValidationException::withMessages([
                        'change' => 'Paket yang diganti tidak lagi aktif.',
                    ]);
                }

                if (! $this->canChangePackage($target)) {
                    throw ValidationException::withMessages([
                        'change' => 'Ganti paket di luar bulan aktivasi tidak dapat diverifikasi (pembukuan sudah tutup).',
                    ]);
                }

                $target->update([
                    'status' => MemberPackage::STATUS_REPLACED,
                    'ends_at' => now(),
                ]);

                $this->createActivePackage($change, $registration);
            }

            $this->syncPrimaryRegistration($registration, $change->user);
            $registration->update([
                'payment_status' => MembershipRegistration::PAYMENT_VERIFIED,
                'payment_verified_at' => now(),
                'status' => MembershipRegistration::STATUS_APPROVED,
            ]);

            $change->update([
                'status' => MembershipPackageChange::STATUS_APPROVED,
                'payment_status' => MembershipPackageChange::PAYMENT_VERIFIED,
                'payment_verified_at' => now(),
            ]);
        });

        $change->loadMissing('user');
        if ($change->user) {
            $isRenewal = $change->isAddRequest()
                && MemberPackage::query()
                    ->where('user_id', $change->user_id)
                    ->where('type', $change->to_type)
                    ->where('status', MemberPackage::STATUS_EXPIRED)
                    ->exists();

            $label = match (true) {
                $isRenewal => 'Paket diperpanjang',
                $change->isAddRequest() => 'Paket ditambahkan',
                default => 'Paket diganti',
            };
            app(RealtimeNotifier::class)->notify(
                $change->user,
                $label,
                'Pengajuan '.$change->to_package_name.' telah disetujui.',
                'success'
            );
            app(RealtimeNotifier::class)->notifyOwners(
                $label,
                ($change->user->name ?? 'Member').' — '.$change->to_package_name.' disetujui.',
                'success'
            );
        }
    }

    public function reject(MembershipPackageChange $change): void
    {
        if (! $change->isAwaitingReview()) {
            throw ValidationException::withMessages([
                'change' => 'Pengajuan ini sudah diproses.',
            ]);
        }

        $change->update([
            'status' => MembershipPackageChange::STATUS_REJECTED,
            'payment_status' => MembershipPackageChange::PAYMENT_REJECTED,
        ]);

        $change->loadMissing('user');
        if ($change->user) {
            app(RealtimeNotifier::class)->notify(
                $change->user,
                'Pengajuan paket ditolak',
                'Pengajuan '.$change->to_package_name.' ditolak. Anda dapat mengajukan ulang.',
                'danger'
            );
        }
    }

    public function isSameAsActive(
        MembershipRegistration|MemberPackage $source,
        string $type,
        string $packageSlug,
        bool $withPt,
    ): bool {
        return $this->isSameAsPackage($source, $type, $packageSlug, $withPt);
    }

    public function isSameAsPackage(
        MembershipRegistration|MemberPackage $source,
        string $type,
        string $packageSlug,
        bool $withPt,
    ): bool {
        return $source->type === $type
            && $source->package_slug === $packageSlug
            && (bool) $source->with_pt === $withPt;
    }

    public function matchesAnyActive(User $user, string $type, string $packageSlug, bool $withPt): bool
    {
        return $this->activePackagesFor($user)->contains(
            fn (MemberPackage $package): bool => $this->isSameAsPackage($package, $type, $packageSlug, $withPt)
        );
    }

    public function availableTypesForAdd(User $user): array
    {
        $activeTypes = $this->activePackagesFor($user)->pluck('type')->all();
        $renewable = $this->renewableTypesFor($user);

        $types = collect(MembershipPackage::types())
            ->reject(fn (array $config, string $key): bool => in_array($key, $activeTypes, true))
            ->mapWithKeys(function (array $config, string $key) use ($renewable): array {
                $label = $renewable[$key] ?? ($config['label'] ?? $key);

                return [$key => $label];
            })
            ->all();

        return $types;
    }

    private function createActivePackage(
        MembershipPackageChange $change,
        MembershipRegistration $registration,
    ): MemberPackage {
        $startsAt = now();

        return MemberPackage::create([
            'user_id' => $change->user_id,
            'membership_registration_id' => $registration->id,
            'type' => $change->to_type,
            'package_slug' => $change->to_package_slug,
            'package_name' => $change->to_package_name,
            'package_price' => $change->to_package_price,
            'with_pt' => (bool) $change->to_with_pt,
            'status' => MemberPackage::STATUS_ACTIVE,
            'starts_at' => $startsAt,
            'ends_at' => MembershipPackage::resolveEndsAt($change->to_package_slug, $startsAt),
        ]);
    }

    private function syncPrimaryRegistration(MembershipRegistration $registration, User $user): void
    {
        $primary = $this->activePackagesFor($user)->sortByDesc('starts_at')->first();

        if (! $primary) {
            return;
        }

        $registration->update([
            'type' => $primary->type,
            'package_slug' => $primary->package_slug,
            'package_name' => $primary->package_name,
            'package_price' => $primary->package_price,
            'with_pt' => (bool) $primary->with_pt,
        ]);
    }

    private function requireRegistration(User $user): MembershipRegistration
    {
        $registration = $user->membershipRegistration;

        if (! $registration) {
            throw ValidationException::withMessages([
                'package' => 'Data keanggotaan tidak ditemukan.',
            ]);
        }

        $this->ensureInitialPackage($registration);

        return $registration;
    }

    private function assertNoPending(User $user): void
    {
        if ($this->pendingFor($user)) {
            throw ValidationException::withMessages([
                'package' => 'Anda masih punya pengajuan paket yang menunggu verifikasi.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePackage(string $type, string $packageSlug): array
    {
        $package = MembershipPackage::find($type, $packageSlug);

        if (! $package) {
            throw ValidationException::withMessages([
                'package' => 'Paket tidak ditemukan.',
            ]);
        }

        return $package;
    }

    private function storePaymentProof(UploadedFile|string $file): string
    {
        $filename = 'pkg-change-'.now()->format('YmdHis').'-'.uniqid();
        $permanentPath = 'payment-proofs/'.$filename;

        if ($file instanceof UploadedFile) {
            $extension = $file->getClientOriginalExtension() ?: 'bin';
            $permanentPath .= '.'.$extension;
            Storage::disk('public')->put($permanentPath, file_get_contents($file->getRealPath()));

            return $permanentPath;
        }

        $tempPath = ltrim($file, '/');

        if (! Storage::disk('local')->exists($tempPath)) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Bukti pembayaran tidak ditemukan. Unggah ulang.',
            ]);
        }

        $extension = pathinfo($tempPath, PATHINFO_EXTENSION) ?: 'bin';
        $permanentPath .= '.'.$extension;

        Storage::disk('public')->put(
            $permanentPath,
            Storage::disk('local')->get($tempPath)
        );
        Storage::disk('local')->delete($tempPath);

        return $permanentPath;
    }
}
