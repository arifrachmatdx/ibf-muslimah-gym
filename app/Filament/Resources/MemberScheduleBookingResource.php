<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MemberScheduleBookingResource\Pages;
use App\Models\MemberScheduleBooking;
use App\Services\MemberWhatsAppService;
use App\Services\ScheduleBookingService;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class MemberScheduleBookingResource extends Resource
{
    protected static ?string $model = MemberScheduleBooking::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Booking Member';

    protected static ?string $modelLabel = 'Booking Jadwal';

    protected static ?string $pluralModelLabel = 'Booking Member';

    protected static ?string $navigationGroup = 'Jadwal & Latihan';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', MemberScheduleBooking::STATUS_EXCUSED)
            ->where('excuse_status', MemberScheduleBooking::EXCUSE_PENDING)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Detail Booking')
                    ->schema([
                        Infolists\Components\TextEntry::make('code')
                            ->label('Kode')
                            ->copyable()
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('user.name')->label('Member'),
                        Infolists\Components\TextEntry::make('user.email')->label('Email'),
                        Infolists\Components\TextEntry::make('session.class_name')->label('Kelas'),
                        Infolists\Components\TextEntry::make('session.session_date')
                            ->label('Tanggal')
                            ->date('d M Y'),
                        Infolists\Components\TextEntry::make('session.time_range')->label('Jam'),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status booking')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => MemberScheduleBooking::statusOptions()[$state] ?? $state),
                        Infolists\Components\IconEntry::make('uses_pt_quota')
                            ->label('Memakai jatah PT')
                            ->boolean(),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make('Izin Tidak Hadir')
                    ->schema([
                        Infolists\Components\TextEntry::make('excuse_status')
                            ->label('Status izin')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => MemberScheduleBooking::excuseStatusOptions()[$state] ?? '—')
                            ->color(fn (?string $state): string => match ($state) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('excuse_reason')
                            ->label('Alasan member')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('excused_at')
                            ->label('Diajukan')
                            ->dateTime('d M Y H:i'),
                        Infolists\Components\TextEntry::make('excuseReviewer.name')
                            ->label('Dikonfirmasi oleh')
                            ->placeholder('Belum diproses'),
                        Infolists\Components\TextEntry::make('excuse_reviewed_at')
                            ->label('Waktu konfirmasi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('excuse_admin_note')
                            ->label('Catatan admin')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        Infolists\Components\ImageEntry::make('excuse_proof_url')
                            ->label('Bukti gambar')
                            ->visible(fn (MemberScheduleBooking $record): bool => filled($record->excuse_proof_path)),
                        Infolists\Components\TextEntry::make('excuse_proof_url')
                            ->label('Link bukti')
                            ->url(fn (MemberScheduleBooking $record): ?string => $record->excuse_proof_url)
                            ->openUrlInNewTab()
                            ->visible(fn (MemberScheduleBooking $record): bool => filled($record->excuse_proof_path)),
                    ])
                    ->visible(fn (MemberScheduleBooking $record): bool => $record->isExcused())
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->modifyQueryUsing(fn ($query) => $query->with([
                'user.membershipRegistration',
                'session.trainer',
                'session.secondaryTrainer',
                'session.schedule',
                'selectedTrainer',
                'excuseReviewer',
            ]))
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
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user.membershipRegistration.package_name')
                    ->label('Paket')
                    ->placeholder('—')
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('session.session_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('session.class_name')
                    ->label('Kelas'),
                Tables\Columns\TextColumn::make('session.time_range')
                    ->label('Jam'),
                Tables\Columns\TextColumn::make('session.trainer.name')
                    ->label('PT jadwal')
                    ->placeholder('—')
                    ->formatStateUsing(function ($state, MemberScheduleBooking $record): string {
                        $record->loadMissing(['session.trainer', 'session.secondaryTrainer']);

                        return $record->session?->trainersLabel() ?: '—';
                    }),
                Tables\Columns\TextColumn::make('selectedTrainer.name')
                    ->label('PT dipilih')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('uses_pt_quota')
                    ->label('Jatah PT')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('status_display')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn (MemberScheduleBooking $record): string => $record->memberStatusLabel())
                    ->color(fn (MemberScheduleBooking $record): string => match (true) {
                        $record->isExcusePending() => 'warning',
                        $record->isExcuseApproved() => 'success',
                        $record->isExcuseRejected() => 'danger',
                        $record->isNoShow() => 'danger',
                        $record->status === MemberScheduleBooking::STATUS_CANCELLED => 'danger',
                        $record->status === MemberScheduleBooking::STATUS_BOOKED => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('excuse_reason')
                    ->label('Alasan izin')
                    ->limit(40)
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('booked_at')
                    ->label('Dipilih')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('booked_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status booking')
                    ->options(MemberScheduleBooking::statusOptions()),
                Tables\Filters\SelectFilter::make('excuse_status')
                    ->label('Status izin')
                    ->options(MemberScheduleBooking::excuseStatusOptions()),
                Tables\Filters\Filter::make('h1_training')
                    ->label('Latihan besok (H-1)')
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        $tomorrow = now()->addDay()->toDateString();

                        return $query
                            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
                            ->where(function ($q) use ($tomorrow): void {
                                $q->where(function ($sessionQ) use ($tomorrow): void {
                                    $sessionQ->where(function ($kind): void {
                                        $kind->where('booking_kind', MemberScheduleBooking::KIND_SESSION)
                                            ->orWhereNull('booking_kind');
                                    })->whereHas('session', fn ($s) => $s->whereDate('session_date', $tomorrow));
                                })->orWhere(function ($openQ) use ($tomorrow): void {
                                    $openQ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
                                        ->whereDate('open_date', $tomorrow);
                                });
                            });
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('wa_training_reminder')
                    ->label('WA H-1')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->outlined()
                    ->url(fn (MemberScheduleBooking $record): ?string => app(MemberWhatsAppService::class)->trainingReminderUrl($record))
                    ->openUrlInNewTab()
                    ->visible(function (MemberScheduleBooking $record): bool {
                        if ($record->status !== MemberScheduleBooking::STATUS_BOOKED) {
                            return false;
                        }

                        if (! app(MemberWhatsAppService::class)->hasPhone($record)) {
                            return false;
                        }

                        $tomorrow = now()->addDay()->toDateString();

                        if ($record->isOpenGym()) {
                            return $record->open_date?->toDateString() === $tomorrow;
                        }

                        $record->loadMissing('session');

                        return $record->session?->session_date?->toDateString() === $tomorrow;
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('approveExcuse')
                    ->label('Setujui Izin')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (MemberScheduleBooking $record): bool => $record->isExcusePending())
                    ->form([
                        Forms\Components\Textarea::make('excuse_admin_note')
                            ->label('Catatan admin (opsional)')
                            ->rows(3),
                    ])
                    ->modalHeading('Setujui izin tidak hadir?')
                    ->modalDescription('Jika disetujui, jatah pertemuan PT member tidak berkurang untuk sesi ini.')
                    ->modalSubmitActionLabel('Ya, setujui')
                    ->action(function (MemberScheduleBooking $record, array $data): void {
                        try {
                            app(ScheduleBookingService::class)->approveExcuse(
                                auth()->user(),
                                $record,
                                $data['excuse_admin_note'] ?? null
                            );

                            Notification::make()
                                ->title('Izin disetujui')
                                ->body('Jatah pertemuan PT tidak dikurangi.')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Gagal menyetujui')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('rejectExcuse')
                    ->label('Tolak Izin')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (MemberScheduleBooking $record): bool => $record->isExcusePending())
                    ->form([
                        Forms\Components\Textarea::make('excuse_admin_note')
                            ->label('Catatan admin (opsional)')
                            ->rows(3),
                    ])
                    ->modalHeading('Tolak izin tidak hadir?')
                    ->modalDescription('Jika ditolak, jatah pertemuan PT member tetap berkurang 1 untuk sesi ini.')
                    ->modalSubmitActionLabel('Ya, tolak')
                    ->action(function (MemberScheduleBooking $record, array $data): void {
                        try {
                            app(ScheduleBookingService::class)->rejectExcuse(
                                auth()->user(),
                                $record,
                                $data['excuse_admin_note'] ?? null
                            );

                            Notification::make()
                                ->title('Izin ditolak')
                                ->body('Jatah pertemuan PT tetap terhitung terpakai.')
                                ->warning()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Gagal menolak')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan pesanan jadwal?')
                    ->modalDescription('Status akan diubah menjadi dibatalkan. Kuota member bisa dipakai lagi sesuai aturan paket.')
                    ->modalSubmitActionLabel('Ya, batalkan')
                    ->modalCancelActionLabel('Tidak')
                    ->visible(fn (MemberScheduleBooking $record): bool => $record->status === MemberScheduleBooking::STATUS_BOOKED)
                    ->action(function (MemberScheduleBooking $record): void {
                        app(ScheduleBookingService::class)->cancelByAdmin($record);

                        Notification::make()
                            ->title('Pesanan jadwal dibatalkan')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus')
                    ->modalHeading('Hapus booking?')
                    ->modalDescription('Data booking akan dihapus permanen dari sistem.')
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
            'index' => Pages\ListMemberScheduleBookings::route('/'),
            'view' => Pages\ViewMemberScheduleBooking::route('/{record}'),
        ];
    }
}
