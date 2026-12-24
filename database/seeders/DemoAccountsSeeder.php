<?php

namespace Database\Seeders;

use App\Models\Trainer;
use App\Models\User;
use App\Services\TrainerAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@ibf.test'],
            [
                'name' => 'Admin IBF',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['super_admin']);
        $admin->refreshCodeFromRoles(force: true);

        if (class_exists(\Spatie\Permission\Models\Permission::class)) {
            $adminRole = \Spatie\Permission\Models\Role::findByName('super_admin');
            $adminRole->syncPermissions(\Spatie\Permission\Models\Permission::all());
        }

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@ibf.test'],
            [
                'name' => 'Owner IBF',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $owner->syncRoles(['owner']);
        $owner->refreshCodeFromRoles(force: true);

        $trainers = [
            ['name' => 'Coach Aisyah', 'specialty' => 'Strength Training', 'email' => 'pt1@ibf.test'],
            ['name' => 'Coach Ayu', 'specialty' => 'HIIT', 'email' => 'pt2@ibf.test'],
            ['name' => 'Coach Nadia', 'specialty' => 'Yoga & Mobility', 'email' => 'pt3@ibf.test'],
            ['name' => 'Coach Rina', 'specialty' => 'Functional Training', 'email' => 'pt4@ibf.test'],
            ['name' => 'Coach Salsa', 'specialty' => 'Cardio & Conditioning', 'email' => 'pt5@ibf.test'],
        ];

        $accountService = app(TrainerAccountService::class);

        foreach ($trainers as $data) {
            $trainer = Trainer::query()->updateOrCreate(
                ['name' => $data['name']],
                [
                    'specialty' => $data['specialty'],
                    'phone' => null,
                    'is_active' => true,
                ]
            );

            $accountService->syncAccount(
                $trainer,
                $data['email'],
                'password123',
                requirePasswordForNew: true
            );
        }
    }
}
