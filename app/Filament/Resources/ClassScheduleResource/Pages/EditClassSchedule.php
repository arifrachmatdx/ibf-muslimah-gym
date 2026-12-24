<?php

namespace App\Filament\Resources\ClassScheduleResource\Pages;

use App\Filament\Resources\ClassScheduleResource;
use App\Models\ClassSchedule;
use App\Support\MembershipPackage;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditClassSchedule extends EditRecord
{
    protected static string $resource = ClassScheduleResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $sessionsPayload = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['package_slug'] = $data['package_slug'] ?? 'all';
        $data['package_name'] = $data['package_name'] ?? 'Semua Paket';

        $data['days'] = ClassScheduleResource::sessionsToDays(
            $this->record->sessions()->orderBy('session_date')->orderBy('start_time')->get(),
            $this->record->week_start_date
        );

        if (($this->record->type ?? null) === 'gym') {
            $data['days'] = ClassScheduleResource::normalizeGymDaySlots($data['days']);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->sessionsPayload = ClassScheduleResource::flattenDaysToSessions(
            $this->data['days'] ?? [],
            (string) ($data['type'] ?? $this->data['type'] ?? $this->record->type ?? 'workout')
        );

        if ($this->sessionsPayload === []) {
            throw ValidationException::withMessages([
                'days' => 'Aktifkan minimal 1 hari dan isi jam kelasnya.',
            ]);
        }

        ClassScheduleResource::assertUniqueStartTimesPerDay($this->sessionsPayload);

        $data['package_slug'] = 'all';
        $data['package_name'] = 'Semua Paket';
        $data['default_capacity'] = \App\Models\ClassScheduleSession::normalizeCapacity($data['default_capacity'] ?? 15)
            ?? \App\Models\ClassScheduleSession::MAX_CAPACITY;

        if (! empty($data['week_start_date'])) {
            $start = ClassSchedule::periodStartOf($data['week_start_date']);
            $today = now()->startOfDay();
            $original = optional($this->record->week_start_date)?->toDateString();

            if ($start->lt($today) && $start->toDateString() !== $original) {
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

        unset($data['days'], $data['package_key']);

        return $data;
    }

    protected function afterSave(): void
    {
        $start = ClassSchedule::periodStartOf($this->record->week_start_date);

        $this->record->sessions()
            ->whereDoesntHave('activeBookings')
            ->delete();

        foreach ($this->sessionsPayload as $session) {
            $offset = (int) $session['day_of_week'] - 1;
            $sessionDate = $start->copy()->addDays($offset);
            $sessionDateString = $sessionDate->toDateString();
            $startTime = $session['start_time'];

            $alreadyKept = $this->record->sessions()
                ->where('session_date', $sessionDateString)
                ->where('start_time', $startTime)
                ->whereHas('activeBookings')
                ->exists();

            if ($alreadyKept) {
                continue;
            }

            $this->record->sessions()->create([
                'day_of_week' => $sessionDate->dayOfWeekIso,
                'session_date' => $sessionDateString,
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
            ->title('Jadwal diperbarui')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Hapus'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
