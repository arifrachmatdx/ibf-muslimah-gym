<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Components\AutoCodeInput;
use App\Filament\Resources\MembershipRegistrationResource\Pages;
use App\Models\MembershipRegistration;
use App\Services\MemberAccountService;
use App\Services\MemberWhatsAppService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembershipRegistrationResource extends Resource
{
    protected static ?string $model = MembershipRegistration::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Pendaftaran Baru';

    protected static ?string $modelLabel = 'Pendaftaran';

    protected static ?string $pluralModelLabel = 'Pendaftaran Member';

    protected static ?string $navigationGroup = 'Keanggotaan';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        // Badge = menunggu verifikasi pembayaran (bukan hanya status pending generik).
        $count = static::getModel()::query()
            ->where('payment_status', MembershipRegistration::PAYMENT_SUBMITTED)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu verifikasi pembayaran';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Status & Catatan Admin')
                    ->schema([
                        AutoCodeInput::make('REG'),
                        Forms\Components\Select::make('payment_status')
                            ->label('Status Pembayaran')
                            ->options(MembershipRegistration::paymentStatusOptions())
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->label('Status Keanggotaan')
                            ->options(MembershipRegistration::statusOptions())
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Admin')
                            ->rows(3),
                    ])
                    ->columns(1),
                Forms\Components\Section::make('Program & Paket')
                    ->schema(static::programFields())
                    ->columns(2)
                    ->collapsed(),
                Forms\Components\Section::make('Informasi Member')
                    ->schema(static::memberFields())
                    ->columns(2)
                    ->collapsed(),
                Forms\Components\Section::make('Riwayat Kesehatan')
                    ->schema(static::historyFields())
                    ->columns(2)
                    ->collapsed(),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Ringkasan')
                    ->schema([
                        Infolists\Components\TextEntry::make('code')
                            ->label('Kode')
                            ->copyable()
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('payment_status_label')
                            ->label('Status Pembayaran')
                            ->badge()
                            ->color(fn (MembershipRegistration $record): string => match ($record->payment_status) {
                                'pending' => 'warning',
                                'submitted' => 'info',
                                'verified' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('user.email')
                            ->label('Akun Member')
                            ->placeholder('Belum dibuat')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status Keanggotaan')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => MembershipRegistration::statusOptions()[$state] ?? $state)
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'warning',
                                'contacted' => 'info',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('type_label')
                            ->label('Program'),
                        Infolists\Components\TextEntry::make('package_name')
                            ->label('Paket'),
                        Infolists\Components\TextEntry::make('formatted_price')
                            ->label('Harga'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Tanggal Daftar')
                            ->dateTime('d M Y H:i'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Informasi Member')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('Nama Lengkap'),
                        Infolists\Components\TextEntry::make('first_name')
                            ->label('Nama Depan'),
                        Infolists\Components\TextEntry::make('last_name')
                            ->label('Nama Belakang'),
                        Infolists\Components\TextEntry::make('email')
                            ->label('Email')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('phone')
                            ->label('Telepon')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('birth_date')
                            ->label('Tanggal Lahir')
                            ->date('d M Y'),
                        Infolists\Components\TextEntry::make('gender_label')
                            ->label('Jenis Kelamin'),
                        Infolists\Components\TextEntry::make('age')
                            ->label('Usia')
                            ->suffix(' tahun'),
                        Infolists\Components\TextEntry::make('height_cm')
                            ->label('Tinggi Badan')
                            ->suffix(' cm'),
                        Infolists\Components\TextEntry::make('weight_kg')
                            ->label('Berat Badan')
                            ->suffix(' kg'),
                        Infolists\Components\TextEntry::make('full_address')
                            ->label('Alamat Lengkap')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('need_for_exercise')
                            ->label('Kebutuhan Latihan')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Riwayat Kesehatan & Olahraga')
                    ->schema([
                        Infolists\Components\TextEntry::make('has_illness')
                            ->label('Riwayat Penyakit')
                            ->formatStateUsing(fn (?string $state, MembershipRegistration $record): string => $record->getYesNoLabel($state)),
                        Infolists\Components\TextEntry::make('illness_description')
                            ->label('Penjelasan Penyakit')
                            ->placeholder('—')
                            ->columnSpanFull()
                            ->visible(fn (MembershipRegistration $record): bool => $record->has_illness === 'ya'),
                        Infolists\Components\TextEntry::make('under_doctor_supervision')
                            ->label('Pengawasan Dokter')
                            ->formatStateUsing(fn (?string $state, MembershipRegistration $record): string => $record->getYesNoLabel($state))
                            ->visible(fn (MembershipRegistration $record): bool => $record->has_illness === 'ya'),
                        Infolists\Components\TextEntry::make('has_injury')
                            ->label('Riwayat Cedera')
                            ->formatStateUsing(fn (?string $state, MembershipRegistration $record): string => $record->getYesNoLabel($state)),
                        Infolists\Components\TextEntry::make('injury_description')
                            ->label('Penjelasan Cedera')
                            ->placeholder('—')
                            ->columnSpanFull()
                            ->visible(fn (MembershipRegistration $record): bool => $record->has_injury === 'ya'),
                        Infolists\Components\TextEntry::make('injury_recurrence_label')
                            ->label('Pola Kekambuhan')
                            ->visible(fn (MembershipRegistration $record): bool => $record->has_injury === 'ya'),
                        Infolists\Components\TextEntry::make('previous_sports')
                            ->label('Olahraga Sebelumnya')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make('Pembayaran')
                    ->schema([
                        Infolists\Components\TextEntry::make('payment_status_label')
                            ->label('Status Pembayaran')
                            ->badge()
                            ->color(fn (MembershipRegistration $record): string => match ($record->payment_status) {
                                'pending' => 'warning',
                                'submitted' => 'info',
                                'verified' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('formatted_price')
                            ->label('Nominal'),
                        Infolists\Components\ImageEntry::make('payment_proof_url')
                            ->label('Bukti Transfer')
                            ->height(240)
                            ->visible(fn (MembershipRegistration $record): bool => filled($record->payment_proof_path) && ! str_ends_with(strtolower($record->payment_proof_path), '.pdf')),
                        Infolists\Components\TextEntry::make('payment_proof_url')
                            ->label('Bukti Transfer (PDF)')
                            ->url(fn (MembershipRegistration $record): ?string => $record->payment_proof_url)
                            ->openUrlInNewTab()
                            ->formatStateUsing(fn (): string => 'Lihat bukti transfer (PDF)')
                            ->visible(fn (MembershipRegistration $record): bool => filled($record->payment_proof_path) && str_ends_with(strtolower($record->payment_proof_path), '.pdf')),
                    ])
                    ->columns(2)
                    ->visible(fn (MembershipRegistration $record): bool => filled($record->payment_proof_path) || $record->payment_status !== MembershipRegistration::PAYMENT_PENDING),
                Infolists\Components\Section::make('Paket Aktif')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('activeMemberPackages')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('type_label')
                                    ->label('Program'),
                                Infolists\Components\TextEntry::make('package_name')
                                    ->label('Paket'),
                                Infolists\Components\TextEntry::make('formatted_price')
                                    ->label('Harga'),
                                Infolists\Components\TextEntry::make('starts_at')
                                    ->label('Aktif sejak')
                                    ->dateTime('d M Y'),
                            ])
                            ->columns(4),
                    ])
                    ->visible(fn (MembershipRegistration $record): bool => $record->activeMemberPackages()->exists()),
                Infolists\Components\Section::make('Riwayat Pengajuan Paket')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('packageChanges')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('request_type_label')
                                    ->label('Jenis')
                                    ->badge(),
                                Infolists\Components\TextEntry::make('from_package_name')
                                    ->label('Dari')
                                    ->placeholder('—'),
                                Infolists\Components\TextEntry::make('to_package_name')
                                    ->label('Ke'),
                                Infolists\Components\TextEntry::make('formatted_to_price')
                                    ->label('Total'),
                                Infolists\Components\TextEntry::make('status_label')
                                    ->label('Status')
                                    ->badge(),
                                Infolists\Components\TextEntry::make('payment_submitted_at')
                                    ->label('Diajukan')
                                    ->dateTime('d M Y H:i'),
                            ])
                            ->columns(6),
                    ])
                    ->collapsed()
                    ->visible(fn (MembershipRegistration $record): bool => $record->packageChanges()->exists()),
                Infolists\Components\Section::make('Catatan Admin')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('Belum ada catatan')
                            ->columnSpanFull(),
                    ])
                    ->collapsed()
                    ->visible(fn (MembershipRegistration $record): bool => filled($record->notes)),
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
                    ->copyable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(['name', 'first_name', 'last_name', 'email', 'code'])
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telepon')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Program')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'gym' => 'Gym',
                        'workout' => 'Workout',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'gym' => 'success',
                        'workout' => 'info',
                        default => 'gray',
                    })
                    ->visible(fn ($livewire): bool => ($livewire->activeTab ?? null) === 'semua'),
                Tables\Columns\TextColumn::make('package_name')
                    ->label('Paket')
                    ->searchable()
                    ->wrap()
                    ->limit(32),
                Tables\Columns\IconColumn::make('with_pt')
                    ->label('Dengan PT')
                    ->boolean()
                    ->getStateUsing(fn (MembershipRegistration $record): bool => $record->includesPersonalTrainer())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-minus-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->visible(fn ($livewire): bool => in_array($livewire->activeTab ?? null, ['gym', 'semua'], true)),
                Tables\Columns\TextColumn::make('package_price')
                    ->label('Harga')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MembershipRegistration::paymentStatusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'submitted' => 'info',
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status Keanggotaan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MembershipRegistration::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'contacted' => 'info',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Daftar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Keanggotaan')
                    ->options(MembershipRegistration::statusOptions()),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options(MembershipRegistration::paymentStatusOptions()),
                Tables\Filters\TernaryFilter::make('with_pt')
                    ->label('Dengan PT')
                    ->placeholder('Semua')
                    ->trueLabel('Dengan PT')
                    ->falseLabel('Tanpa PT')
                    ->visible(fn ($livewire): bool => in_array($livewire->activeTab ?? null, ['gym', 'semua'], true)),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Program')
                    ->options([
                        'gym' => 'Gym',
                        'workout' => 'Workout',
                    ])
                    ->visible(fn ($livewire): bool => ($livewire->activeTab ?? null) === 'semua'),
            ])
            ->actions([
                Tables\Actions\Action::make('verify_payment')
                    ->label('Verifikasi Pembayaran')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi pembayaran?')
                    ->modalDescription('Status pembayaran akan menjadi lunas dan keanggotaan member akan diaktifkan. Setelah itu Anda bisa langsung kirim WhatsApp.')
                    ->modalSubmitActionLabel('Ya, verifikasi')
                    ->modalCancelActionLabel('Batal')
                    ->visible(fn (MembershipRegistration $record): bool => in_array($record->payment_status, [
                        MembershipRegistration::PAYMENT_SUBMITTED,
                        MembershipRegistration::PAYMENT_PENDING,
                    ], true))
                    ->action(function (MembershipRegistration $record): void {
                        app(MemberAccountService::class)->verifyPayment($record);
                        $record->refresh();

                        $wa = app(MemberWhatsAppService::class);
                        $url = $wa->paymentVerifiedUrl($record);

                        $notification = Notification::make()
                            ->title('Pembayaran diverifikasi')
                            ->body('Keanggotaan aktif. Kirim WhatsApp untuk mengarahkan member memilih jadwal.')
                            ->success();

                        if ($url) {
                            $notification->actions([
                                NotificationAction::make('kirim_wa')
                                    ->label('Kirim WA ke Member')
                                    ->url($url)
                                    ->openUrlInNewTab()
                                    ->button(),
                            ]);
                        } else {
                            $notification->body('Keanggotaan aktif, tetapi nomor WhatsApp member belum tersedia.');
                        }

                        $notification->persistent()->send();
                    }),
                Tables\Actions\Action::make('wa_payment_verified')
                    ->label('Kirim WA Lunas')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->outlined()
                    ->url(fn (MembershipRegistration $record): ?string => app(MemberWhatsAppService::class)->paymentVerifiedUrl($record))
                    ->openUrlInNewTab()
                    ->visible(fn (MembershipRegistration $record): bool => $record->payment_status === MembershipRegistration::PAYMENT_VERIFIED
                        && app(MemberWhatsAppService::class)->hasPhone($record)),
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
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['activeMemberPackages', 'packageChanges'])
            ->latest('created_at');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembershipRegistrations::route('/'),
            'view' => Pages\ViewMembershipRegistration::route('/{record}'),
            'edit' => Pages\EditMembershipRegistration::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    protected static function programFields(): array
    {
        return [
            Forms\Components\TextInput::make('type')
                ->label('Program')
                ->disabled(),
            Forms\Components\TextInput::make('package_name')
                ->label('Paket')
                ->disabled(),
            Forms\Components\TextInput::make('package_slug')
                ->label('Kode Paket')
                ->disabled()
                ->dehydrated(false)
                ->visible(false),
            Forms\Components\TextInput::make('package_price')
                ->label('Harga')
                ->disabled(),
        ];
    }

    protected static function memberFields(): array
    {
        return [
            Forms\Components\TextInput::make('first_name')->label('Nama Depan')->disabled(),
            Forms\Components\TextInput::make('last_name')->label('Nama Belakang')->disabled(),
            Forms\Components\TextInput::make('email')->label('Email')->disabled(),
            Forms\Components\TextInput::make('phone')->label('Telepon')->disabled(),
            Forms\Components\DatePicker::make('birth_date')->label('Tanggal Lahir')->disabled(),
            Forms\Components\TextInput::make('gender')->label('Jenis Kelamin')->disabled(),
            Forms\Components\TextInput::make('age')->label('Usia')->disabled(),
            Forms\Components\TextInput::make('height_cm')->label('Tinggi (cm)')->disabled(),
            Forms\Components\TextInput::make('weight_kg')->label('Berat (kg)')->disabled(),
            Forms\Components\Textarea::make('address')->label('Alamat')->disabled()->columnSpanFull(),
            Forms\Components\TextInput::make('city')->label('Kota/Kabupaten')->disabled(),
            Forms\Components\TextInput::make('province')->label('Provinsi')->disabled(),
            Forms\Components\TextInput::make('postal_code')->label('Kode Pos')->disabled(),
            Forms\Components\Textarea::make('need_for_exercise')->label('Kebutuhan Latihan')->disabled()->columnSpanFull(),
        ];
    }

    protected static function historyFields(): array
    {
        return [
            Forms\Components\TextInput::make('has_illness')->label('Riwayat Penyakit')->disabled(),
            Forms\Components\Textarea::make('illness_description')->label('Penjelasan Penyakit')->disabled()->columnSpanFull(),
            Forms\Components\TextInput::make('under_doctor_supervision')->label('Pengawasan Dokter')->disabled(),
            Forms\Components\TextInput::make('has_injury')->label('Riwayat Cedera')->disabled(),
            Forms\Components\Textarea::make('injury_description')->label('Penjelasan Cedera')->disabled()->columnSpanFull(),
            Forms\Components\TextInput::make('injury_recurrence')->label('Pola Kekambuhan')->disabled(),
            Forms\Components\Textarea::make('previous_sports')->label('Olahraga Sebelumnya')->disabled()->columnSpanFull(),
        ];
    }
}
