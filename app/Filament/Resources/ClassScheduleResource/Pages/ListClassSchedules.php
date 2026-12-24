<?php

namespace App\Filament\Resources\ClassScheduleResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\ClassScheduleResource;
use App\Services\ClassScheduleLifecycleService;
use App\Support\MembershipPackage;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListClassSchedules extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = ClassScheduleResource::class;

    protected static ?string $pollingInterval = '5s';

    public function getSubheading(): string|Htmlable|null
    {
        $parts = [];

        foreach (MembershipPackage::types() as $type => $config) {
            $existing = ClassScheduleResource::getModel()::query()
                ->where('type', $type)
                ->orderByDesc('week_start_date')
                ->first();
            $label = $config['label'] ?? $type;

            if ($existing) {
                $parts[] = "{$label}: sudah ada ({$existing->week_label}) — ubah via Edit";
            } else {
                $parts[] = "{$label}: belum ada — buat jadwal baru";
            }
        }

        return new HtmlString(implode(' · ', $parts));
    }

    protected function getHeaderActions(): array
    {
        $lifecycle = app(ClassScheduleLifecycleService::class);

        if (! $lifecycle->canCreateAny()) {
            return [];
        }

        $remaining = implode(', ', $lifecycle->creatableTypeOptions());

        return [
            Actions\CreateAction::make()
                ->label('Buat Jadwal 7 Hari')
                ->tooltip("Hanya untuk program yang belum punya jadwal: {$remaining}. Yang sudah ada, gunakan Edit."),
        ];
    }
}
