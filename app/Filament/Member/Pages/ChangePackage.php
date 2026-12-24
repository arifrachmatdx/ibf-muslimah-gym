<?php

namespace App\Filament\Member\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Models\MemberPackage;
use App\Models\MembershipPackageChange;
use App\Services\PackageChangeService;
use App\Support\MembershipPackage;
use App\Support\PhpUploadLimit;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\ActionSize;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ChangePackage extends Page implements HasForms
{
    use InteractsWithForms;
    use RefreshesOnRealtimeEvent;

    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';

    protected static string $view = 'filament.member.pages.change-package';

    protected static ?string $navigationLabel = 'Kelola Paket';

    protected static ?string $title = 'Kelola Paket';

    protected static ?string $navigationGroup = 'Keanggotaan Saya';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->hasVerifiedMembership();
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public function mount(): void
    {
        $service = app(PackageChangeService::class);
        $user = auth()->user();

        if ($user?->membershipRegistration) {
            $service->ensureInitialPackage($user->membershipRegistration);
        }

        $addTypes = $user ? $service->availableTypesForAdd($user) : [];
        $activePackages = $user ? $service->activePackagesFor($user) : collect();
        $changeable = $activePackages->filter(fn (MemberPackage $pkg) => $service->canChangePackage($pkg));

        $defaultAction = count($addTypes) > 0
            ? MembershipPackageChange::REQUEST_ADD
            : MembershipPackageChange::REQUEST_CHANGE;

        $this->form->fill([
            'request_type' => $defaultAction,
            'target_member_package_id' => $changeable->first()?->id,
            'type' => null,
            'package_slug' => null,
            'with_pt' => false,
        ]);
    }

    protected function getForms(): array
    {
        return [
            'form',
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Perpanjang paket yang masa aktifnya habis, tambah program lain, atau ganti paket di bulan aktivasi yang sama.';
    }

    public function getRegistration()
    {
        return auth()->user()?->membershipRegistration;
    }

    /**
     * @return Collection<int, MemberPackage>
     */
    public function getActivePackagesProperty(): Collection
    {
        $user = auth()->user();

        if (! $user) {
            return collect();
        }

        return app(PackageChangeService::class)->activePackagesFor($user);
    }

    public function getPendingChangeProperty()
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        return app(PackageChangeService::class)->pendingFor($user);
    }

    public function getExpiredPackagesProperty(): Collection
    {
        $user = auth()->user();

        if (! $user) {
            return collect();
        }

        return app(PackageChangeService::class)->expiredPackagesFor($user);
    }

    public function getRenewableTypesProperty(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        return app(PackageChangeService::class)->renewableTypesFor($user);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ajukan Paket')
                    ->description('Perpanjang paket yang sudah habis, tambah program lain, atau ganti paket aktif di bulan yang sama.')
                    ->schema([
                        Forms\Components\Radio::make('request_type')
                            ->label('Jenis pengajuan')
                            ->options(function (): array {
                                $user = auth()->user();
                                $service = app(PackageChangeService::class);
                                $options = [];

                                if ($user && count($service->availableTypesForAdd($user)) > 0) {
                                    $renewable = $service->renewableTypesFor($user);
                                    $options[MembershipPackageChange::REQUEST_ADD] = count($renewable) > 0
                                        ? 'Perpanjang / Tambah Paket'
                                        : 'Tambah Paket';
                                }

                                if ($user && $service->activePackagesFor($user)
                                    ->filter(fn (MemberPackage $pkg) => $service->canChangePackage($pkg))
                                    ->isNotEmpty()) {
                                    $options[MembershipPackageChange::REQUEST_CHANGE] = 'Ganti Paket';
                                }

                                return $options;
                            })
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state): void {
                                $set('type', null);
                                $set('package_slug', null);
                                $set('with_pt', false);

                                if ($state === MembershipPackageChange::REQUEST_CHANGE) {
                                    $user = auth()->user();
                                    $service = app(PackageChangeService::class);
                                    $changeable = $user
                                        ? $service->activePackagesFor($user)
                                            ->filter(fn (MemberPackage $pkg) => $service->canChangePackage($pkg))
                                        : collect();
                                    $set('target_member_package_id', $changeable->first()?->id);
                                    $set('type', $changeable->first()?->type);
                                } else {
                                    $set('target_member_package_id', null);
                                }
                            }),
                        Forms\Components\Select::make('target_member_package_id')
                            ->label('Paket yang diganti')
                            ->options(function (): array {
                                $user = auth()->user();

                                if (! $user) {
                                    return [];
                                }

                                $service = app(PackageChangeService::class);

                                return $service->activePackagesFor($user)
                                    ->mapWithKeys(function (MemberPackage $pkg) use ($service): array {
                                        $suffix = $service->canChangePackage($pkg)
                                            ? ''
                                            : ' (beda bulan — tidak dapat diganti)';

                                        return [$pkg->id => $pkg->type_label.' — '.$pkg->package_name.$suffix];
                                    })
                                    ->all();
                            })
                            ->required(fn (Get $get): bool => $get('request_type') === MembershipPackageChange::REQUEST_CHANGE)
                            ->visible(fn (Get $get): bool => $get('request_type') === MembershipPackageChange::REQUEST_CHANGE)
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(function (Forms\Set $set, $state): void {
                                $pkg = $state ? MemberPackage::query()->find($state) : null;
                                $set('type', $pkg?->type);
                                $set('package_slug', null);
                                $set('with_pt', false);
                            })
                            ->helperText(function (Get $get): ?string {
                                $id = $get('target_member_package_id');

                                if (! $id) {
                                    return 'Ganti paket hanya diproses jika masih di bulan yang sama dengan aktivasi paket.';
                                }

                                $pkg = MemberPackage::query()->find($id);
                                $service = app(PackageChangeService::class);

                                if ($pkg && ! $service->canChangePackage($pkg)) {
                                    return 'Paket ini diaktifkan di bulan berbeda. Pembukuan sudah tutup — ganti paket tidak dapat diajukan.';
                                }

                                return 'Ganti paket hanya diproses jika masih di bulan yang sama dengan aktivasi paket.';
                            }),
                        Forms\Components\Select::make('type')
                            ->label('Program')
                            ->options(function (Get $get): array {
                                $user = auth()->user();
                                $service = app(PackageChangeService::class);

                                if ($get('request_type') === MembershipPackageChange::REQUEST_ADD) {
                                    return $user ? $service->availableTypesForAdd($user) : [];
                                }

                                $targetId = $get('target_member_package_id');
                                $target = $targetId ? MemberPackage::query()->find($targetId) : null;

                                if (! $target) {
                                    return [];
                                }

                                return [$target->type => MembershipPackage::types()[$target->type]['label'] ?? $target->type];
                            })
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled(fn (Get $get): bool => $get('request_type') === MembershipPackageChange::REQUEST_CHANGE)
                            ->dehydrated()
                            ->afterStateUpdated(function (Forms\Set $set): void {
                                $set('package_slug', null);
                                $set('with_pt', false);
                            }),
                        Forms\Components\Select::make('package_slug')
                            ->label('Paket')
                            ->options(fn (Get $get): array => $this->packageOptionsForType(
                                $get('type'),
                                $get('request_type'),
                                $get('target_member_package_id')
                            ))
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled(fn (Get $get): bool => blank($get('type')))
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('with_pt', false)),
                        Forms\Components\Toggle::make('with_pt')
                            ->label('Tambah Personal Trainer (+'.MembershipPackage::formatPrice(MembershipPackage::ptAddonPrice()).')')
                            ->visible(function (Get $get): bool {
                                $type = $get('type');
                                $slug = $get('package_slug');

                                if (! $type || ! $slug) {
                                    return false;
                                }

                                $package = MembershipPackage::find($type, $slug);

                                return $package ? MembershipPackage::allowsPtAddon($package) : false;
                            })
                            ->live(),
                        Forms\Components\Placeholder::make('price_preview')
                            ->label('Total bayar')
                            ->content(function (Get $get): string {
                                $type = $get('type');
                                $slug = $get('package_slug');

                                if (! $type || ! $slug) {
                                    return '—';
                                }

                                $package = MembershipPackage::find($type, $slug);

                                if (! $package) {
                                    return '—';
                                }

                                $withPt = (bool) $get('with_pt') && MembershipPackage::allowsPtAddon($package);

                                return MembershipPackage::displayName($package, $withPt)
                                    .' — '.MembershipPackage::formatPrice(
                                        MembershipPackage::resolvePrice($package, $withPt)
                                    );
                            }),
                        Forms\Components\Placeholder::make('payment_info')
                            ->label('Transfer ke')
                            ->content(fn (): string => sprintf(
                                '%s — %s a.n. %s. %s',
                                config('payment.bank_name'),
                                config('payment.account_number'),
                                config('payment.account_name'),
                                config('payment.instructions')
                            )),
                        Forms\Components\FileUpload::make('payment_proof')
                            ->label('Bukti Transfer')
                            ->required()
                            ->disk('local')
                            ->directory('tmp/package-change-proofs')
                            ->visibility('private')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                            ->maxSize(PhpUploadLimit::maxKilobytes())
                            ->helperText('JPG/PNG/PDF, maks. '.PhpUploadLimit::maxMegabytes().' MB.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function submitAction(): Action
    {
        return Action::make('submit')
            ->label('Kirim Pengajuan')
            ->color('primary')
            ->size(ActionSize::Large)
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-exclamation-triangle')
            ->modalHeading('Yakin ingin mengganti paket?')
            ->modalDescription('Paket yang sedang aktif akan hangus jika dilanjutkan.')
            ->modalSubmitActionLabel('Ya, Lanjutkan')
            ->modalCancelActionLabel('Batal')
            ->modalHidden(fn (): bool => ($this->data['request_type'] ?? null) !== MembershipPackageChange::REQUEST_CHANGE)
            ->action(fn () => $this->submit());
    }

    public function submit(): void
    {
        $user = auth()->user();
        $registration = $this->getRegistration();

        if (! $user || ! $registration) {
            Notification::make()
                ->title('Data keanggotaan tidak ditemukan')
                ->danger()
                ->send();

            return;
        }

        if ($this->pendingChange) {
            Notification::make()
                ->title('Pengajuan masih menunggu verifikasi')
                ->warning()
                ->send();

            return;
        }

        try {
            $data = $this->form->getState();
        } catch (ValidationException $exception) {
            throw $exception;
        }

        $requestType = $data['request_type'] ?? MembershipPackageChange::REQUEST_ADD;
        $type = $data['type'] ?? null;
        $slug = $data['package_slug'] ?? null;
        $withPt = (bool) ($data['with_pt'] ?? false);
        $proofPath = $data['payment_proof'] ?? null;
        $targetId = isset($data['target_member_package_id']) ? (int) $data['target_member_package_id'] : null;

        if (is_array($proofPath)) {
            $proofPath = $proofPath[0] ?? null;
        }

        try {
            $service = app(PackageChangeService::class);

            if ($requestType === MembershipPackageChange::REQUEST_ADD) {
                $service->submitAdd($user, (string) $type, (string) $slug, $withPt, (string) $proofPath);
            } else {
                $service->submitChange(
                    $user,
                    (int) $targetId,
                    (string) $type,
                    (string) $slug,
                    $withPt,
                    (string) $proofPath
                );
            }

            $addTypes = $service->availableTypesForAdd($user);
            $this->form->fill([
                'request_type' => count($addTypes) > 0
                    ? MembershipPackageChange::REQUEST_ADD
                    : MembershipPackageChange::REQUEST_CHANGE,
                'target_member_package_id' => null,
                'type' => null,
                'package_slug' => null,
                'with_pt' => false,
                'payment_proof' => null,
            ]);

            Notification::make()
                ->title('Pengajuan terkirim')
                ->body('Menunggu verifikasi admin. Setelah disetujui, masa aktif paket baru dimulai.')
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Tidak dapat mengajukan')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Terjadi kesalahan.')
                ->danger()
                ->send();
        }
    }

    /**
     * @return array<string, string>
     */
    private function packageOptionsForType(?string $type, ?string $requestType, mixed $targetId): array
    {
        if (! $type) {
            return [];
        }

        $service = app(PackageChangeService::class);
        $options = [];
        $target = $requestType === MembershipPackageChange::REQUEST_CHANGE && $targetId
            ? MemberPackage::query()->find($targetId)
            : null;

        foreach (MembershipPackage::packages($type) as $package) {
            $slug = $package['slug'];

            if ($target
                && ! MembershipPackage::allowsPtAddon($package)
                && $service->isSameAsPackage($target, $type, $slug, false)) {
                continue;
            }

            $options[$slug] = MembershipPackage::displayName($package)
                .' — '.MembershipPackage::formatPrice((int) $package['price']);
        }

        return $options;
    }
}
