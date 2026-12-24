<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Akun Pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Akun Pengguna';

    protected static ?string $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('code')
                    ->label('Kode')
                    ->disabled()
                    ->dehydrated(false)
                    ->placeholder(function (Forms\Get $get): string {
                        $roleIds = $get('roles') ?? [];
                        $roleNames = [];

                        if (is_array($roleIds) && $roleIds !== []) {
                            $roleNames = \Spatie\Permission\Models\Role::query()
                                ->whereIn('id', $roleIds)
                                ->pluck('name')
                                ->all();
                        }

                        $prefix = User::prefixForRoles($roleNames);

                        return 'Otomatis: '.\App\Support\CodeGenerator::preview($prefix);
                    })
                    ->helperText(fn (?string $state): string => filled($state)
                        ? 'Kode otomatis sesuai role (MEM / TRN / ADM / OWN), tidak dapat diubah.'
                        : 'Diisi otomatis sesuai role saat data disimpan: MEM (member), TRN (PT), ADM (admin), OWN (owner).')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                Forms\Components\DateTimePicker::make('email_verified_at')
                    ->label('Email terverifikasi'),
                Forms\Components\TextInput::make('password')
                    ->label('Kata sandi')
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit'
                        ? 'Kosongkan jika tidak diganti.'
                        : null)
                    ->maxLength(255),
                Forms\Components\Select::make('roles')
                    ->label('Jenis pengguna')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => match ($record->name) {
                        'member' => 'Member',
                        'trainer' => 'PT (Personal Trainer)',
                        'super_admin' => 'Admin (Super Admin)',
                        'panel_user' => 'Admin (Panel User)',
                        'owner' => 'Owner',
                        default => $record->name,
                    })
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->live()
                    ->helperText('Menentukan panel: Member, PT, Admin, atau Owner.'),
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
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user_type')
                    ->label('Jenis')
                    ->badge()
                    ->getStateUsing(function (User $record): string {
                        if ($record->hasAnyRole(['super_admin', 'panel_user'])) {
                            return 'Admin';
                        }

                        if ($record->hasRole('trainer')) {
                            return 'PT';
                        }

                        if ($record->hasRole('member')) {
                            return 'Member';
                        }

                        return 'Lainnya';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Admin' => 'danger',
                        'PT' => 'warning',
                        'Member' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'member' => 'Member',
                        'trainer' => 'PT',
                        'super_admin' => 'Super Admin',
                        'panel_user' => 'Panel User',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'member' => 'success',
                        'trainer' => 'warning',
                        'super_admin', 'panel_user' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('email_verified_at')
                    ->label('Email terverifikasi')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->label('Jenis pengguna')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => match ($record->name) {
                        'member' => 'Member',
                        'trainer' => 'PT',
                        'super_admin' => 'Super Admin',
                        'panel_user' => 'Panel User',
                        default => $record->name,
                    })
                    ->multiple()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Hapus terpilih'),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['roles', 'trainer', 'membershipRegistration']);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
