<?php

namespace App\Services;

use App\Models\MembershipRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class MemberAccountService
{
    public function completeRegistration(array $draft, string $password): User
    {
        if (empty($draft['payment_proof_temp_path'])) {
            throw new \RuntimeException('Bukti pembayaran belum diunggah.');
        }

        if (User::query()->where('email', $draft['email'])->exists()) {
            throw new \RuntimeException('Email sudah terdaftar. Silakan login.');
        }

        return DB::transaction(function () use ($draft, $password) {
            $proofPath = $this->persistPaymentProof($draft['payment_proof_temp_path']);

            $registration = MembershipRegistration::create([
                'type' => $draft['type'],
                'package_slug' => $draft['package_slug'],
                'package_name' => $draft['package_name'],
                'package_price' => $draft['package_price'],
                'with_pt' => (bool) ($draft['with_pt'] ?? false),
                'name' => $draft['name'],
                'first_name' => $draft['first_name'],
                'last_name' => $draft['last_name'],
                'email' => $draft['email'],
                'phone' => $draft['phone'],
                'birth_date' => $draft['birth_date'],
                'gender' => $draft['gender'],
                'age' => $draft['age'],
                'height_cm' => $draft['height_cm'],
                'weight_kg' => $draft['weight_kg'],
                'address' => $draft['address'],
                'city' => $draft['city'],
                'province' => $draft['province'],
                'postal_code' => $draft['postal_code'] ?? null,
                'need_for_exercise' => $draft['need_for_exercise'],
                'has_illness' => $draft['has_illness'],
                'illness_description' => $draft['illness_description'] ?? null,
                'under_doctor_supervision' => $draft['under_doctor_supervision'] ?? null,
                'has_injury' => $draft['has_injury'],
                'injury_description' => $draft['injury_description'] ?? null,
                'injury_recurrence' => $draft['injury_recurrence'] ?? null,
                'previous_sports' => $draft['previous_sports'] ?? null,
                'payment_status' => MembershipRegistration::PAYMENT_SUBMITTED,
                'payment_submitted_at' => now(),
                'payment_proof_path' => $proofPath,
                'status' => MembershipRegistration::STATUS_PENDING,
            ]);

            $user = new User([
                'name' => $draft['name'],
                'email' => $draft['email'],
                'password' => Hash::make($password),
            ]);
            $user->auto_code_role = 'member';
            $user->save();

            Role::findOrCreate('member');
            $user->assignRole('member');

            $registration->update([
                'user_id' => $user->id,
            ]);

            app(RealtimeNotifier::class)->notifyAdminsAndOwners(
                'Pendaftaran member baru',
                $user->name.' ('.$user->email.') menunggu verifikasi pembayaran.',
                'info'
            );

            return $user;
        });
    }

    public function verifyPayment(MembershipRegistration $registration): void
    {
        $registration->update([
            'payment_status' => MembershipRegistration::PAYMENT_VERIFIED,
            'payment_verified_at' => now(),
            'status' => MembershipRegistration::STATUS_APPROVED,
        ]);

        app(PackageChangeService::class)->ensureInitialPackage($registration->fresh());

        if ($registration->user) {
            app(RealtimeNotifier::class)->notify(
                $registration->user,
                'Pembayaran diverifikasi',
                'Keanggotaan Anda sudah aktif. Silakan lanjut pilih jadwal latihan.',
                'success'
            );
        }

        app(RealtimeNotifier::class)->notifyOwners(
            'Pembayaran member diverifikasi',
            ($registration->name ?: 'Member').' — '.$registration->package_name.' sudah lunas.',
            'success'
        );
    }

    private function persistPaymentProof(string $tempPath): string
    {
        if (! Storage::disk('local')->exists($tempPath)) {
            throw new \RuntimeException('File bukti pembayaran tidak ditemukan. Silakan unggah ulang.');
        }

        $filename = basename($tempPath);
        $permanentPath = 'payment-proofs/'.$filename;

        Storage::disk('public')->put(
            $permanentPath,
            Storage::disk('local')->get($tempPath)
        );

        Storage::disk('local')->delete($tempPath);

        return $permanentPath;
    }
}
