<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MembershipPackageChangeResource\Pages;
use App\Models\MembershipPackageChange;
use App\Services\PackageChangeService;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class MembershipPackageChangeResource extends Resource
{
    protected static ?string $model = MembershipPackageChange::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'Pengajuan Paket';

    protected static ?string $modelLabel = 'Pengajuan Paket';

    protected static ?string $pluralModelLabel = 'Pengajuan Paket';

    protected static ?string $navigationGroup = 'Keanggotaan';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', MembershipPackageChange::STATUS_PENDING)
            ->where('payment_status', MembershipPackageChange::PAYMENT_SUBMITTED)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Status')
                    ->schema([
                        Infolists\Components\TextEntry::make('code')
                            ->label('Kode')
                            ->copyable()
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('request_type_label')
                            ->label('Jenis Pengajuan')
                            ->badge()
                            ->color(fn (MembershipPackageChange $record): string => $record->isAddRequest() ? 'info' : 'warning'),
                        Infolists\Components\TextEntry::make('status_label')
                            ->label('Status Pengajuan')
                            ->badge()
                            ->color(fn (MembershipPackageChange $record): string => match ($record->status) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('payment_status_label')
                            ->label('Status Pembayaran')
                            ->badge()
                            ->color(fn (MembershipPackageChange $record): string => match ($record->payment_status) {
                                'submitted' => 'info',
                                'verified' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('payment_submitted_at')
                            ->label('Diajukan')
                            ->dateTime('d M Y H:i'),
                        Infolists\Components\TextEntry::make('payment_verified_at')
                            ->label('Diverifikasi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                    ])
                    ->columns(5),
                Infolists\Components\Section::make('Member')
                    ->schema([
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Nama'),
                        Infolists\Components\TextEntry::make('user.email')
                            ->label('Email')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('registration.phone')
                            ->label('Telepon')
                            ->placeholder('—'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Detail Paket')
                    ->schema([
                        Infolists\Components\TextEntry::make('from_type_label')
                            ->label('Program Lama')
                            ->placeholder('—')
                            ->visible(fn (MembershipPackageChange $record): bool => $record->isChangeRequest()),
                        Infolists\Components\TextEntry::make('from_package_name')
                            ->label('Paket Lama')
                            ->placeholder('—')
                            ->visible(fn (MembershipPackageChange $record): bool => $record->isChangeRequest()),
                        Infolists\Components\TextEntry::make('formatted_from_price')
                            ->label('Harga Lama')
                            ->visible(fn (MembershipPackageChange $record): bool => $record->isChangeRequest()),
                        Infolists\Components\TextEntry::make('to_type_label')
                            ->label('Program'),
                        Infolists\Components\TextEntry::make('to_package_name')
                            ->label('Paket'),
                        Infolists\Components\TextEntry::make('formatted_to_price')
                            ->label('Total Bayar'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Bukti Pembayaran')
                    ->schema([
                        Infolists\Components\ImageEntry::make('payment_proof_path')
                            ->label('Bukti Transfer')
                            ->disk('public')
                            ->visible(fn (MembershipPackageChange $record): bool => filled($record->payment_proof_path)
                                && ! str_ends_with(strtolower((string) $record->payment_proof_path), '.pdf')),
                        Infolists\Components\TextEntry::make('payment_proof_url')
                            ->label('File Bukti')
                            ->url(fn (MembershipPackageChange $record): ?string => $record->payment_proof_url)
                            ->openUrlInNewTab()
                            ->formatStateUsing(fn (?string $state): string => $state ? 'Buka bukti pembayaran' : '—')
                            ->visible(fn (MembershipPackageChange $record): bool => filled($record->payment_proof_path)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'registration', 'targetPackage']))
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Member')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('request_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => MembershipPackageChange::requestTypeOptions()[$state] ?? ($state ?? '—'))
                    ->color(fn (?string $state): string => $state === MembershipPackageChange::REQUEST_ADD ? 'info' : 'warning'),
                Tables\Columns\TextColumn::make('from_package_name')
                    ->label('Dari')
                    ->placeholder('—')
                    ->wrap()
                    ->limit(28),
                Tables\Columns\TextColumn::make('to_package_name')
                    ->label('Ke / Paket')
                    ->wrap()
                    ->limit(28),
                Tables\Columns\TextColumn::make('to_package_price')
                    ->label('Total')
                    ->money('IDR', locale: 'id'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MembershipPackageChange::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('payment_submitted_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('payment_submitted_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(MembershipPackageChange::statusOptions()),
                Tables\Filters\SelectFilter::make('request_type')
                    ->label('Jenis')
                    ->options(MembershipPackageChange::requestTypeOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (MembershipPackageChange $record): string => $record->isAddRequest()
                        ? 'Verifikasi tambah paket?'
                        : 'Verifikasi ganti paket?')
                    ->modalDescription(fn (MembershipPackageChange $record): string => $record->isAddRequest()
                        ? 'Paket baru akan ditambahkan ke keanggotaan member. Booking jadwal lama tetap dipertahankan.'
                        : 'Paket aktif yang dipilih akan diganti. Hanya diproses jika masih di bulan yang sama. Booking jadwal lama tetap dipertahankan.')
                    ->modalSubmitActionLabel('Ya, verifikasi')
                    ->visible(fn (MembershipPackageChange $record): bool => $record->isAwaitingReview())
                    ->action(function (MembershipPackageChange $record): void {
                        try {
                            app(PackageChangeService::class)->verify($record);
                            Notification::make()
                                ->title($record->isAddRequest() ? 'Paket berhasil ditambahkan' : 'Paket berhasil diganti')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Gagal verifikasi')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Tolak pengajuan?')
                    ->modalDescription('Member dapat mengajukan lagi setelah ditolak.')
                    ->modalSubmitActionLabel('Ya, tolak')
                    ->visible(fn (MembershipPackageChange $record): bool => $record->isAwaitingReview())
                    ->action(function (MembershipPackageChange $record): void {
                        try {
                            app(PackageChangeService::class)->reject($record);
                            Notification::make()
                                ->title('Pengajuan ditolak')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Gagal menolak')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus')
                    ->modalHeading('Hapus pengajuan paket?')
                    ->modalDescription('Data pengajuan akan dihapus permanen dari sistem.')
                    ->modalSubmitActionLabel('Ya, hapus'),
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
            'index' => Pages\ListMembershipPackageChanges::route('/'),
            'view' => Pages\ViewMembershipPackageChange::route('/{record}'),
        ];
    }
}
