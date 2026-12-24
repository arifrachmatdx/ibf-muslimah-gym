<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SessionFeedbackResource\Pages;
use App\Models\SessionFeedback;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SessionFeedbackResource extends Resource
{
    protected static ?string $model = SessionFeedback::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Catatan Feedback PT';

    protected static ?string $modelLabel = 'Feedback PT';

    protected static ?string $pluralModelLabel = 'Catatan Feedback PT';

    protected static ?string $navigationGroup = 'Jadwal & Latihan';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->modifyQueryUsing(fn ($query) => $query->with([
                'trainer',
                'member',
                'session',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Dikirim')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('trainer.name')
                    ->label('PT')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('member.name')
                    ->label('Member')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('session.class_name')
                    ->label('Kelas')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('session.session_date')
                    ->label('Tanggal Sesi')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rating')
                    ->label('Rating')
                    ->formatStateUsing(fn (?int $state): string => $state ? $state.'/5' : '—')
                    ->badge()
                    ->color('warning'),
                Tables\Columns\TextColumn::make('body')
                    ->label('Feedback')
                    ->limit(60)
                    ->wrap()
                    ->searchable(),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('trainer_id')
                    ->label('PT')
                    ->relationship('trainer', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('detail')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Detail Feedback')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->form([
                        \Filament\Forms\Components\Placeholder::make('trainer_name')
                            ->label('PT')
                            ->content(fn (SessionFeedback $record): string => $record->trainer?->name ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('member_name')
                            ->label('Member')
                            ->content(fn (SessionFeedback $record): string => $record->member?->name ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('session_info')
                            ->label('Sesi')
                            ->content(fn (SessionFeedback $record): string => trim(
                                ($record->session?->class_name ?? '—').' · '.
                                ($record->session?->session_date?->format('d M Y') ?? '').' · '.
                                ($record->session?->time_range ?? '')
                            )),
                        \Filament\Forms\Components\Placeholder::make('rating_view')
                            ->label('Rating')
                            ->content(fn (SessionFeedback $record): string => $record->rating ? $record->rating.'/5' : '—'),
                        \Filament\Forms\Components\Placeholder::make('body_view')
                            ->label('Feedback')
                            ->content(fn (SessionFeedback $record): string => $record->body),
                    ]),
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
            'index' => Pages\ListSessionFeedbacks::route('/'),
        ];
    }
}
