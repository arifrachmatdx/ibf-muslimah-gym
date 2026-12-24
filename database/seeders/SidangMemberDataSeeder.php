<?php

namespace Database\Seeders;

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\MemberPackage;
use App\Models\MemberProgressEntry;
use App\Models\MemberProgressProfile;
use App\Models\MemberScheduleBooking;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use App\Models\SessionFeedback;
use App\Models\Trainer;
use App\Models\User;
use App\Support\MembershipPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class SidangMemberDataSeeder extends Seeder
{
    private const PASSWORD = 'password123';

    /** @var list<Trainer> */
    private array $trainers = [];

    public function run(): void
    {
        Role::findOrCreate('member');

        $this->trainers = Trainer::query()->where('is_active', true)->orderBy('id')->get()->all();

        if ($this->trainers === []) {
            $this->command?->error('Tidak ada PT aktif. Jalankan DemoAccountsSeeder dulu.');

            return;
        }

        $this->purgePreviousMembers();
        $this->storeDummyProof('bukti-transfer-dummy.png');

        $verified = $this->seedVerifiedMembers();
        $this->seedSchedulesAndHistory($verified);
        $this->seedUnverifiedMembers();

        $this->command?->info('Data dummy sidang siap. Password semua member: '.self::PASSWORD);
        $this->command?->line('Terverifikasi: 6 member (paket gym + workout, riwayat ganti/tambah, latihan).');
        $this->command?->line('Menunggu verifikasi admin: 5 pendaftaran.');
    }

    /**
     * @return list<User>
     */
    private function seedVerifiedMembers(): array
    {
        $members = [];

        $members[] = $this->seedMember([
            'email' => 'aisyah@gmail.com',
            'first_name' => 'Aisyah',
            'last_name' => 'Rahman',
            'phone' => '081287654321',
            'birth_date' => '1998-04-12',
            'age' => 28,
            'height_cm' => 158,
            'weight_kg' => 54,
            'address' => 'Jl. Kemang Raya No. 27',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12730',
            'need_for_exercise' => 'Ingin rutin gym agar postur lebih baik dan berat badan terkontrol.',
            'previous_sports' => 'Senam lantai saat SMA',
            'registered_day' => 3,
            'initial' => ['type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => false],
            'change' => ['day' => 6, 'slug' => 'gym-monthly', 'with_pt' => false],
            'add' => ['day' => 8, 'type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false],
        ]);

        $members[] = $this->seedMember([
            'email' => 'fatimah@gmail.com',
            'first_name' => 'Fatimah',
            'last_name' => 'Azzahra',
            'phone' => '081312345678',
            'birth_date' => '1995-11-03',
            'age' => 30,
            'height_cm' => 162,
            'weight_kg' => 61,
            'address' => 'Jl. Radio Dalam Raya No. 8',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12140',
            'need_for_exercise' => 'Butuh program PT untuk membentuk otot dan menurunkan lemak perut.',
            'has_injury' => 'ya',
            'injury_description' => 'Pernah keseleo pergelangan kaki kiri tahun 2023.',
            'injury_recurrence' => 'tidak_kambuh',
            'previous_sports' => 'Lari pagi',
            'registered_day' => 2,
            'initial' => ['type' => 'gym', 'slug' => 'gym-monthly', 'with_pt' => false],
            'change' => ['day' => 7, 'slug' => 'gym-monthly-pt', 'with_pt' => false],
            'add' => ['day' => 9, 'type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false],
        ]);

        $members[] = $this->seedMember([
            'email' => 'khadijah@gmail.com',
            'first_name' => 'Khadijah',
            'last_name' => 'Putri',
            'phone' => '085721009988',
            'birth_date' => '2000-01-22',
            'age' => 26,
            'height_cm' => 155,
            'weight_kg' => 50,
            'address' => 'Jl. Bintaro Utama 3A No. 15',
            'city' => 'Tangerang Selatan',
            'postal_code' => '15221',
            'need_for_exercise' => 'Mau ikut kelas workout karena lebih terarah daripada latihan sendiri.',
            'previous_sports' => 'Yoga pemula',
            'registered_day' => 4,
            'initial' => ['type' => 'workout', 'slug' => 'workout-visit', 'with_pt' => false],
            'change' => ['day' => 5, 'slug' => 'workout-monthly', 'with_pt' => false],
            'add' => ['day' => 10, 'type' => 'gym', 'slug' => 'gym-monthly', 'with_pt' => false],
        ]);

        $members[] = $this->seedMember([
            'email' => 'maryam@gmail.com',
            'first_name' => 'Maryam',
            'last_name' => 'Hasan',
            'phone' => '082190887766',
            'birth_date' => '1992-07-18',
            'age' => 34,
            'height_cm' => 160,
            'weight_kg' => 58,
            'address' => 'Jl. Pondok Indah No. 42',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12310',
            'need_for_exercise' => 'Coba sesi PT sekali, lalu lanjut paket gym dan kelas workout.',
            'has_illness' => 'ya',
            'illness_description' => 'Asma ringan, jarang kambuh dan tidak sedang dalam pengawasan dokter rutin.',
            'under_doctor_supervision' => 'tidak',
            'previous_sports' => 'Renang',
            'registered_day' => 4,
            'initial' => ['type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => true],
            'change' => ['day' => 8, 'slug' => 'gym-monthly', 'with_pt' => false],
            'add' => ['day' => 11, 'type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false],
        ]);

        $members[] = $this->seedMember([
            'email' => 'hafsah@gmail.com',
            'first_name' => 'Hafsah',
            'last_name' => 'Nuraini',
            'phone' => '081577334455',
            'birth_date' => '1997-09-09',
            'age' => 28,
            'height_cm' => 165,
            'weight_kg' => 63,
            'address' => 'Jl. Margonda Raya No. 118',
            'city' => 'Depok',
            'postal_code' => '16424',
            'need_for_exercise' => 'Ingin program strength 1-on-1 dan tetap ikut kelas workout komunitas.',
            'previous_sports' => 'Badminton',
            'registered_day' => 1,
            'initial' => ['type' => 'gym', 'slug' => 'gym-monthly', 'with_pt' => false],
            'change' => ['day' => 5, 'slug' => 'gym-monthly-pt', 'with_pt' => false],
            'add' => ['day' => 12, 'type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false],
        ]);

        $members[] = $this->seedMember([
            'email' => 'zainab@gmail.com',
            'first_name' => 'Zainab',
            'last_name' => 'Malik',
            'phone' => '089612230045',
            'birth_date' => '1999-12-01',
            'age' => 26,
            'height_cm' => 157,
            'weight_kg' => 52,
            'address' => 'Jl. Raya Bogor Km. 24 No. 5',
            'city' => 'Jakarta Timur',
            'postal_code' => '13720',
            'need_for_exercise' => 'Fokus kelas workout dulu, kemudian menambah akses gym mandiri.',
            'previous_sports' => 'Pilates',
            'registered_day' => 2,
            'initial' => ['type' => 'workout', 'slug' => 'workout-visit', 'with_pt' => false],
            'change' => ['day' => 5, 'slug' => 'workout-monthly', 'with_pt' => false],
            'add' => ['day' => 6, 'type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => false],
            'second_change' => [
                'day' => 9,
                'type' => 'gym',
                'slug' => 'gym-monthly',
                'with_pt' => false,
            ],
        ]);

        return $members;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedMember(array $data): User
    {
        $name = $data['first_name'].' '.$data['last_name'];
        $registeredAt = $this->monthDay($data['registered_day'])->setTime(9, 15);
        $initial = $this->packageMeta($data['initial']['type'], $data['initial']['slug'], $data['initial']['with_pt']);

        $user = User::query()->updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $name,
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => $registeredAt,
            ]
        );
        $user->syncRoles(['member']);
        $user->refreshCodeFromRoles(force: false);
        $user->forceFill(['created_at' => $registeredAt, 'updated_at' => $registeredAt])->saveQuietly();

        $registration = MembershipRegistration::query()->updateOrCreate(
            ['email' => $data['email']],
            [
                'user_id' => $user->id,
                'type' => $initial['type'],
                'package_slug' => $initial['slug'],
                'package_name' => $initial['name'],
                'package_price' => $initial['price'],
                'with_pt' => $initial['with_pt'],
                'name' => $name,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'whatsapp' => $data['phone'],
                'birth_date' => $data['birth_date'],
                'gender' => 'perempuan',
                'age' => $data['age'],
                'height_cm' => $data['height_cm'],
                'weight_kg' => $data['weight_kg'],
                'address' => $data['address'],
                'city' => $data['city'],
                'province' => $data['city'] === 'Depok' ? 'Jawa Barat' : ($data['city'] === 'Tangerang Selatan' ? 'Banten' : 'DKI Jakarta'),
                'postal_code' => $data['postal_code'],
                'need_for_exercise' => $data['need_for_exercise'],
                'has_illness' => $data['has_illness'] ?? 'tidak',
                'illness_description' => $data['illness_description'] ?? null,
                'under_doctor_supervision' => $data['under_doctor_supervision'] ?? null,
                'has_injury' => $data['has_injury'] ?? 'tidak',
                'injury_description' => $data['injury_description'] ?? null,
                'injury_recurrence' => $data['injury_recurrence'] ?? null,
                'previous_sports' => $data['previous_sports'] ?? null,
                'status' => MembershipRegistration::STATUS_APPROVED,
                'payment_status' => MembershipRegistration::PAYMENT_VERIFIED,
                'payment_submitted_at' => $registeredAt->copy()->subHours(3),
                'payment_verified_at' => $registeredAt,
                'payment_proof_path' => $this->storeDummyProof('bukti-'.strtok($data['email'], '@').'.png'),
            ]
        );

        MemberPackage::query()->where('user_id', $user->id)->delete();
        MembershipPackageChange::query()->where('user_id', $user->id)->delete();

        $initialPackage = $this->createPackage($user, $registration, $initial, $registeredAt, MemberPackage::STATUS_ACTIVE);

        $currentByType = [
            $initial['type'] => $initialPackage,
        ];

        $change = $data['change'] ?? null;
        if (is_array($change) && empty($change['skip'])) {
            $changedAt = $this->monthDay($change['day'])->setTime(11, 20);
            $to = $this->packageMeta($initial['type'], $change['slug'], $change['with_pt']);
            $currentByType[$initial['type']] = $this->applyChange($user, $registration, $currentByType[$initial['type']], $to, $changedAt);
        }

        $add = $data['add'] ?? null;
        if (is_array($add)) {
            $addedAt = $this->monthDay($add['day'])->setTime(14, 5);
            $to = $this->packageMeta($add['type'], $add['slug'], $add['with_pt']);
            $currentByType[$add['type']] = $this->applyAdd($user, $registration, $to, $addedAt);
        }

        $secondChange = $data['second_change'] ?? null;
        if (is_array($secondChange)) {
            $changedAt = $this->monthDay($secondChange['day'])->setTime(10, 40);
            $to = $this->packageMeta($secondChange['type'], $secondChange['slug'], $secondChange['with_pt']);
            $from = $currentByType[$secondChange['type']];
            $currentByType[$secondChange['type']] = $this->applyChange($user, $registration, $from, $to, $changedAt);
        }

        $primary = collect($currentByType)->sortByDesc(fn (MemberPackage $package) => $package->starts_at)->first();
        if ($primary) {
            $registration->update([
                'type' => $primary->type,
                'package_slug' => $primary->package_slug,
                'package_name' => $primary->package_name,
                'package_price' => $primary->package_price,
                'with_pt' => $primary->with_pt,
            ]);
        }

        $this->command?->line("✓ {$name} <{$data['email']}>");

        return $user->fresh(['membershipRegistration', 'memberPackages']);
    }

    /**
     * @param  list<User>  $members
     */
    private function seedSchedulesAndHistory(array $members): void
    {
        $pastStart = now()->subDays(10)->startOfDay();
        $currentStart = now()->subDays(2)->startOfDay();

        $gymPast = $this->makeSchedule('gym', $pastStart, 'Jadwal Gym — pekan lalu');
        $gymNow = $this->makeSchedule('gym', $currentStart, 'Jadwal Gym — pekan ini');
        $workoutPast = $this->makeSchedule('workout', $pastStart, 'Jadwal Workout — pekan lalu');
        $workoutNow = $this->makeSchedule('workout', $currentStart, 'Jadwal Workout — pekan ini');

        $gymSessions = array_merge(
            $this->seedGymSessions($gymPast, $pastStart, true),
            $this->seedGymSessions($gymNow, $currentStart, false),
        );
        $workoutSessions = array_merge(
            $this->seedWorkoutSessions($workoutPast, $pastStart, true),
            $this->seedWorkoutSessions($workoutNow, $currentStart, false),
        );

        $byEmail = collect($members)->keyBy('email');

        $this->attachPtHistory($byEmail['fatimah@gmail.com'], $gymSessions, [
            ['offset' => 0, 'weight' => 61.0, 'squat' => '35 kg x 8', 'note' => 'Baseline: gerakan masih kaku di bagian lutut.'],
            ['offset' => 2, 'weight' => 60.4, 'squat' => '37.5 kg x 8', 'note' => 'Postur squat lebih stabil. Lanjutkan progres beban pelan.'],
            ['offset' => 3, 'weight' => 60.1, 'squat' => '40 kg x 6', 'note' => 'Performa naik. Jaga napas saat fase turun.'],
        ], true);

        $this->attachPtHistory($byEmail['hafsah@gmail.com'], $gymSessions, [
            ['offset' => 1, 'weight' => 63.0, 'squat' => '40 kg x 8', 'note' => 'Kekuatan dasar bagus. Fokus teknik hip hinge.'],
            ['offset' => 3, 'weight' => 62.5, 'squat' => '42.5 kg x 8', 'note' => 'Deadlift lebih rapi. Core sudah lebih aktif.'],
        ], true);

        $this->bookSessionWithFeedback(
            $byEmail['maryam@gmail.com'],
            $gymSessions[0],
            true,
            5,
            'Sesi per visit + PT. Member mengikuti instruksi dengan baik, siap naik ke paket bulanan.'
        );

        $this->bookOpenGym($byEmail['aisyah@gmail.com'], now()->subDays(7), '09:00:00', '10:00:00');
        $this->bookOpenGym($byEmail['aisyah@gmail.com'], now()->subDays(4), '08:00:00', '09:30:00');
        $this->bookOpenGym($byEmail['khadijah@gmail.com'], now()->subDays(5), '10:00:00', '11:00:00');
        $this->bookOpenGym($byEmail['zainab@gmail.com'], now()->subDays(6), '14:00:00', '15:00:00');
        $this->bookOpenGym($byEmail['maryam@gmail.com'], now()->subDays(3), '08:00:00', '09:00:00');

        $this->attachWorkoutHistory($byEmail['aisyah@gmail.com'], $workoutSessions, [0, 2, 4]);
        $this->attachWorkoutHistory($byEmail['fatimah@gmail.com'], $workoutSessions, [1, 3]);
        $this->attachWorkoutHistory($byEmail['khadijah@gmail.com'], $workoutSessions, [0, 1, 2, 5]);
        $this->attachWorkoutHistory($byEmail['maryam@gmail.com'], $workoutSessions, [2, 4]);
        $this->attachWorkoutHistory($byEmail['hafsah@gmail.com'], $workoutSessions, [1, 5]);
        $this->attachWorkoutHistory($byEmail['zainab@gmail.com'], $workoutSessions, [0, 3, 4]);

        $upcomingGym = collect($gymSessions)->first(fn (ClassScheduleSession $session) => $session->session_date->gte(now()->startOfDay()->addDay()));
        $upcomingWorkout = collect($workoutSessions)->first(fn (ClassScheduleSession $session) => $session->session_date->gte(now()->startOfDay()->addDay()));

        if ($upcomingGym) {
            $this->bookSession($byEmail['fatimah@gmail.com'], $upcomingGym, true);
            $this->bookSession($byEmail['hafsah@gmail.com'], $upcomingGym, true);
        }

        if ($upcomingWorkout) {
            $this->bookSession($byEmail['aisyah@gmail.com'], $upcomingWorkout, true);
            $this->bookSession($byEmail['zainab@gmail.com'], $upcomingWorkout, true);
        }
    }

    private function seedUnverifiedMembers(): void
    {
        $pending = [
            [
                'email' => 'nabila@gmail.com',
                'first_name' => 'Nabila',
                'last_name' => 'Fauziah',
                'phone' => '081398812233',
                'birth_date' => '2001-05-14',
                'age' => 25,
                'height_cm' => 156,
                'weight_kg' => 49,
                'address' => 'Jl. Tebet Barat Dalam IV No. 9',
                'city' => 'Jakarta Selatan',
                'postal_code' => '12810',
                'need_for_exercise' => 'Ingin coba gym sekali dulu sebelum ambil paket bulanan.',
                'package' => ['type' => 'gym', 'slug' => 'gym-visit', 'with_pt' => false],
                'hours_ago' => 6,
            ],
            [
                'email' => 'salsabila@gmail.com',
                'first_name' => 'Salsabila',
                'last_name' => 'Putri',
                'phone' => '082112209900',
                'birth_date' => '1996-08-27',
                'age' => 29,
                'height_cm' => 163,
                'weight_kg' => 57,
                'address' => 'Jl. Fatmawati No. 55',
                'city' => 'Jakarta Selatan',
                'postal_code' => '12420',
                'need_for_exercise' => 'Butuh akses gym sebulan untuk rutin latihan setelah jam kantor.',
                'package' => ['type' => 'gym', 'slug' => 'gym-monthly', 'with_pt' => false],
                'hours_ago' => 18,
            ],
            [
                'email' => 'amina@gmail.com',
                'first_name' => 'Amina',
                'last_name' => 'Syarif',
                'phone' => '085890044221',
                'birth_date' => '1994-02-08',
                'age' => 32,
                'height_cm' => 168,
                'weight_kg' => 66,
                'address' => 'Jl. Cinere Raya No. 21',
                'city' => 'Depok',
                'postal_code' => '16514',
                'need_for_exercise' => 'Mau didampingi PT karena baru mulai angkat beban.',
                'has_injury' => 'ya',
                'injury_description' => 'Nyeri pinggang bawah sesekali setelah duduk lama.',
                'injury_recurrence' => 'kambuh_bertahap',
                'package' => ['type' => 'gym', 'slug' => 'gym-monthly-pt', 'with_pt' => false],
                'hours_ago' => 30,
            ],
            [
                'email' => 'hana@gmail.com',
                'first_name' => 'Hana',
                'last_name' => 'Ramadhani',
                'phone' => '081277700123',
                'birth_date' => '2002-03-30',
                'age' => 24,
                'height_cm' => 154,
                'weight_kg' => 48,
                'address' => 'Jl. Palmerah Utara No. 3',
                'city' => 'Jakarta Barat',
                'postal_code' => '11480',
                'need_for_exercise' => 'Coba kelas workout per visit bersama teman.',
                'package' => ['type' => 'workout', 'slug' => 'workout-visit', 'with_pt' => false],
                'hours_ago' => 4,
            ],
            [
                'email' => 'laila@gmail.com',
                'first_name' => 'Laila',
                'last_name' => 'Kusuma',
                'phone' => '089533221178',
                'birth_date' => '1993-10-16',
                'age' => 32,
                'height_cm' => 161,
                'weight_kg' => 59,
                'address' => 'Jl. Ciledug Raya No. 88',
                'city' => 'Tangerang',
                'postal_code' => '15151',
                'need_for_exercise' => 'Ingin kelas workout bulanan untuk konsistensi dan komunitas.',
                'previous_sports' => 'Senam aerobik',
                'package' => ['type' => 'workout', 'slug' => 'workout-monthly', 'with_pt' => false],
                'hours_ago' => 50,
            ],
        ];

        foreach ($pending as $data) {
            $submittedAt = now()->subHours($data['hours_ago']);
            $name = $data['first_name'].' '.$data['last_name'];
            $meta = $this->packageMeta($data['package']['type'], $data['package']['slug'], $data['package']['with_pt']);

            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $name,
                    'password' => Hash::make(self::PASSWORD),
                    'email_verified_at' => $submittedAt,
                ]
            );
            $user->syncRoles(['member']);
            $user->refreshCodeFromRoles(force: false);

            MembershipRegistration::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'user_id' => $user->id,
                    'type' => $meta['type'],
                    'package_slug' => $meta['slug'],
                    'package_name' => $meta['name'],
                    'package_price' => $meta['price'],
                    'with_pt' => $meta['with_pt'],
                    'name' => $name,
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'phone' => $data['phone'],
                    'whatsapp' => $data['phone'],
                    'birth_date' => $data['birth_date'],
                    'gender' => 'perempuan',
                    'age' => $data['age'],
                    'height_cm' => $data['height_cm'],
                    'weight_kg' => $data['weight_kg'],
                    'address' => $data['address'],
                    'city' => $data['city'],
                    'province' => match ($data['city']) {
                        'Depok' => 'Jawa Barat',
                        'Tangerang', 'Tangerang Selatan' => 'Banten',
                        default => 'DKI Jakarta',
                    },
                    'postal_code' => $data['postal_code'],
                    'need_for_exercise' => $data['need_for_exercise'],
                    'has_illness' => 'tidak',
                    'has_injury' => $data['has_injury'] ?? 'tidak',
                    'injury_description' => $data['injury_description'] ?? null,
                    'injury_recurrence' => $data['injury_recurrence'] ?? null,
                    'previous_sports' => $data['previous_sports'] ?? null,
                    'status' => MembershipRegistration::STATUS_PENDING,
                    'payment_status' => MembershipRegistration::PAYMENT_SUBMITTED,
                    'payment_submitted_at' => $submittedAt,
                    'payment_verified_at' => null,
                    'payment_proof_path' => $this->storeDummyProof('bukti-'.strtok($data['email'], '@').'.png'),
                ]
            );

            $this->command?->line("○ {$name} <{$data['email']}> [menunggu verifikasi] {$meta['label']}");
        }
    }

    /**
     * @return array{type: string, slug: string, name: string, price: int, with_pt: bool, label: string}
     */
    private function packageMeta(string $type, string $slug, bool $withPt): array
    {
        $package = MembershipPackage::find($type, $slug);

        if (! $package) {
            throw new \RuntimeException("Paket tidak ditemukan: {$type}/{$slug}");
        }

        $withPt = $withPt && MembershipPackage::allowsPtAddon($package);

        return [
            'type' => $type,
            'slug' => $slug,
            'name' => MembershipPackage::displayName($package, $withPt),
            'price' => MembershipPackage::resolvePrice($package, $withPt),
            'with_pt' => $withPt,
            'label' => (MembershipPackage::types()[$type]['short_label'] ?? $type).' — '.MembershipPackage::displayName($package, $withPt),
        ];
    }

    /**
     * @param  array{type: string, slug: string, name: string, price: int, with_pt: bool}  $meta
     */
    private function createPackage(
        User $user,
        MembershipRegistration $registration,
        array $meta,
        Carbon $startsAt,
        string $status,
        ?Carbon $endsAt = null,
    ): MemberPackage {
        return MemberPackage::query()->create([
            'user_id' => $user->id,
            'membership_registration_id' => $registration->id,
            'type' => $meta['type'],
            'package_slug' => $meta['slug'],
            'package_name' => $meta['name'],
            'package_price' => $meta['price'],
            'with_pt' => $meta['with_pt'],
            'status' => $status,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt ?? ($status === MemberPackage::STATUS_ACTIVE
                ? MembershipPackage::resolveEndsAt($meta['slug'], $startsAt)
                : $startsAt),
        ]);
    }

    /**
     * @param  array{type: string, slug: string, name: string, price: int, with_pt: bool}  $to
     */
    private function applyChange(
        User $user,
        MembershipRegistration $registration,
        MemberPackage $from,
        array $to,
        Carbon $at,
    ): MemberPackage {
        $from->update([
            'status' => MemberPackage::STATUS_REPLACED,
            'ends_at' => $at,
        ]);

        $new = $this->createPackage($user, $registration, $to, $at, MemberPackage::STATUS_ACTIVE);

        $this->createPackageChange(
            $user,
            $registration,
            MembershipPackageChange::REQUEST_CHANGE,
            $from,
            $to,
            $at,
            $new->id
        );

        return $new;
    }

    /**
     * @param  array{type: string, slug: string, name: string, price: int, with_pt: bool}  $to
     */
    private function applyAdd(
        User $user,
        MembershipRegistration $registration,
        array $to,
        Carbon $at,
    ): MemberPackage {
        $new = $this->createPackage($user, $registration, $to, $at, MemberPackage::STATUS_ACTIVE);

        $this->createPackageChange(
            $user,
            $registration,
            MembershipPackageChange::REQUEST_ADD,
            null,
            $to,
            $at,
            $new->id
        );

        return $new;
    }

    /**
     * @param  array{type: string, slug: string, name: string, price: int, with_pt: bool}  $to
     */
    private function createPackageChange(
        User $user,
        MembershipRegistration $registration,
        string $requestType,
        ?MemberPackage $from,
        array $to,
        Carbon $at,
        int $targetId,
    ): void {
        $verifiedAt = $at->copy()->addHours(2);

        $change = MembershipPackageChange::query()->create([
            'membership_registration_id' => $registration->id,
            'user_id' => $user->id,
            'request_type' => $requestType,
            'target_member_package_id' => $requestType === MembershipPackageChange::REQUEST_CHANGE ? $from?->id : $targetId,
            'from_type' => $from?->type,
            'from_package_slug' => $from?->package_slug,
            'from_package_name' => $from?->package_name,
            'from_package_price' => $from?->package_price,
            'from_with_pt' => $from?->with_pt,
            'to_type' => $to['type'],
            'to_package_slug' => $to['slug'],
            'to_package_name' => $to['name'],
            'to_package_price' => $to['price'],
            'to_with_pt' => $to['with_pt'],
            'status' => MembershipPackageChange::STATUS_APPROVED,
            'payment_status' => MembershipPackageChange::PAYMENT_VERIFIED,
            'payment_proof_path' => $this->storeDummyProof('bukti-ganti-'.$user->id.'-'.$at->format('Ymd').'.png'),
            'payment_submitted_at' => $at,
            'payment_verified_at' => $verifiedAt,
        ]);

        $change->forceFill([
            'created_at' => $at,
            'updated_at' => $verifiedAt,
        ])->saveQuietly();
    }

    private function makeSchedule(string $type, Carbon $start, string $title): ClassSchedule
    {
        $end = ClassSchedule::periodEndOf($start);

        return ClassSchedule::query()->updateOrCreate(
            [
                'type' => $type,
                'week_start_date' => $start->toDateString(),
                'title' => $title,
            ],
            [
                'week_end_date' => $end->toDateString(),
                'package_slug' => 'all',
                'package_name' => 'Semua Paket',
                'default_capacity' => 15,
                'is_published' => true,
                'notes' => 'Jadwal dummy untuk persiapan sidang.',
            ]
        );
    }

    /**
     * @return list<ClassScheduleSession>
     */
    private function seedGymSessions(ClassSchedule $schedule, Carbon $periodStart, bool $forceCompleted): array
    {
        $slots = [
            [0, '09:00:00', '10:00:00', 'Strength Training'],
            [2, '10:00:00', '11:00:00', 'Full Body'],
            [4, '08:00:00', '09:00:00', 'Lower Body'],
            [5, '14:00:00', '15:00:00', 'Upper Body'],
        ];

        $sessions = [];
        foreach ($slots as $index => $slot) {
            $sessions[] = $this->upsertSession(
                $schedule,
                $periodStart->copy()->addDays($slot[0]),
                $slot[1],
                $slot[2],
                $slot[3],
                $this->trainer($index)->id,
                $forceCompleted
            );
        }

        return $sessions;
    }

    /**
     * @return list<ClassScheduleSession>
     */
    private function seedWorkoutSessions(ClassSchedule $schedule, Carbon $periodStart, bool $forceCompleted): array
    {
        $template = [
            [0, '09:00:00', '10:00:00', 'Workout'],
            [1, '09:00:00', '10:00:00', 'Workout Komun Ummisa'],
            [2, '09:00:00', '10:00:00', 'Cardio Strength Conditioning (CSC)'],
            [4, '08:00:00', '09:00:00', 'Workout'],
            [5, '15:30:00', '16:30:00', 'Workout'],
        ];

        $sessions = [];
        foreach ($template as $index => $slot) {
            $sessions[] = $this->upsertSession(
                $schedule,
                $periodStart->copy()->addDays($slot[0]),
                $slot[1],
                $slot[2],
                $slot[3],
                $this->trainer($index + 1)->id,
                $forceCompleted
            );
        }

        return $sessions;
    }

    private function upsertSession(
        ClassSchedule $schedule,
        Carbon $date,
        string $start,
        string $end,
        string $className,
        int $trainerId,
        bool $forceCompleted,
    ): ClassScheduleSession {
        $startsAt = $date->copy()->setTimeFromTimeString($start);
        $endsAt = $date->copy()->setTimeFromTimeString($end);
        $status = ClassScheduleSession::WORKOUT_SCHEDULED;

        if ($forceCompleted || $endsAt->lte(now())) {
            $status = ClassScheduleSession::WORKOUT_COMPLETED;
        } elseif ($startsAt->lte(now())) {
            $status = ClassScheduleSession::WORKOUT_IN_PROGRESS;
        }

        return ClassScheduleSession::query()->updateOrCreate(
            [
                'class_schedule_id' => $schedule->id,
                'session_date' => $date->toDateString(),
                'start_time' => $start,
                'class_name' => $className,
            ],
            [
                'day_of_week' => (int) $date->dayOfWeekIso,
                'end_time' => $end,
                'trainer_id' => $trainerId,
                'capacity' => 15,
                'notes' => null,
                'workout_status' => $status,
                'workout_started_at' => in_array($status, [
                    ClassScheduleSession::WORKOUT_IN_PROGRESS,
                    ClassScheduleSession::WORKOUT_COMPLETED,
                ], true) ? $startsAt : null,
                'workout_ended_at' => $status === ClassScheduleSession::WORKOUT_COMPLETED ? $endsAt : null,
            ]
        );
    }

    /**
     * @param  list<ClassScheduleSession>  $sessions
     * @param  list<array{offset: int, weight: float, squat: string, note: string}>  $entries
     */
    private function attachPtHistory(User $member, array $sessions, array $entries, bool $withProgress): void
    {
        $trainer = $this->trainer(0);
        $registration = $member->membershipRegistration;

        if ($withProgress && $registration) {
            MemberProgressProfile::query()->updateOrCreate(
                ['user_id' => $member->id],
                [
                    'membership_registration_id' => $registration->id,
                    'baseline_weight_kg' => $entries[0]['weight'] ?? $registration->weight_kg,
                    'baseline_note' => 'Baseline awal program PT.',
                    'baseline_updated_by_trainer_id' => $trainer->id,
                    'baseline_updated_at' => now()->subDays(8),
                ]
            );
        }

        $completed = collect($sessions)
            ->filter(fn (ClassScheduleSession $session) => $session->isWorkoutCompleted())
            ->values();

        foreach ($entries as $index => $entry) {
            $session = $completed->get($entry['offset']) ?? $completed->get($index);
            if (! $session) {
                continue;
            }

            $booking = $this->bookSessionWithFeedback(
                $member,
                $session,
                true,
                $index === 0 ? 4 : 5,
                $entry['note']
            );

            if ($withProgress) {
                MemberProgressEntry::query()->updateOrCreate(
                    ['member_schedule_booking_id' => $booking->id],
                    [
                        'user_id' => $member->id,
                        'trainer_id' => $session->trainer_id,
                        'class_schedule_session_id' => $session->id,
                        'metrics' => [
                            ['label' => 'Berat badan', 'value' => number_format($entry['weight'], 1, ',', '.').' kg'],
                            ['label' => 'Squat', 'value' => $entry['squat']],
                            ['label' => 'Deadlift', 'value' => $index === 0 ? '40 kg x 6' : '45 kg x 6'],
                        ],
                        'note' => $entry['note'],
                        'submitted_at' => $session->workout_ended_at ?? $session->endsAt(),
                    ]
                );
            }
        }
    }

    /**
     * @param  list<ClassScheduleSession>  $sessions
     * @param  list<int>  $indexes
     */
    private function attachWorkoutHistory(User $member, array $sessions, array $indexes): void
    {
        $notes = [
            'Member aktif mengikuti instruksi. Tempo gerakan sudah lebih rapi.',
            'Cardio cukup baik. Jaga hidrasi dan pemanasan sendi.',
            'Konsisten hadir. Koordinasi gerakan kelas membaik.',
            'Perlu sedikit istirahat di set terakhir, overall bagus.',
        ];

        foreach ($indexes as $i => $index) {
            $session = $sessions[$index] ?? null;
            if (! $session) {
                continue;
            }

            if ($session->isWorkoutCompleted()) {
                $this->bookSessionWithFeedback($member, $session, true, 4 + ($i % 2), $notes[$i % count($notes)]);
            } else {
                $this->bookSession($member, $session, true);
            }
        }
    }

    private function bookSessionWithFeedback(
        User $member,
        ClassScheduleSession $session,
        bool $usesPtQuota,
        int $rating,
        string $body,
    ): MemberScheduleBooking {
        $booking = $this->bookSession($member, $session, $usesPtQuota);

        if ($session->isWorkoutCompleted() && $session->trainer_id) {
            SessionFeedback::query()->updateOrCreate(
                ['member_schedule_booking_id' => $booking->id],
                [
                    'trainer_id' => $session->trainer_id,
                    'user_id' => $member->id,
                    'class_schedule_session_id' => $session->id,
                    'rating' => $rating,
                    'body' => $body,
                    'submitted_at' => $session->workout_ended_at ?? $session->endsAt(),
                ]
            );
        }

        return $booking;
    }

    private function bookSession(User $member, ClassScheduleSession $session, bool $usesPtQuota): MemberScheduleBooking
    {
        $bookedAt = $session->startsAt()->copy()->subHours(18);

        return MemberScheduleBooking::query()->updateOrCreate(
            [
                'user_id' => $member->id,
                'class_schedule_session_id' => $session->id,
            ],
            [
                'booking_kind' => MemberScheduleBooking::KIND_SESSION,
                'status' => MemberScheduleBooking::STATUS_BOOKED,
                'uses_pt_quota' => $usesPtQuota,
                'selected_trainer_id' => $session->trainer_id,
                'booked_at' => $bookedAt,
                'cancelled_at' => null,
            ]
        );
    }

    private function bookOpenGym(User $member, Carbon $date, string $start, string $end): MemberScheduleBooking
    {
        $day = $date->copy()->startOfDay();

        return MemberScheduleBooking::query()->updateOrCreate(
            [
                'user_id' => $member->id,
                'booking_kind' => MemberScheduleBooking::KIND_OPEN_GYM,
                'open_date' => $day->toDateString(),
                'open_start_time' => $start,
            ],
            [
                'class_schedule_session_id' => null,
                'open_end_time' => $end,
                'status' => MemberScheduleBooking::STATUS_BOOKED,
                'uses_pt_quota' => false,
                'selected_trainer_id' => null,
                'booked_at' => $day->copy()->subDay()->setTime(20, 15),
            ]
        );
    }

    private function trainer(int $index): Trainer
    {
        return $this->trainers[$index % count($this->trainers)];
    }

    private function monthDay(int $day): Carbon
    {
        $date = now()->startOfMonth()->addDays(max(0, $day - 1));

        if ($date->gt(now())) {
            return now()->subDays(2)->setTime(9, 0);
        }

        return $date;
    }

    private function purgePreviousMembers(): void
    {
        $emails = [
            'aisyah.rahman.ibf@gmail.com',
            'fatimah.azzahra.ibf@gmail.com',
            'khadijah.putri.ibf@gmail.com',
            'maryam.hasan.ibf@gmail.com',
            'hafsah.nuraini.ibf@gmail.com',
            'zainab.malik.ibf@gmail.com',
            'nabila.fauziah.ibf@gmail.com',
            'salsabila.putri.ibf@gmail.com',
            'amina.syarif.ibf@gmail.com',
            'hana.ramadhani.ibf@gmail.com',
            'laila.kusuma.ibf@gmail.com',
            'aisyah@gmail.com',
            'fatimah@gmail.com',
            'khadijah@gmail.com',
            'maryam@gmail.com',
            'hafsah@gmail.com',
            'zainab@gmail.com',
            'nabila@gmail.com',
            'salsabila@gmail.com',
            'amina@gmail.com',
            'hana@gmail.com',
            'laila@gmail.com',
        ];

        $userIds = User::query()
            ->role('member')
            ->pluck('id')
            ->merge(User::query()->whereIn('email', $emails)->pluck('id'))
            ->unique()
            ->values();

        if ($userIds->isEmpty()) {
            MembershipRegistration::query()->whereIn('email', $emails)->delete();

            return;
        }

        SessionFeedback::query()->whereIn('user_id', $userIds)->delete();
        MemberProgressEntry::query()->whereIn('user_id', $userIds)->delete();
        MemberProgressProfile::query()->whereIn('user_id', $userIds)->delete();
        MemberScheduleBooking::query()->whereIn('user_id', $userIds)->delete();
        MembershipPackageChange::query()->whereIn('user_id', $userIds)->delete();
        MemberPackage::query()->whereIn('user_id', $userIds)->delete();
        MembershipRegistration::query()
            ->where(function ($query) use ($userIds, $emails): void {
                $query->whereIn('user_id', $userIds)
                    ->orWhereIn('email', $emails);
            })
            ->delete();
        User::query()->whereIn('id', $userIds)->delete();
    }

    private function storeDummyProof(string $filename): string
    {
        $path = 'payment-proofs/'.$filename;

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FABJADveKwQ+2AAAAAElFTkSuQmCC'
            ));
        }

        return $path;
    }
}
