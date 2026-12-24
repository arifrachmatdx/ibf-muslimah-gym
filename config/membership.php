<?php

return [
    'types' => [
        'gym' => [
            'label' => 'IBF Muslimah Gym',
            'short_label' => 'Gym',
            'description' => 'Tiga pilihan paket: per visit, per bulan, atau per bulan dengan personal trainer (PT).',
            'icon' => 'fa-solid fa-dumbbell',
        ],
        'workout' => [
            'label' => 'IBF Workout',
            'short_label' => 'Workout',
            'description' => 'Dua pilihan paket: per visit atau per bulan untuk kelas IBF Workout.',
            'icon' => 'fa-solid fa-person-running',
        ],
    ],

    'addons' => [
        'gym_pt_visit' => [
            'label' => 'Personal Trainer (PT)',
            'description' => 'Tambah 1 sesi personal trainer pada kunjungan Anda.',
            'price' => 80000,
        ],
    ],

    'packages' => [
        'gym' => [
            [
                'slug' => 'gym-visit',
                'name' => 'Per Visit',
                'price' => 35000,
                'period' => 'per visit',
                'popular' => false,
                'allows_pt_addon' => true,
                'features' => [
                    ['text' => '1× akses gym per visit', 'included' => true],
                    ['text' => 'Fasilitas gym eksklusif wanita', 'included' => true],
                    ['text' => 'Opsional tambah PT (+Rp 80.000)', 'included' => true],
                ],
            ],
            [
                'slug' => 'gym-monthly',
                'name' => 'Per Bulan',
                'price' => 249000,
                'period' => 'per bulan',
                'popular' => true,
                'features' => [
                    ['text' => 'Akses gym 1 bulan', 'included' => true],
                    ['text' => 'Fasilitas gym eksklusif wanita', 'included' => true],
                    ['text' => 'Biaya pendaftaran member Rp 100.000', 'included' => true],
                ],
            ],
            [
                'slug' => 'gym-monthly-pt',
                'name' => 'Per Bulan + PT',
                'subtitle' => '8× sesi PT / bulan',
                'price' => 800000,
                'period' => 'per bulan',
                'popular' => false,
                'features' => [
                    ['text' => 'Akses gym 1 bulan', 'included' => true],
                    ['text' => '8× sesi personal trainer', 'included' => true],
                    ['text' => 'Program latihan 1-on-1', 'included' => true],
                    ['text' => 'Biaya pendaftaran member Rp 100.000', 'included' => true],
                ],
            ],
        ],
        'workout' => [
            [
                'slug' => 'workout-visit',
                'name' => 'Per Visit',
                'price' => 100000,
                'period' => 'per visit',
                'popular' => false,
                'features' => [
                    ['text' => '1× pertemuan kelas Workout', 'included' => true],
                    ['text' => 'Tanpa biaya pendaftaran member', 'included' => true],
                    ['text' => 'Akses kelas reguler sesuai jadwal', 'included' => true],
                ],
            ],
            [
                'slug' => 'workout-monthly',
                'name' => 'Per Bulan',
                'subtitle' => 'Tanpa batas pertemuan',
                'price' => 599000,
                'period' => 'per bulan',
                'popular' => true,
                'features' => [
                    ['text' => 'Pertemuan tanpa batas sebulan', 'included' => true],
                    ['text' => 'Berlaku kelas Workout & DR', 'included' => true],
                    ['text' => 'Biaya pendaftaran member Rp 50.000', 'included' => true],
                ],
            ],
        ],
    ],
];
