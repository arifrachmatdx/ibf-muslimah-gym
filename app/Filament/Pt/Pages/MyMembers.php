<?php

namespace App\Filament\Pt\Pages;

use App\Models\User;
use App\Services\MemberProgressService;
use App\Services\TrainerFeedbackService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MyMembers extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static string $view = 'filament.pt.pages.my-members';

    protected static ?string $navigationLabel = 'Daftar Member Aktif';

    protected static ?string $title = 'Member Aktif';

    protected static ?string $navigationGroup = 'Member & Progress';

    protected static ?int $navigationSort = 1;

    public function getTrainer()
    {
        return app(TrainerFeedbackService::class)->resolveTrainer();
    }

    public function getMembersProperty(): Collection
    {
        $service = app(TrainerFeedbackService::class);
        $trainer = $service->resolveTrainer();

        return $trainer ? $service->uniqueMembers($trainer) : collect();
    }

    public function editBaselineAction(): Action
    {
        return Action::make('editBaseline')
            ->label('Baseline Berat')
            ->icon('heroicon-o-scale')
            ->color('warning')
            ->outlined()
            ->modalHeading('Koreksi Baseline Berat Badan')
            ->modalDescription('Data awal diambil dari pendaftaran. Anda dapat mengoreksi jika perlu.')
            ->modalSubmitActionLabel('Simpan Baseline')
            ->fillForm(function (array $arguments): array {
                $member = User::query()->with('membershipRegistration')->find($arguments['memberId'] ?? null);
                $profile = $member
                    ? app(MemberProgressService::class)->profileForMember($member)
                    : null;

                return [
                    'baseline_weight_kg' => $profile?->baseline_weight_kg
                        ?? $member?->membershipRegistration?->weight_kg,
                    'baseline_note' => $profile?->baseline_note,
                ];
            })
            ->form([
                TextInput::make('baseline_weight_kg')
                    ->label('Berat badan awal (kg)')
                    ->numeric()
                    ->minValue(20)
                    ->maxValue(300)
                    ->step(0.1)
                    ->required()
                    ->placeholder('Masukkan berat badan awal member'),
                Textarea::make('baseline_note')
                    ->label('Catatan baseline (opsional)')
                    ->rows(3)
                    ->placeholder('Tulis keterangan pengukuran baseline jika perlu'),
            ])
            ->action(function (array $data, array $arguments): void {
                $trainer = app(TrainerFeedbackService::class)->requireTrainer();
                $member = User::query()->with('membershipRegistration')->findOrFail((int) ($arguments['memberId'] ?? 0));

                try {
                    app(MemberProgressService::class)->updateBaseline(
                        $trainer,
                        $member,
                        isset($data['baseline_weight_kg']) ? (float) $data['baseline_weight_kg'] : null,
                        $data['baseline_note'] ?? null
                    );

                    Notification::make()
                        ->title('Baseline disimpan')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('Gagal menyimpan baseline')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();
                }
            });
    }
}
