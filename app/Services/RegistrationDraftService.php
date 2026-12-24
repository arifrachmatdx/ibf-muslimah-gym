<?php

namespace App\Services;

use App\Models\MembershipRegistration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RegistrationDraftService
{
    public const SESSION_KEY = 'registration.draft';

    public function exists(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    public function get(): ?array
    {
        $draft = session(self::SESSION_KEY);

        return is_array($draft) ? $draft : null;
    }

    public function put(array $data): void
    {
        session([self::SESSION_KEY => $data]);
    }

    public function merge(array $data): void
    {
        $this->put(array_merge($this->get() ?? [], $data));
    }

    public function clear(): void
    {
        $draft = $this->get();

        if ($draft && ! empty($draft['payment_proof_temp_path'])) {
            Storage::disk('local')->delete($draft['payment_proof_temp_path']);
        }

        session()->forget(self::SESSION_KEY);
    }

    public function hasMemberData(): bool
    {
        $draft = $this->get();

        return $draft
            && ! empty($draft['email'])
            && ! empty($draft['first_name'])
            && ! empty($draft['package_slug']);
    }

    public function isPaymentConfirmed(): bool
    {
        $draft = $this->get();

        return $draft
            && ! empty($draft['payment_proof_temp_path'])
            && ! empty($draft['payment_confirmed_at']);
    }

    public function toModel(): MembershipRegistration
    {
        $draft = $this->get() ?? [];

        return MembershipRegistration::make([
            ...$draft,
            'payment_status' => $this->isPaymentConfirmed()
                ? MembershipRegistration::PAYMENT_SUBMITTED
                : MembershipRegistration::PAYMENT_PENDING,
        ]);
    }

    public function storePaymentProof(UploadedFile $file): string
    {
        $draft = $this->get() ?? [];

        if (! empty($draft['payment_proof_temp_path'])) {
            Storage::disk('local')->delete($draft['payment_proof_temp_path']);
        }

        $path = $file->store('registration-drafts', 'local');

        $this->merge([
            'payment_proof_temp_path' => $path,
            'payment_confirmed_at' => now()->toIso8601String(),
        ]);

        return $path;
    }
}
