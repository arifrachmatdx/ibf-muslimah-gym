<?php

namespace App\Filament\Forms\Components;

use App\Support\CodeGenerator;
use Filament\Forms\Components\TextInput;

class AutoCodeInput
{
    public static function make(string $prefix): TextInput
    {
        return TextInput::make('code')
            ->label('Kode')
            ->disabled()
            ->dehydrated(false)
            ->placeholder('Otomatis: '.CodeGenerator::preview($prefix))
            ->helperText(fn (?string $state): string => filled($state)
                ? 'Kode otomatis dari sistem (tidak dapat diubah).'
                : 'Diisi otomatis oleh sistem saat data disimpan.')
            ->columnSpanFull();
    }
}
