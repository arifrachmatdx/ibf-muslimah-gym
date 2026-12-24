<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Components\AutoCodeInput;
use App\Filament\Resources\TrainerResource\Pages;
use App\Models\Trainer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TrainerResource extends Resource
{
    protected static ?string $model = Trainer::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Data Personal Trainer';

    protected static ?string $modelLabel = 'Personal Trainer';

    protected static ?string $pluralModelLabel = 'Personal Trainer';

    protected static ?string $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Personal Trainer')
                    ->schema([
                        AutoCodeInput::make('PT'),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama PT')
                            ->required()
                            ->maxLength(120),
                        Forms\Components\TextInput::make('specialty')
                            ->label('Spesialisasi')
                            ->maxLength(120),
                        Forms\Components\TextInput::make('phone')
                            ->label('Telepon / WhatsApp')
                            ->tel()
                            ->maxLength(20),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->helperText('Nonaktif = tidak bisa login & tidak muncul di jadwal.')
                            ->default(true),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Akun Login Panel PT')
                    ->description('Akun ini dipakai untuk masuk ke /pt.')
                    ->schema([
                        Forms\Components\TextInput::make('account_email')
                            ->label('Email Login')
                            ->email()
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create'),
                        Forms\Components\TextInput::make('account_password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText(fn (?Trainer $record): string => $record?->user
                                ? 'Kosongkan jika tidak diganti.'
                                : 'Minimal 8 karakter.')
                            ->minLength(8),
                        Forms\Components\Placeholder::make('account_status')
                            ->label('Status Akun')
                            ->content(fn (?Trainer $record): string => $record?->user
                                ? 'Terhubung: '.$record->user->email
                                : 'Belum ada akun login')
                            ->visibleOn('edit'),
                    ])
                    ->columns(2),
            ]);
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
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Spesialisasi')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email Login')
                    ->placeholder('Belum ada akun')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                Tables\Columns\TextColumn::make('sessions_count')
                    ->counts('sessions')
                    ->label('Sesi'),
            ])
            ->defaultSort('name')
            ->actions([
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrainers::route('/'),
            'create' => Pages\CreateTrainer::route('/create'),
            'edit' => Pages\EditTrainer::route('/{record}/edit'),
        ];
    }
}
