<?php

namespace Database\Seeders;

use App\Models\Trainer;
use Illuminate\Database\Seeder;

class TrainerSeeder extends Seeder
{
    public function run(): void
    {
        $trainers = [
            ['name' => 'Coach Aisyah', 'specialty' => 'Strength Training', 'phone' => null],
            ['name' => 'Coach Ayu', 'specialty' => 'HIIT', 'phone' => null],
            ['name' => 'Coach Nadia', 'specialty' => 'Yoga & Mobility', 'phone' => null],
            ['name' => 'Coach Rina', 'specialty' => 'Functional Training', 'phone' => null],
        ];

        foreach ($trainers as $trainer) {
            Trainer::query()->firstOrCreate(
                ['name' => $trainer['name']],
                [
                    'specialty' => $trainer['specialty'],
                    'phone' => $trainer['phone'],
                    'is_active' => true,
                ]
            );
        }
    }
}
