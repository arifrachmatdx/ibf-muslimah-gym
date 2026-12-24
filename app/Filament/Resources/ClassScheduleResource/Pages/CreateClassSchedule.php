<?php

namespace App\Filament\Resources\ClassScheduleResource\Pages;

use App\Filament\Resources\ClassScheduleResource;
use App\Models\ClassSchedule;
use App\Services\ClassScheduleLifecycleService;
use App\Support\MembershipPackage;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateClassSchedule extends CreateRecord
{
    protected static string $resource = ClassScheduleResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $sessionsPayload = [];

    public function mount(): void
    {
        $lifecycle = app(ClassScheduleLifecycleService::class);

        if (! $lifecycle->canCreateAny()) {
            Notification::make()
                ->title('Semua program sudah punya jadwal')
                ->body('Ubah jadwal yang ada lewat tombol Edit. Tidak perlu membuat jadwal baru.')
                ->warning()
                ->send();

            $this->redirect(ClassScheduleResource::getUrl('index'));

            return;
        }

        parent::mount();

        $options = $lifecycle->creatableTypeOptions();
        $defaultType = array_key_first($options);

        if ($defaultType) {
            $this->form->fill([
                'type' => $defaultType,
                'package_slug' => 'all',
                'package_name' => 'Semua Paket',
                'default_capacity' => \App\Models\ClassScheduleSession::MAX_CAPACITY,
                'is_published' => true,
                'days' => $defaultType === 'gym'
                    ? ClassScheduleResource::defaultGymDays()
                    : ClassScheduleResource::workoutTemplateDays(),
            ]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $type = (string) ($data['type'] ?? $this->data['type'] ?? 'workout');

        app(ClassScheduleLifecycleService::class)->assertCanCreate($type);

        $this->sessionsPayload = ClassScheduleResource::flattenDaysToSessions(
            $this->data['days'] ?? [],
            $type
        );

        if ($this->sessionsPayload === []) {
            throw ValidationException::withMessages([
                'days' => 'Aktifkan minimal 1 hari dan isi jam kelasnya.',
            ]);
        }

        ClassScheduleResource::assertUniqueStartTimesPerDay($this->sessionsPayload);

        if (! empty($data['week_start_date'])) {
            $start = ClassSchedule::periodStartOf($data['week_start_date']);
            if ($start->lt(now()->startOfDay())) {
                throw ValidationException::withMessages([
                    'week_start_date' => 'Tanggal mulai tidak boleh sebelum hari ini.',
                ]);
            }
            $end = ClassSchedule::periodEndOf($start);
            $data['week_start_date'] = $start->toDateString();
            $data['week_end_date'] = $end->toDateString();

            if (blank($data['title'] ?? null)) {
                $typeLabel = MembershipPackage::types()[$data['type'] ?? '']['short_label'] ?? null;
                $data['title'] = ClassScheduleResource::buildWeekTitle(
                    $start,
                    $end,
                    $typeLabel
                );
            }
        }

        $data['package_slug'] = 'all';
        $data['package_name'] = 'Semua Paket';
        $data['default_capacity'] = \App\Models\ClassScheduleSession::normalizeCapacity($data['default_capacity'] ?? 15)
            ?? \App\Models\ClassScheduleSession::MAX_CAPACITY;

        unset($data['days'], $data['package_key']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $start = ClassSchedule::periodStartOf($this->record->week_start_date);

        foreach ($this->sessionsPayload as $session) {
            $offset = (int) $session['day_of_week'] - 1;
            $sessionDate = $start->copy()->addDays($offset);

            $this->record->sessions()->create([
                'day_of_week' => $sessionDate->dayOfWeekIso,
                'session_date' => $sessionDate->toDateString(),
                'start_time' => $session['start_time'],
                'end_time' => $session['end_time'],
                'class_name' => $session['class_name'],
                'trainer_id' => $session['trainer_id'] ?: null,
                'secondary_trainer_id' => $session['secondary_trainer_id'] ?: null,
                'capacity' => \App\Models\ClassScheduleSession::normalizeCapacity($session['capacity'] ?? null),
                'notes' => $session['notes'] ?? null,
            ]);
        }

        Notification::make()
            ->title('Jadwal 7 hari berhasil dibuat')
            ->body(count($this->sessionsPayload).' sesi tersimpan. Untuk perubahan berikutnya, gunakan Edit.')
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
