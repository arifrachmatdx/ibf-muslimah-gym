<?php

namespace App\Filament\Resources\TrainerResource\Pages;

use App\Filament\Resources\TrainerResource;
use App\Services\TrainerAccountService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrainer extends EditRecord
{
    protected static string $resource = TrainerResource::class;

    /** @var array{account_email?: string, account_password?: string} */
    protected array $accountData = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['account_email'] = $this->record->user?->email;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->accountData = [
            'account_email' => $data['account_email'] ?? null,
            'account_password' => $data['account_password'] ?? null,
        ];

        unset($data['account_email'], $data['account_password'], $data['account_status']);

        return $data;
    }

    protected function afterSave(): void
    {
        app(TrainerAccountService::class)->syncAccount(
            $this->record->fresh(['user']),
            $this->accountData['account_email'] ?? null,
            $this->accountData['account_password'] ?? null
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Hapus'),
        ];
    }
}
