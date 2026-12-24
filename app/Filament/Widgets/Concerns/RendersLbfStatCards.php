<?php

namespace App\Filament\Widgets\Concerns;

use Illuminate\Contracts\View\View;

trait RendersLbfStatCards
{
    /**
     * @return list<array{
     *     label: string,
     *     value: string|int,
     *     hint?: string|null,
     *     icon?: string|null,
     *     tone?: string,
     *     url?: string|null
     * }>
     */
    abstract protected function getCards(): array;

    public function render(): View
    {
        return view('filament.widgets.lbf-stats-overview', $this->getViewData());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'heading' => $this->getHeading(),
            'description' => $this->getDescription(),
            'cards' => $this->getCards(),
            'pollingInterval' => $this->getStatsPollingInterval(),
        ];
    }

    protected function getHeading(): ?string
    {
        return null;
    }

    protected function getDescription(): ?string
    {
        return null;
    }

    protected function getStatsPollingInterval(): ?string
    {
        return '20s';
    }
}
