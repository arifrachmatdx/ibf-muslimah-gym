<?php

namespace App\Filament\Resources\TrainerResource\Pages;

use App\Filament\Resources\TrainerResource;
use App\Services\TrainerAccountService;
use Filament\Resources\Pages\CreateRecord;

class CreateTrainer extends CreateRecord
{
    protected static string $resource = TrainerResource::class;

    /** @var array{account_email?: string, account_password?: string} */
    protected array $accountData = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->accountData = [
            'account_email' => $data['account_email'] ?? null,
            'account_password' => $data['account_password'] ?? null,
        ];

        unset($data['account_email'], $data['account_password'], $data['account_status']);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(TrainerAccountService::class)->syncAccount(
            $this->record->fresh(),
            $this->accountData['account_email'] ?? null,
            $this->accountData['account_password'] ?? null,
            requirePasswordForNew: true
        );
    }
}
