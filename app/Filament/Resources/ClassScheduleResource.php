<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Components\AutoCodeInput;
use App\Filament\Resources\ClassScheduleResource\Pages;
use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\Trainer;
use App\Support\MembershipPackage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class ClassScheduleResource extends Resource
{
    protected static ?string $model = ClassSchedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Atur Jadwal Kelas';

    protected static ?string $modelLabel = 'Jadwal Kelas';

    protected static ?string $pluralModelLabel = 'Jadwal Kelas';

    protected static ?string $navigationGroup = 'Jadwal & Latihan';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Wizard::make([
                    Forms\Components\Wizard\Step::make('Program & Periode')
                        ->description('Pilih program dan tanggal mulai (otomatis 7 hari)')
                        ->icon('heroicon-o-cube')
                        ->schema([
                            AutoCodeInput::make('SCH'),
                            Forms\Components\Select::make('type')
                                ->label('Program')
                                ->options(function (?string $operation, $livewire): array {
                                    $lifecycle = app(\App\Services\ClassScheduleLifecycleService::class);

                                    // Edit: tampilkan semua, tapi field dikunci.
                                    if ($operation === 'edit' || (is_object($livewire) && isset($livewire->record))) {
                                        return collect(MembershipPackage::types())->mapWithKeys(
                                            fn (array $config, string $key) => [$key => $config['label']]
                                        )->all();
                                    }

                                    return $lifecycle->creatableTypeOptions();
                                })
                                ->required()
                                ->live()
                                ->disabled(fn (?string $operation): bool => $operation === 'edit')
                                ->dehydrated()
                                ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                    $set('package_slug', 'all');
                                    $set('package_name', 'Semua Paket');

                                    if ($state && $get('week_start_date')) {
                                        $start = ClassSchedule::periodStartOf($get('week_start_date'));
                                        $end = ClassSchedule::periodEndOf($start);
                                        $typeLabel = MembershipPackage::types()[$state]['short_label'] ?? $state;
                                        $set('title', self::buildWeekTitle($start, $end, $typeLabel));
                                    }

                                    if ($state === 'gym') {
                                        $set('days', self::defaultGymDays());
                                    } elseif ($state === 'workout') {
                                        $set('days', self::workoutTemplateDays($get('week_start_date')));
                                    }
                                }),
                            Forms\Components\Hidden::make('package_slug')->default('all'),
                            Forms\Components\Hidden::make('package_name')->default('Semua Paket'),
                            Forms\Components\DatePicker::make('week_start_date')
                                ->label('Tanggal Mulai')
                                ->required()
                                ->native(false)
                                ->displayFormat('d M Y')
                                ->minDate(fn ($livewire) => self::earliestAllowedStartDate($livewire))
                                ->rule(fn ($livewire) => 'after_or_equal:'.self::earliestAllowedStartDate($livewire)->toDateString())
                                ->helperText('Periode otomatis 7 hari.')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                    if (! $state) {
                                        return;
                                    }

                                    $start = ClassSchedule::periodStartOf($state);
                                    if ($start->lt(now()->startOfDay())) {
                                        $start = now()->startOfDay();
                                    }
                                    $end = ClassSchedule::periodEndOf($start);
                                    $type = $get('type');
                                    $typeLabel = $type
                                        ? (MembershipPackage::types()[$type]['short_label'] ?? $type)
                                        : null;

                                    $set('week_start_date', $start->toDateString());
                                    $set('week_end_date', $end->toDateString());
                                    $set('package_slug', 'all');
                                    $set('package_name', 'Semua Paket');
                                    $set('title', self::buildWeekTitle($start, $end, $typeLabel));

                                    if ($type === 'gym') {
                                        $set('days', self::defaultGymDays());
                                    } elseif ($type === 'workout') {
                                        $set('days', self::workoutTemplateDays($start->toDateString()));
                                    }
                                }),
                            Forms\Components\Hidden::make('week_end_date')->required(),
                            Forms\Components\TextInput::make('title')
                                ->label('Durasi Jadwal')
                                ->maxLength(160),
                            Forms\Components\TextInput::make('default_capacity')
                                ->label('Kuota default per sesi')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(\App\Models\ClassScheduleSession::MAX_CAPACITY)
                                ->default(\App\Models\ClassScheduleSession::MAX_CAPACITY)
                                ->rule('max:'.\App\Models\ClassScheduleSession::MAX_CAPACITY)
                                ->required(),
                            Forms\Components\Toggle::make('is_published')
                                ->label('Publikasikan ke member')
                                ->default(true),
                            Forms\Components\Textarea::make('notes')
                                ->label('Catatan internal')
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2),

                    Forms\Components\Wizard\Step::make('Jam per Hari')
                        ->description(fn (Get $get): string => $get('type') === 'gym'
                            ? 'Slot per jam (08:00–16:00). Pilih PT & kuota tiap jam. Matikan hari yang libur.'
                            : 'Isi PT & kuota tiap kelas. Nama kelas sudah dari template.')
                        ->icon('heroicon-o-clock')
                        ->schema([
                            Forms\Components\Placeholder::make('week_hint')
                                ->hiddenLabel()
                                ->content(function (Get $get): HtmlString {
                                    if (! $get('week_start_date')) {
                                        return new HtmlString('<p class="lbf-form-tip">Pilih tanggal mulai di langkah sebelumnya.</p>');
                                    }

                                    $start = Carbon::parse($get('week_start_date'))->translatedFormat('d M Y');
                                    $end = Carbon::parse($get('week_end_date') ?: ClassSchedule::periodEndOf($get('week_start_date')))->translatedFormat('d M Y');

                                    return new HtmlString(
                                        '<div class="lbf-form-tip"><strong>Periode '.$start.' – '.$end.'</strong></div>'
                                    );
                                }),
                            ...self::daySections(),
                        ]),

                    Forms\Components\Wizard\Step::make('Ringkasan')
                        ->description('Periksa sebelum menyimpan')
                        ->icon('heroicon-o-check-circle')
                        ->schema([
                            Forms\Components\Placeholder::make('summary')
                                ->hiddenLabel()
                                ->content(fn (Get $get): HtmlString => new HtmlString(
                                    view('filament.forms.class-schedule-summary', [
                                        'summary' => self::buildSummaryData($get),
                                    ])->render()
                                )),
                        ]),
                ])
                    ->columnSpanFull()
                    ->skippable(false),
            ]);
    }

    /**
     * @return array{
     *     type: string,
     *     type_label: string,
     *     period: string,
     *     published: bool,
     *     total_slots: int,
     *     with_pt: int,
     *     is_gym: bool,
     *     days: list<array{heading: string, date: ?string, slots: list<array{time: string, title: string, trainer: ?string, capacity: ?string}>}>
     * }
     */
    public static function buildSummaryData(Get $get): array
    {
        $type = (string) ($get('type') ?: '');
        $typeLabel = MembershipPackage::types()[$type]['label'] ?? ($type ?: '—');
        $isGym = $type === 'gym';
        $periodStart = $get('week_start_date')
            ? ClassSchedule::periodStartOf($get('week_start_date'))
            : null;
        $period = $periodStart
            ? $periodStart->translatedFormat('d M Y').' – '.Carbon::parse(
                $get('week_end_date') ?: ClassSchedule::periodEndOf($periodStart)
            )->translatedFormat('d M Y')
            : '—';

        $days = [];
        $totalSlots = 0;
        $withPt = 0;
        $gymOpen = (string) config('schedule.gym_hours.open', '08:00');
        $gymClose = (string) config('schedule.gym_hours.close', '16:00');
        $defaultCapacity = $get('default_capacity') ?? ClassScheduleSession::MAX_CAPACITY;

        foreach (range(1, 7) as $day) {
            $dayState = $get("days.{$day}") ?? [];
            if (! ($dayState['enabled'] ?? false)) {
                continue;
            }

            $slots = collect($dayState['slots'] ?? []);

            if ($isGym) {
                if ($slots->isEmpty() || ($slots->count() === 1 && blank($slots->first()['start_time'] ?? null))) {
                    $first = $slots->first() ?? [];
                    $slots = collect(self::gymHourlySlots(
                        self::normalizeTrainerIds($first, 2),
                        $first['capacity'] ?? null
                    ));
                }
            } else {
                $slots = $slots->filter(
                    fn ($slot) => filled($slot['start_time'] ?? null) && filled($slot['end_time'] ?? null)
                );
                if ($slots->isEmpty()) {
                    continue;
                }
            }

            $date = $periodStart?->copy()->addDays($day - 1);
            $mappedSlots = [];

            foreach ($slots as $slot) {
                $trainerIds = self::normalizeTrainerIds($slot, $isGym ? 2 : 1);
                if ($trainerIds !== []) {
                    $withPt += count($trainerIds);
                }

                $trainerNames = $trainerIds === []
                    ? null
                    : Trainer::query()->whereIn('id', $trainerIds)->orderBy('name')->pluck('name')->implode(' · ');
                $capacity = $slot['capacity'] ?? $defaultCapacity;
                $start = substr((string) ($slot['start_time'] ?? $gymOpen), 0, 5);
                $end = substr((string) ($slot['end_time'] ?? $gymClose), 0, 5);

                $mappedSlots[] = [
                    'time' => "{$start}–{$end}",
                    'title' => $isGym ? 'Sesi Gym' : (string) ($slot['class_name'] ?? 'Sesi'),
                    'trainer' => $trainerNames,
                    'capacity' => filled($slot['capacity'] ?? null) || $isGym
                        ? (string) $capacity
                        : (string) $defaultCapacity,
                ];
            }

            $totalSlots += count($mappedSlots);
            $days[] = [
                'heading' => $date ? $date->translatedFormat('l') : 'Hari ke-'.$day,
                'date' => $date?->translatedFormat('d M Y'),
                'slots' => $mappedSlots,
            ];
        }

        return [
            'type' => $type,
            'type_label' => $typeLabel,
            'period' => $period,
            'published' => (bool) $get('is_published'),
            'total_slots' => $totalSlots,
            'with_pt' => $withPt,
            'is_gym' => $isGym,
            'days' => $days,
        ];
    }

    /** @return array<int, Forms\Components\Component> */
    protected static function daySections(): array
    {
        $sections = [];

        foreach (range(1, 7) as $day) {
            $sections[] = Forms\Components\Section::make(fn (Get $get): string => self::periodDayHeading(
                $get('week_start_date') ? ClassSchedule::periodStartOf($get('week_start_date')) : null,
                $day
            ))
                ->description(fn (Get $get): ?string => self::dayDateLabel($get('week_start_date'), $day, $get('type')))
                ->compact()
                ->schema([
                    Forms\Components\Toggle::make("days.{$day}.enabled")
                        ->label(fn (Get $get): string => $get('type') === 'gym'
                            ? 'Buka hari ini'
                            : 'Ada kelas hari ini')
                        ->inline(false)
                        ->live()
                        ->default(fn (Get $get): bool => $get('type') === 'gym')
                        ->dehydrated(true)
                        ->afterStateUpdated(function ($state, Set $set, Get $get) use ($day): void {
                            if (! $state) {
                                return;
                            }

                            $slots = $get("days.{$day}.slots") ?? [];
                            $hasContent = collect($slots)->contains(fn ($slot) => filled($slot['start_time'] ?? null)
                                || filled($slot['class_name'] ?? null)
                                || filled($slot['trainer_id'] ?? null)
                                || filled($slot['trainer_ids'] ?? null));

                            if ($hasContent) {
                                return;
                            }

                            if ($get('type') === 'gym') {
                                $set("days.{$day}.slots", self::gymHourlySlots());

                                return;
                            }

                            if ($get('type') === 'workout') {
                                $template = self::workoutTemplateDays($get('week_start_date'));
                                $set("days.{$day}.slots", $template[(string) $day]['slots'] ?? [[
                                    'start_time' => '08:00',
                                    'end_time' => '09:00',
                                    'class_name' => null,
                                    'trainer_id' => null,
                                    'trainer_ids' => [],
                                    'capacity' => null,
                                ]]);
                            }
                        }),
                    Forms\Components\Repeater::make("days.{$day}.slots")
                        ->hiddenLabel()
                        ->visible(fn (Get $get): bool => (bool) $get("days.{$day}.enabled"))
                        ->schema([
                            Forms\Components\Hidden::make('start_time')->dehydrated(),
                            Forms\Components\Hidden::make('end_time')->dehydrated(),
                            Forms\Components\Placeholder::make('slot_summary')
                                ->hiddenLabel()
                                ->content(fn (Get $get): HtmlString => new HtmlString(
                                    '<div class="lbf-slot-summary">'.e(self::formatSlotItemLabel([
                                        'start_time' => $get('start_time'),
                                        'end_time' => $get('end_time'),
                                        'class_name' => $get('class_name'),
                                        'trainer_ids' => $get('trainer_ids'),
                                        'trainer_id' => $get('trainer_id'),
                                        'secondary_trainer_id' => $get('secondary_trainer_id'),
                                    ], self::isGymType($get))).'</div>'
                                ))
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('class_name')
                                ->label('Nama kelas')
                                ->maxLength(120)
                                ->required(fn (Get $get): bool => ! self::isGymType($get))
                                ->visible(fn (Get $get): bool => ! self::isGymType($get))
                                ->dehydrated(fn (Get $get): bool => ! self::isGymType($get))
                                ->live(onBlur: true),
                            Forms\Components\Select::make('trainer_ids')
                                ->label(fn (Get $get): string => self::isGymType($get)
                                    ? 'Personal Trainer (maks. 2)'
                                    : 'Personal Trainer')
                                ->options(fn () => Trainer::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->multiple()
                                ->maxItems(fn (Get $get): int => self::isGymType($get) ? 2 : 1)
                                ->placeholder('Opsional')
                                ->helperText(fn (Get $get): ?string => self::isGymType($get)
                                    ? 'Untuk Gym bisa pilih 1–2 PT. Member ber-PT memilih salah satunya saat booking.'
                                    : null)
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $ids = self::normalizeTrainerIds([
                                        'trainer_ids' => is_array($state) ? $state : (filled($state) ? [$state] : []),
                                    ], 2);
                                    $set('trainer_id', $ids[0] ?? null);
                                    $set('secondary_trainer_id', $ids[1] ?? null);
                                }),
                            Forms\Components\TextInput::make('capacity')
                                ->label('Kuota')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(\App\Models\ClassScheduleSession::MAX_CAPACITY)
                                ->rule('max:'.\App\Models\ClassScheduleSession::MAX_CAPACITY)
                                ->placeholder('Default'),
                        ])
                        ->columns(3)
                        ->defaultItems(fn (Get $get): int => $get('type') === 'gym' ? count(self::gymHourlySlots()) : 1)
                        ->addable(false)
                        ->deletable(fn (Get $get): bool => $get('type') !== 'gym')
                        ->reorderable(false)
                        ->collapsible(false)
                        ->extraAttributes(['class' => 'lbf-slot-repeater']),
                ])
                ->collapsible()
                ->collapsed(function (Get $get) use ($day): bool {
                    $weekStart = $get('week_start_date');
                    if (! $weekStart) {
                        return true;
                    }

                    return ! ClassSchedule::periodStartOf($weekStart)
                        ->addDays($day - 1)
                        ->isToday();
                });
        }

        return $sections;
    }

    protected static function isGymType(Get $get): bool
    {
        foreach (['../../../../type', '../../../type', '../../type', '../type', 'type'] as $path) {
            $value = $get($path);
            if (filled($value)) {
                return $value === 'gym';
            }
        }

        return false;
    }

    /**
     * Slot Gym per jam dari jam buka sampai jam tutup (mis. 08:00–09:00 … 15:00–16:00).
     *
     * @param  list<int|string>|null  $trainerIds
     * @return list<array{start_time: string, end_time: string, class_name: null, trainer_ids: list<int>, capacity: mixed}>
     */
    public static function gymHourlySlots(?array $trainerIds = null, mixed $capacity = null): array
    {
        $open = Carbon::createFromFormat(
            'H:i',
            substr((string) config('schedule.gym_hours.open', '08:00'), 0, 5)
        );
        $close = Carbon::createFromFormat(
            'H:i',
            substr((string) config('schedule.gym_hours.close', '16:00'), 0, 5)
        );
        $duration = max(1, (int) config('schedule.gym_hours.slot_duration_minutes', 60));
        $normalizedTrainerIds = self::normalizeTrainerIds(['trainer_ids' => $trainerIds ?? []], 2);

        $slots = [];
        $cursor = $open->copy();

        while ($cursor->copy()->addMinutes($duration)->lte($close)) {
            $end = $cursor->copy()->addMinutes($duration);
            $slots[] = [
                'start_time' => $cursor->format('H:i'),
                'end_time' => $end->format('H:i'),
                'class_name' => null,
                'trainer_ids' => $normalizedTrainerIds,
                'capacity' => $capacity,
            ];
            $cursor = $end;
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $slot
     * @return list<int>
     */
    public static function normalizeTrainerIds(array $slot, int $max = 2): array
    {
        $raw = $slot['trainer_ids'] ?? null;

        if (! is_array($raw) && filled($raw)) {
            $raw = [$raw];
        }

        $ids = collect($raw ?? [])
            ->flatten()
            ->filter(fn ($id) => filled($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty() && filled($slot['trainer_id'] ?? null)) {
            $ids = collect([(int) $slot['trainer_id']]);
            if (filled($slot['secondary_trainer_id'] ?? null)) {
                $ids->push((int) $slot['secondary_trainer_id']);
            }
            $ids = $ids->unique()->values();
        }

        return $ids->take($max)->all();
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public static function formatSlotItemLabel(array $state, bool $isGym): string
    {
        $trainerIds = self::normalizeTrainerIds($state, $isGym ? 2 : 1);
        $trainerNames = $trainerIds === []
            ? collect()
            : Trainer::query()->whereIn('id', $trainerIds)->orderBy('name')->pluck('name');

        $start = substr((string) ($state['start_time'] ?? ''), 0, 5);
        $end = substr((string) ($state['end_time'] ?? ''), 0, 5);
        $time = ($start !== '' && $end !== '') ? "{$start}–{$end}" : null;
        $ptLabel = $trainerNames->isNotEmpty()
            ? $trainerNames->implode(' · ')
            : 'Belum pilih PT';

        if ($isGym) {
            return collect([$time, $ptLabel])->filter()->implode(' · ');
        }

        $class = trim((string) ($state['class_name'] ?? '')) ?: 'Kelas';

        return collect([$time, $class, $ptLabel])->filter()->implode(' · ');
    }

    /**
     * @return array<string, array{enabled: bool, slots: list<array<string, mixed>>}>
     */
    public static function defaultGymDays(): array
    {
        $days = [];
        $hourly = self::gymHourlySlots();

        foreach (range(1, 7) as $day) {
            $days[(string) $day] = [
                'enabled' => true,
                'slots' => $hourly,
            ];
        }

        return $days;
    }

    /**
     * Expand legacy full-day Gym sessions (08:00–16:00) into hourly slots for the form.
     *
     * @param  array<string, array<string, mixed>>  $days
     * @return array<string, array<string, mixed>>
     */
    public static function normalizeGymDaySlots(array $days): array
    {
        $duration = max(1, (int) config('schedule.gym_hours.slot_duration_minutes', 60));

        foreach ($days as $key => $day) {
            if (! ($day['enabled'] ?? false)) {
                continue;
            }

            $slots = $day['slots'] ?? [];

            if ($slots === []) {
                $days[$key]['slots'] = self::gymHourlySlots();

                continue;
            }

            $needsExpand = count($slots) === 1 && self::slotDurationMinutes($slots[0]) > $duration;

            if ($needsExpand) {
                $days[$key]['slots'] = self::gymHourlySlots(
                    self::normalizeTrainerIds($slots[0], 2),
                    $slots[0]['capacity'] ?? null
                );
            }
        }

        return $days;
    }

    /**
     * @param  array<string, mixed>  $slot
     */
    protected static function slotDurationMinutes(array $slot): int
    {
        $start = substr((string) ($slot['start_time'] ?? ''), 0, 5);
        $end = substr((string) ($slot['end_time'] ?? ''), 0, 5);

        if ($start === '' || $end === '') {
            return PHP_INT_MAX;
        }

        try {
            $from = Carbon::createFromFormat('H:i', $start);
            $to = Carbon::createFromFormat('H:i', $end);
        } catch (\Throwable) {
            return PHP_INT_MAX;
        }

        return (int) $from->diffInMinutes($to, false);
    }

    /**
     * @return array<string, array{enabled: bool, slots: list<array<string, mixed>>}>
     */
    public static function emptyDays(): array
    {
        $days = [];

        foreach (range(1, 7) as $day) {
            $days[(string) $day] = [
                'enabled' => false,
                'slots' => [],
            ];
        }

        return $days;
    }

    /**
     * @return array<string, array{enabled: bool, slots: list<array<string, mixed>>}>
     */
    public static function workoutTemplateDays(?string $weekStart = null): array
    {
        $dayKeys = [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ];

        $start = $weekStart ? ClassSchedule::periodStartOf($weekStart) : null;
        $days = [];

        foreach (range(1, 7) as $day) {
            $isoWeekday = $start
                ? $start->copy()->addDays($day - 1)->dayOfWeekIso
                : $day;
            $key = $dayKeys[$isoWeekday] ?? null;
            $slotsConfig = $key ? (config("schedule.workout.{$key}") ?? []) : [];
            $slots = [];

            foreach ($slotsConfig as $item) {
                $startTime = (string) ($item['time'] ?? '');
                if ($startTime === '') {
                    continue;
                }

                $startCarbon = Carbon::createFromFormat('H:i', substr($startTime, 0, 5));
                $endCarbon = $startCarbon->copy()->addHour();

                $slots[] = [
                    'start_time' => $startCarbon->format('H:i'),
                    'end_time' => $endCarbon->format('H:i'),
                    'class_name' => (string) ($item['class'] ?? 'Workout'),
                    'trainer_id' => null,
                    'trainer_ids' => [],
                    'capacity' => null,
                ];
            }

            $days[(string) $day] = [
                'enabled' => $slots !== [],
                'slots' => $slots !== [] ? $slots : [[
                    'start_time' => '08:00',
                    'end_time' => '09:00',
                    'class_name' => null,
                    'trainer_id' => null,
                    'trainer_ids' => [],
                    'capacity' => null,
                ]],
            ];
        }

        return $days;
    }

    protected static function earliestAllowedStartDate(mixed $livewire = null): Carbon
    {
        $today = now()->startOfDay();

        $existing = null;
        if (is_object($livewire) && isset($livewire->record) && $livewire->record instanceof ClassSchedule) {
            $existing = optional($livewire->record->week_start_date)?->copy()->startOfDay();
        }

        if ($existing && $existing->lt($today)) {
            return $existing;
        }

        return $today;
    }

    protected static function periodDayHeading(?Carbon $periodStart, int $day): string
    {
        if (! $periodStart) {
            return 'Hari ke-'.$day;
        }

        $date = $periodStart->copy()->addDays($day - 1);

        return ($date->translatedFormat('l')).' · '.$date->translatedFormat('d M');
    }

    protected static function dayDateLabel(?string $weekStart, int $day, ?string $type = null): ?string
    {
        if (! $weekStart) {
            return null;
        }

        return ClassSchedule::periodStartOf($weekStart)->addDays($day - 1)->translatedFormat('d M Y');
    }

    public static function buildWeekTitle(Carbon $start, Carbon $end, ?string $packageName = null): string
    {
        $range = $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y');

        if (filled($packageName)) {
            return "Jadwal {$packageName} · {$range}";
        }

        return "Jadwal {$range}";
    }

    /**
     * Flatten day-based form state into session rows.
     * Form day keys 1–7 = urutan hari dalam periode (hari ke-1 = tanggal mulai).
     *
     * @param  array<string, mixed>  $days
     * @return array<int, array<string, mixed>>
     */
    public static function flattenDaysToSessions(array $days, string $type = 'workout'): array
    {
        $sessions = [];

        foreach (range(1, 7) as $day) {
            $dayState = $days[(string) $day] ?? $days[$day] ?? [];

            if (! ($dayState['enabled'] ?? false)) {
                continue;
            }

            $slots = $dayState['slots'] ?? [];

            if ($type === 'gym') {
                if ($slots === []) {
                    $slots = self::gymHourlySlots();
                } elseif (count($slots) === 1 && blank($slots[0]['start_time'] ?? null)) {
                    $slots = self::gymHourlySlots(
                        self::normalizeTrainerIds($slots[0], 2),
                        $slots[0]['capacity'] ?? null
                    );
                } elseif (count($slots) === 1 && self::slotDurationMinutes($slots[0]) > (int) config('schedule.gym_hours.slot_duration_minutes', 60)) {
                    $slots = self::gymHourlySlots(
                        self::normalizeTrainerIds($slots[0], 2),
                        $slots[0]['capacity'] ?? null
                    );
                }
            }

            foreach ($slots as $slot) {
                if ($type === 'gym') {
                    if (blank($slot['start_time'] ?? null) || blank($slot['end_time'] ?? null)) {
                        continue;
                    }

                    $startTime = $slot['start_time'];
                    $endTime = $slot['end_time'];
                    // Nama netral — PT ditandai lewat trainer_id / jatah PT member, bukan nama kelas.
                    $className = 'Sesi Gym';
                } else {
                    if (blank($slot['start_time'] ?? null) || blank($slot['end_time'] ?? null)) {
                        continue;
                    }

                    $startTime = $slot['start_time'];
                    $endTime = $slot['end_time'];
                    $className = trim((string) ($slot['class_name'] ?? ''));

                    if ($className === '') {
                        throw ValidationException::withMessages([
                            'days' => 'Nama kelas wajib diisi untuk jadwal Workout.',
                        ]);
                    }
                }

                $trainerIds = self::normalizeTrainerIds($slot, $type === 'gym' ? 2 : 1);

                $sessions[] = [
                    'day_of_week' => $day,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'class_name' => $className,
                    'trainer_id' => $trainerIds[0] ?? null,
                    'secondary_trainer_id' => $trainerIds[1] ?? null,
                    'capacity' => $slot['capacity'] ?? null,
                    'notes' => $slot['notes'] ?? null,
                ];
            }
        }

        return $sessions;
    }

    /**
     * Pastikan jam mulai unik di hari yang sama.
     *
     * @param  array<int, array<string, mixed>>  $sessions
     */
    public static function assertUniqueStartTimesPerDay(array $sessions): void
    {
        $seen = [];

        foreach ($sessions as $session) {
            $day = (int) ($session['day_of_week'] ?? 0);
            $start = substr((string) ($session['start_time'] ?? ''), 0, 5);
            $key = $day.'|'.$start;

            if ($start === '' || $day < 1) {
                continue;
            }

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'days' => "Jam {$start} bentrok di hari ke-{$day}. Satu hari tidak boleh punya latihan dengan jam mulai yang sama.",
                ]);
            }

            $seen[$key] = true;
        }
    }

    /**
     * @param  iterable<\App\Models\ClassScheduleSession>  $sessions
     * @return array<string, array<string, mixed>>
     */
    public static function sessionsToDays(iterable $sessions, Carbon|string|null $periodStart = null): array
    {
        $days = [];

        foreach (range(1, 7) as $day) {
            $days[(string) $day] = [
                'enabled' => false,
                'slots' => [],
            ];
        }

        $start = $periodStart ? ClassSchedule::periodStartOf($periodStart) : null;

        foreach ($sessions as $session) {
            if ($start && $session->session_date) {
                $offset = (int) $start->diffInDays(Carbon::parse($session->session_date)->startOfDay(), false);
                $day = (string) max(1, min(7, $offset + 1));
            } else {
                $day = (string) $session->day_of_week;
            }

            if (! isset($days[$day])) {
                continue;
            }

            $days[$day]['enabled'] = true;
            $days[$day]['slots'][] = [
                'start_time' => substr((string) $session->start_time, 0, 5),
                'end_time' => substr((string) $session->end_time, 0, 5),
                'class_name' => $session->class_name,
                'trainer_ids' => array_values(array_filter([
                    $session->trainer_id ? (int) $session->trainer_id : null,
                    $session->secondary_trainer_id ? (int) $session->secondary_trainer_id : null,
                ])),
                'capacity' => $session->capacity,
                'notes' => $session->notes,
            ];
        }

        return $days;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('week_start_date')
                    ->label('Periode')
                    ->formatStateUsing(fn (ClassSchedule $record): string => $record->week_label)
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Program')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'gym' ? 'Gym' : 'Workout')
                    ->color(fn (string $state): string => $state === 'gym' ? 'success' : 'info'),
                Tables\Columns\TextColumn::make('package_name')
                    ->label('Berlaku untuk')
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'Semua Paket')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('sessions_count')
                    ->counts('sessions')
                    ->label('Sesi'),
                Tables\Columns\IconColumn::make('is_published')
                    ->label('Dipublikasikan')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('week_start_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Program')
                    ->options([
                        'gym' => 'Gym',
                        'workout' => 'Workout',
                    ]),
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Dipublikasikan'),
            ])
            ->actions([
                Tables\Actions\Action::make('publish')
                    ->label('Publikasikan')
                    ->icon('heroicon-o-eye')
                    ->color('success')
                    ->visible(fn (ClassSchedule $record): bool => ! $record->is_published)
                    ->requiresConfirmation()
                    ->modalHeading('Publikasikan jadwal?')
                    ->modalDescription('Jadwal ini akan muncul di panel member dan bisa dipilih.')
                    ->modalSubmitActionLabel('Ya, publikasikan')
                    ->modalCancelActionLabel('Batal')
                    ->action(function (ClassSchedule $record): void {
                        $record->update(['is_published' => true]);
                        Notification::make()->title('Jadwal dipublikasikan')->success()->send();

                        $trainerUsers = $record->sessions()
                            ->with('trainer.user')
                            ->get()
                            ->pluck('trainer.user')
                            ->filter()
                            ->unique('id')
                            ->values();

                        if ($trainerUsers->isNotEmpty()) {
                            app(\App\Services\RealtimeNotifier::class)->notify(
                                $trainerUsers,
                                'Jadwal dipublikasikan',
                                'Jadwal '.$record->display_title.' sudah dipublikasikan. Cek sesi yang menugaskan Anda.',
                                'info'
                            );
                        }

                        app(\App\Services\RealtimeNotifier::class)->notifyOwners(
                            'Jadwal dipublikasikan',
                            $record->display_title.' sudah tersedia untuk member.',
                            'info'
                        );
                    }),
                Tables\Actions\Action::make('unpublish')
                    ->label('Sembunyikan')
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->visible(fn (ClassSchedule $record): bool => $record->is_published)
                    ->requiresConfirmation()
                    ->modalHeading('Sembunyikan jadwal dari member?')
                    ->modalDescription('Member tidak akan melihat jadwal ini lagi. Booking yang sudah ada tetap tersimpan.')
                    ->modalSubmitActionLabel('Ya, sembunyikan')
                    ->modalCancelActionLabel('Batal')
                    ->action(function (ClassSchedule $record): void {
                        $record->update(['is_published' => false]);
                        Notification::make()->title('Jadwal disembunyikan dari member')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Hapus terpilih'),
                ]),
            ]);
    }

    public static function canCreate(): bool
    {
        return app(\App\Services\ClassScheduleLifecycleService::class)->canCreateAny();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClassSchedules::route('/'),
            'create' => Pages\CreateClassSchedule::route('/create'),
            'edit' => Pages\EditClassSchedule::route('/{record}/edit'),
        ];
    }
}
