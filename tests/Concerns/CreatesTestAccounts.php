<?php

namespace Tests\Concerns;

use App\Models\MembershipRegistration;
use App\Models\User;
use Database\Seeders\RoleSeeder;

trait CreatesTestAccounts
{
    protected function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    protected function makeMemberUser(array $registrationOverrides = []): User
    {
        $this->seedRoles();

        $user = User::factory()->create([
            'name' => 'Member Test',
            'email' => 'member@example.com',
            'code' => \App\Support\CodeGenerator::next(User::class, null, 'MEM'),
        ]);
        $user->assignRole('member');

        MembershipRegistration::query()->create(array_merge([
            'user_id' => $user->id,
            'type' => 'gym',
            'package_slug' => 'gym-monthly',
            'package_name' => 'Per Bulan',
            'package_price' => 249000,
            'with_pt' => false,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '081234567890',
            'status' => MembershipRegistration::STATUS_APPROVED,
            'payment_status' => MembershipRegistration::PAYMENT_VERIFIED,
            'payment_verified_at' => now(),
        ], $registrationOverrides));

        return $user->fresh();
    }

    protected function makeAdminUser(): User
    {
        $this->seedRoles();

        $user = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'code' => \App\Support\CodeGenerator::next(User::class, null, 'ADM'),
        ]);
        $user->assignRole('super_admin');

        return $user;
    }
}
