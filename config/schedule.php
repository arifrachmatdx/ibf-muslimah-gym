<?php

return [
    'days' => [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ],

    /*
    |--------------------------------------------------------------------------
    | Jendela isi feedback / progress PT
    |--------------------------------------------------------------------------
    | Setelah jam sesi selesai, PT masih punya waktu extra (menit) untuk
    | mengisi feedback atau progress. Lewat dari itu, member jatah PT
    | otomatis ditandai tidak hadir.
    */
    'feedback_grace_minutes' => 15,

    /*
    |--------------------------------------------------------------------------
    | Gym open hours
    |--------------------------------------------------------------------------
    | Jam operasional Gym standar (08:00–16:00), dibagi slot per jam.
    */
    'gym_hours' => [
        'open' => '08:00',
        'close' => '16:00',
        'slot_duration_minutes' => 60,
        'min_duration_minutes' => 30,
        'max_duration_minutes' => 240,
        'daily_capacity' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Workout weekly template (nama kelas wajib)
    |--------------------------------------------------------------------------
    | Grid IBF Workout Schedule: 07:00 / 08:00 / 09:00 / 15:30.
    | Durasi default 60 menit. Admin cukup assign PT + kuota per sesi.
    */
    'workout' => [
        'senin' => [
            ['time' => '07:00', 'class' => 'Kelas Sendi'],
            ['time' => '08:00', 'class' => 'Cardio Strength Conditioning (CSC)'],
            ['time' => '09:00', 'class' => 'Workout'],
            ['time' => '15:30', 'class' => 'Workout'],
        ],
        'selasa' => [
            ['time' => '08:00', 'class' => 'Workout'],
            ['time' => '09:00', 'class' => 'Workout Komun Ummisa'],
            ['time' => '15:30', 'class' => 'Workout'],
        ],
        'rabu' => [
            ['time' => '07:00', 'class' => 'Diastasis Recti (DR)'],
            ['time' => '08:00', 'class' => 'Circuit Training / Kelas Online', 'mode' => 'Online'],
            ['time' => '09:00', 'class' => 'Cardio Strength Conditioning (CSC)'],
            ['time' => '15:30', 'class' => 'Workout'],
        ],
        'kamis' => [
            ['time' => '08:00', 'class' => 'Workout'],
            ['time' => '09:00', 'class' => 'Workout Komun Ummisa'],
            ['time' => '15:30', 'class' => 'Workout'],
        ],
        'jumat' => [
            ['time' => '07:00', 'class' => 'Kelas Sendi'],
            ['time' => '08:00', 'class' => 'Workout Komun Thridio'],
            ['time' => '09:00', 'class' => 'Workout'],
            ['time' => '15:30', 'class' => 'Diastasis Recti (DR)'],
        ],
        'sabtu' => [
            ['time' => '07:00', 'class' => 'Workout'],
            ['time' => '08:00', 'class' => 'For Kidz / Kelas Online', 'mode' => 'Online'],
            ['time' => '15:30', 'class' => 'Workout'],
        ],
        'minggu' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy gym sample (tidak dipakai booking; diganti jam operasional)
    |--------------------------------------------------------------------------
    */
    'gym' => [],
];
