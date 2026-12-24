<?php

namespace App\Filament\Pt\Pages;

use App\Models\ClassScheduleSession;
use App\Models\MemberProgressEntry;
use App\Models\MemberScheduleBooking;
use App\Services\MemberProgressService;
use App\Services\TrainerFeedbackService;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MySchedules extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static string $view = 'filament.pt.pages.my-schedules';

    protected static ?string $navigationLabel = 'Jadwal Latihan Saya';

    protected static ?string $title = 'Jadwal Latihan Saya';

    protected static ?string $navigationGroup = 'Aktivitas Harian';

    protected static ?int $navigationSort = 1;

    public function getTrainer()
    {
        return app(TrainerFeedbackService::class)->resolveTrainer();
    }

    public function getSessionsProperty(): Collection
    {
        $trainer = $this->getTrainer();

        if (! $trainer) {
            return collect();
        }

        $service = app(TrainerFeedbackService::class);

        $sessions = $trainer->assignedSessions()
            ->with([
                'schedule',
                'trainer',
                'secondaryTrainer',
                'bookings' => fn ($q) => $q
                    ->whereIn('status', [
                        MemberScheduleBooking::STATUS_BOOKED,
                        MemberScheduleBooking::STATUS_NO_SHOW,
                    ])
                    ->with(['user.membershipRegistration', 'feedback', 'progressEntry', 'selectedTrainer']),
            ])
            ->where(function ($query): void {
                $query->whereDate('session_date', '>=', now()->subDays(7)->toDateString())
                    ->orWhere('workout_status', ClassScheduleSession::WORKOUT_IN_PROGRESS);
            })
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        return $sessions->map(function (ClassScheduleSession $session) use ($service, $trainer) {
            $service->syncSessionLifecycle($session);

            $fresh = $session->fresh([
                'schedule',
                'trainer',
                'secondaryTrainer',
                'bookings' => fn ($q) => $q
                    ->whereIn('status', [
                        MemberScheduleBooking::STATUS_BOOKED,
                        MemberScheduleBooking::STATUS_NO_SHOW,
                    ])
                    ->with(['user.membershipRegistration', 'feedback', 'progressEntry', 'selectedTrainer']),
            ]);

            // PT hanya mengelola member yang memilih dirinya (atau legacy tanpa pilihan).
            if ($fresh) {
                $fresh->setRelation(
                    'bookings',
                    $fresh->bookings->filter(
                        fn (MemberScheduleBooking $booking) => $service->ownsBooking($trainer, $booking)
                            || ! $booking->uses_pt_quota
                    )->values()
                );
            }

            return $fresh;
        })->values();
    }

    public function markNoShowAction(): Action
    {
        return Action::make('markNoShow')
            ->label('Tidak Latihan')
            ->icon('heroicon-o-user-minus')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading('Tandai member tidak latihan?')
            ->modalDescription('Gunakan jika member memakai jatah PT tetapi tidak hadir. Sistem juga menandai otomatis '.ClassScheduleSession::feedbackGraceMinutes().' menit setelah jam sesi selesai jika belum ada feedback/progress.')
            ->modalSubmitActionLabel('Ya, tandai tidak latihan')
            ->modalCancelActionLabel('Batal')
            ->form([
                Textarea::make('no_show_note')
                    ->label('Catatan (opsional)')
                    ->rows(3)
                    ->maxLength(1000)
                    ->placeholder('Misalnya: tidak hadir tanpa kabar'),
            ])
            ->action(function (array $data, array $arguments): void {
                $service = app(TrainerFeedbackService::class);

                try {
                    $trainer = $service->requireTrainer();
                    $booking = MemberScheduleBooking::query()
                        ->with('session')
                        ->findOrFail((int) ($arguments['bookingId'] ?? 0));

                    $service->markNoShow(
                        $trainer,
                        $booking,
                        $data['no_show_note'] ?? null
                    );

                    Notification::make()
                        ->title('Ditandai tidak latihan')
                        ->body('Status sudah tersimpan di riwayat member. Jatah PT tetap terpakai.')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal menandai')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }

    public function createFeedbackAction(): Action
    {
        return Action::make('createFeedback')
            ->label('Beri Feedback')
            ->icon('heroicon-o-pencil-square')
            ->color('primary')
            ->modalHeading('Beri Feedback Latihan')
            ->modalSubmitActionLabel('Kirim Feedback')
            ->modalCancelActionLabel('Batal')
            ->form([
                Select::make('rating')
                    ->label('Rating (opsional)')
                    ->options([
                        5 => '5 — Sangat baik',
                        4 => '4 — Baik',
                        3 => '3 — Cukup',
                        2 => '2 — Perlu perbaikan',
                        1 => '1 — Kurang',
                    ])
                    ->native(false),
                Textarea::make('body')
                    ->label('Catatan Feedback')
                    ->required()
                    ->rows(5),
            ])
            ->action(function (array $data, array $arguments): void {
                $service = app(TrainerFeedbackService::class);
                $trainer = $service->requireTrainer();
                $booking = MemberScheduleBooking::query()
                    ->with('session')
                    ->findOrFail((int) ($arguments['bookingId'] ?? 0));

                try {
                    $service->submit(
                        $trainer,
                        $booking,
                        (string) $data['body'],
                        isset($data['rating']) ? (int) $data['rating'] : null
                    );

                    Notification::make()
                        ->title('Feedback terkirim')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal mengirim feedback')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }

    public function recordProgressAction(): Action
    {
        return Action::make('recordProgress')
            ->label('Catat Progress')
            ->icon('heroicon-o-chart-bar')
            ->color('warning')
            ->modalHeading('Catat Progress Latihan')
            ->modalDescription('Isi metrik fleksibel (label + nilai), misalnya Berat badan / Kardio.')
            ->modalSubmitActionLabel('Simpan Progress')
            ->modalCancelActionLabel('Batal')
            ->fillForm(function (array $arguments): array {
                $entry = MemberProgressEntry::query()
                    ->where('member_schedule_booking_id', $arguments['bookingId'] ?? null)
                    ->first();

                return [
                    'metrics' => $entry?->metrics ?: [
                        ['label' => 'Berat badan', 'value' => ''],
                        ['label' => 'Kardio', 'value' => ''],
                    ],
                    'note' => $entry?->note,
                ];
            })
            ->form([
                Repeater::make('metrics')
                    ->label('Metrik Progress')
                    ->schema([
                        TextInput::make('label')
                            ->label('Label')
                            ->required()
                            ->maxLength(80),
                        TextInput::make('value')
                            ->label('Nilai')
                            ->required()
                            ->maxLength(120),
                    ])
                    ->columns(2)
                    ->defaultItems(1)
                    ->addActionLabel('Tambah metrik')
                    ->required()
                    ->minItems(1),
                Textarea::make('note')
                    ->label('Catatan (opsional)')
                    ->rows(3),
            ])
            ->action(function (array $data, array $arguments): void {
                $feedbackService = app(TrainerFeedbackService::class);
                $progressService = app(MemberProgressService::class);
                $trainer = $feedbackService->requireTrainer();
                $booking = MemberScheduleBooking::query()
                    ->with(['session', 'user.membershipRegistration', 'progressEntry'])
                    ->findOrFail((int) ($arguments['bookingId'] ?? 0));

                try {
                    $progressService->submitEntry(
                        $trainer,
                        $booking,
                        $data['metrics'] ?? [],
                        $data['note'] ?? null
                    );

                    Notification::make()
                        ->title('Progress tersimpan')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal menyimpan progress')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
