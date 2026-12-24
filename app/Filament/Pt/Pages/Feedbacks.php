<?php

namespace App\Filament\Pt\Pages;

use App\Models\MemberProgressEntry;
use App\Models\MemberScheduleBooking;
use App\Models\SessionFeedback;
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

class Feedbacks extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string $view = 'filament.pt.pages.feedbacks';

    protected static ?string $navigationLabel = 'Isi Feedback Latihan';

    protected static ?string $title = 'Feedback Latihan';

    protected static ?string $navigationGroup = 'Aktivitas Harian';

    protected static ?int $navigationSort = 2;

    public function getTrainer()
    {
        return app(TrainerFeedbackService::class)->resolveTrainer();
    }

    public function getPendingBookingsProperty(): Collection
    {
        $service = app(TrainerFeedbackService::class);
        $trainer = $service->resolveTrainer();

        return $trainer ? $service->pendingFeedbackBookings($trainer)->values() : collect();
    }

    public function getSubmittedFeedbacksProperty(): Collection
    {
        $trainer = $this->getTrainer();

        if (! $trainer) {
            return collect();
        }

        return SessionFeedback::query()
            ->where('trainer_id', $trainer->id)
            ->with(['member', 'session', 'booking'])
            ->latest('submitted_at')
            ->get();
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

    public function markNoShowAction(): Action
    {
        return Action::make('markNoShow')
            ->label('Tidak Latihan')
            ->icon('heroicon-o-user-minus')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading('Tandai member tidak latihan?')
            ->modalDescription('Gunakan jika member memakai jatah PT tetapi tidak hadir dan tidak mengajukan izin. Jatah PT tetap terhitung terpakai.')
            ->modalSubmitActionLabel('Ya, tandai tidak latihan')
            ->modalCancelActionLabel('Batal')
            ->form([
                Textarea::make('no_show_note')
                    ->label('Catatan (opsional)')
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(function (array $data, array $arguments): void {
                $service = app(TrainerFeedbackService::class);

                try {
                    $trainer = $service->requireTrainer();
                    $booking = MemberScheduleBooking::query()
                        ->with(['session', 'feedback', 'progressEntry'])
                        ->findOrFail((int) ($arguments['bookingId'] ?? 0));

                    $service->markNoShow(
                        $trainer,
                        $booking,
                        $data['no_show_note'] ?? null
                    );

                    Notification::make()
                        ->title('Ditandai tidak latihan')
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

    public function editFeedbackAction(): Action
    {
        return Action::make('editFeedback')
            ->label('Ubah')
            ->icon('heroicon-o-pencil')
            ->color('gray')
            ->outlined()
            ->modalHeading('Ubah Feedback')
            ->modalSubmitActionLabel('Simpan')
            ->modalCancelActionLabel('Batal')
            ->fillForm(function (array $arguments): array {
                $feedback = SessionFeedback::query()->find($arguments['feedbackId'] ?? null);

                return [
                    'rating' => $feedback?->rating,
                    'body' => $feedback?->body,
                ];
            })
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
                $feedback = SessionFeedback::query()->findOrFail((int) ($arguments['feedbackId'] ?? 0));

                try {
                    $service->updateFeedback(
                        $trainer,
                        $feedback,
                        (string) $data['body'],
                        isset($data['rating']) ? (int) $data['rating'] : null
                    );

                    Notification::make()
                        ->title('Feedback diperbarui')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal mengubah feedback')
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
            ->modalDescription('Isi metrik fleksibel sesuai yang diukur di pertemuan ini (contoh: berat badan, kardio, repetisi).')
            ->modalSubmitActionLabel('Simpan Progress')
            ->fillForm(function (array $arguments): array {
                $entry = MemberProgressEntry::query()
                    ->where('member_schedule_booking_id', (int) ($arguments['bookingId'] ?? 0))
                    ->first();

                return [
                    'metrics' => $entry?->metrics ?: [
                        ['label' => 'Berat badan', 'value' => ''],
                    ],
                    'note' => $entry?->note,
                ];
            })
            ->form([
                Repeater::make('metrics')
                    ->label('Metrik')
                    ->schema([
                        TextInput::make('label')
                            ->label('Label')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('value')
                            ->label('Nilai')
                            ->required()
                            ->maxLength(120),
                    ])
                    ->columns(2)
                    ->defaultItems(1)
                    ->minItems(1)
                    ->maxItems(12)
                    ->addActionLabel('Tambah metrik')
                    ->reorderable()
                    ->required(),
                Textarea::make('note')
                    ->label('Catatan (opsional)')
                    ->rows(3),
            ])
            ->action(function (array $data, array $arguments): void {
                $trainer = app(TrainerFeedbackService::class)->requireTrainer();
                $booking = MemberScheduleBooking::query()
                    ->with(['session', 'user.membershipRegistration'])
                    ->findOrFail((int) ($arguments['bookingId'] ?? 0));

                try {
                    app(MemberProgressService::class)->submitEntry(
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
