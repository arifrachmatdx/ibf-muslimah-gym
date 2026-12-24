<?php

namespace App\Filament\Concerns;

/**
 * Soft Livewire refresh when realtime notification arrives (no full page reload).
 */
trait RefreshesOnRealtimeEvent
{
    public function getListeners(): array
    {
        $parent = method_exists(parent::class, 'getListeners')
            ? parent::getListeners()
            : (property_exists($this, 'listeners') ? $this->listeners : []);

        return array_merge($parent, [
            'filament-realtime-refresh' => '$refresh',
        ]);
    }
}
