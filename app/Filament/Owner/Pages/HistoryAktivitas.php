<?php

namespace App\Filament\Owner\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Spatie\Activitylog\Models\Activity;

class HistoryAktivitas extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static string $view = 'filament.owner.pages.history-aktivitas';

    protected static ?string $navigationLabel = 'History Aktivitas';

    protected static ?string $title = 'History Aktivitas';

    protected static ?string $navigationGroup = 'Audit';

    protected static ?int $navigationSort = 4;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'log_name' => null,
            'date_from' => now()->subDays(14)->toDateString(),
            'date_to' => now()->toDateString(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('log_name')
                    ->label('Panel')
                    ->options([
                        'admin' => 'Admin',
                        'owner' => 'Owner',
                        'pt' => 'PT',
                    ])
                    ->placeholder('Semua'),
                DatePicker::make('date_from')->label('Dari Tanggal')->native(false)->displayFormat('d M Y'),
                DatePicker::make('date_to')->label('Sampai Tanggal')->native(false)->displayFormat('d M Y'),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function getRowsProperty()
    {
        $filters = $this->form->getState();

        return Activity::query()
            ->with('causer')
            ->whereIn('log_name', ['admin', 'owner', 'pt'])
            ->when($filters['log_name'] ?? null, fn ($q, $name) => $q->where('log_name', $name))
            ->when($filters['date_from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->limit(200)
            ->get();
    }
}
