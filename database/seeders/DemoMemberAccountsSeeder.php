<?php

namespace Database\Seeders;

use App\Models\MemberPackage;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use App\Models\User;
use App\Services\PackageChangeService;
use App\Support\CodeGenerator;
use App\Support\MembershipPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoMemberAccountsSeeder extends Seeder
{
    /**
     * 10 akun member demo: 6 terverifikasi + 4 belum terverifikasi.
     *
     * @return list<array{
     *     email: string,
     *     type: string,
     *     slug: string,
     *     with_pt: bool,
     *     verified: bool
     * }>
     */
    private function accounts(): array
    {
        return [
            // Terverifikasi
            ['email' => 'pervisit@gmail.com', 'type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => false, 'verified' => true],
            ['email' => 'pervisitpt@gmail.com', 'type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => true, 'verified' => true],
            ['email' => 'perbulan@gmail.com', 'type' => 'gym', 'slug' => 'gym-monthly', 'with_pt' => false, 'verified' => true],
            ['email' => 'perbulanpt@gmail.com', 'type' => 'gym', 'slug' => 'gym-monthly-pt', 'with_pt' => false, 'verified' => true],
            ['email' => 'workoutvisit@gmail.com', 'type' => 'workout', 'slug' => 'workout-visit', 'with_pt' => false, 'verified' => true],
            ['email' => 'workoutbulan@gmail.com', 'type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false, 'verified' => true],

            // Belum terverifikasi
            ['email' => 'calonpervisit@gmail.com', 'type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => false, 'verified' => false],
            ['email' => 'calonperbulan@gmail.com', 'type' => 'gym', 'slug' => 'gym-monthly', 'with_pt' => false, 'verified' => false],
            ['email' => 'calonperbulanpt@gmail.com', 'type' => 'gym', 'slug' => 'gym-monthly-pt', 'with_pt' => false, 'verified' => false],
            ['email' => 'calonworkout@gmail.com', 'type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false, 'verified' => false],
        ];
    }

    public function run(): void
    {
        Role::findOrCreate('member');

        $this->deletePreviousMembers();

        $packageService = app(PackageChangeService::class);
        $password = 'password123';

        foreach ($this->accounts() as $index => $account) {
            $this->seedAccount($packageService, $account, $password, $index + 1);
        }

        $this->command?->info('10 akun member demo siap. Password semua akun: '.$password);
    }

    private function deletePreviousMembers(): void
    {
        $demoEmails = collect($this->accounts())->pluck('email')
            ->merge([
                // Format lama
                'member.gym.visit@ibf.test',
                'member.gym.visit.pt@ibf.test',
                'member.gym.monthly@ibf.test',
                'member.gym.monthly.pt@ibf.test',
                'member.workout.visit@ibf.test',
                'member.workout.monthly@ibf.test',
                'member.gym.visit.pending@ibf.test',
                'member.gym.visit.pt.pending@ibf.test',
                'member.gym.monthly.pending@ibf.test',
                'member.gym.monthly.pt.pending@ibf.test',
                'member.workout.visit.pending@ibf.test',
                'member.workout.monthly.pending@ibf.test',
                'gym.visit@ibf.test',
                'gym.visit.pt@ibf.test',
                'gym.monthly@ibf.test',
                'gym.monthly.pt@ibf.test',
                'workout.visit@ibf.test',
                'workout.monthly@ibf.test',
                'p.gym.visit@ibf.test',
                'p.gym.visit.pt@ibf.test',
                'p.gym.monthly@ibf.test',
                'p.gym.monthly.pt@ibf.test',
                'p.workout.visit@ibf.test',
                'p.workout.monthly@ibf.test',
            ])
            ->unique()
            ->values()
            ->all();

        $userIds = User::query()
            ->role('member')
            ->pluck('id')
            ->merge(User::query()->whereIn('email', $demoEmails)->pluck('id'))
            ->unique()
            ->values();

        if ($userIds->isNotEmpty()) {
            MemberPackage::query()->whereIn('user_id', $userIds)->delete();
            MembershipPackageChange::query()->whereIn('user_id', $userIds)->delete();
            MembershipRegistration::query()->whereIn('user_id', $userIds)->delete();
            User::query()->whereIn('id', $userIds)->delete();
        }

        // Hapus juga pendaftaran demo/orphan dengan email lama.
        MembershipRegistration::query()
            ->whereIn('email', $demoEmails)
            ->orWhere('email', 'like', '%@ibf.test')
            ->delete();

        $this->command?->warn('Data member sebelumnya dihapus.');
    }

    /**
     * @param  array{
     *     email: string,
     *     type: string,
     *     slug: string,
     *     with_pt: bool,
     *     verified: bool
     * }  $account
     */
    private function seedAccount(
        PackageChangeService $packageService,
        array $account,
        string $password,
        int $index,
    ): void {
        $type = $account['type'];
        $slug = $account['slug'];
        $withPt = $account['with_pt'];
        $verified = $account['verified'];
        $email = $account['email'];

        $package = MembershipPackage::find($type, $slug);

        if (! $package) {
            $this->command?->error("Paket tidak ditemukan: {$type}/{$slug}");

            return;
        }

        $displayName = MembershipPackage::displayName($package, $withPt);
        $typeLabel = MembershipPackage::types()[$type]['short_label'] ?? $type;
        $name = ($verified ? 'Member' : 'Calon')." {$typeLabel} {$package['name']}".($withPt ? ' + PT' : '');
        $price = MembershipPackage::resolvePrice($package, $withPt);

        $user = User::query()->create([
            'email' => $email,
            'name' => $name,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'code' => CodeGenerator::next(User::class, now(), 'MEM'),
        ]);

        $user->syncRoles(['member']);
        $user->refreshCodeFromRoles(force: false);

        $registration = MembershipRegistration::query()->create([
            'user_id' => $user->id,
            'email' => $email,
            'type' => $type,
            'package_slug' => $slug,
            'package_name' => $package['name'],
            'package_price' => $price,
            'with_pt' => $withPt,
            'name' => $name,
            'first_name' => $verified ? 'Member' : 'Calon',
            'last_name' => $typeLabel,
            'phone' => sprintf('08123%07d', $index),
            'birth_date' => now()->subYears(25)->toDateString(),
            'gender' => 'female',
            'age' => 25,
            'height_cm' => 160,
            'weight_kg' => 55,
            'address' => 'Jl. Demo Member No. '.$index,
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'postal_code' => '12345',
            'need_for_exercise' => 'Demo akun untuk paket '.$displayName,
            'has_illness' => false,
            'has_injury' => false,
            'status' => $verified
                ? MembershipRegistration::STATUS_APPROVED
                : MembershipRegistration::STATUS_PENDING,
            'payment_status' => $verified
                ? MembershipRegistration::PAYMENT_VERIFIED
                : MembershipRegistration::PAYMENT_SUBMITTED,
            'payment_submitted_at' => $verified ? now()->subDay() : now()->subHour(),
            'payment_verified_at' => $verified ? now()->subDay() : null,
        ]);

        if (! $verified) {
            $this->command?->line("○ {$email} → {$typeLabel} / {$displayName} [pending]");

            return;
        }

        $packageService->ensureInitialPackage($registration->fresh());

        $this->command?->line("✓ {$email} → {$typeLabel} / {$displayName}");
    }
}
