<?php

namespace App\Filament\Owner\Pages;

use App\Exports\OwnerReportExport;
use App\Models\Trainer;
use App\Services\OwnerReportService;
use App\Support\PanelActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanJadwal extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static string $view = 'filament.owner.pages.laporan-jadwal';

    protected static ?string $navigationLabel = 'Laporan Jadwal';

    protected static ?string $title = 'Laporan Jadwal';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 2;

    public string $period = 'this_week';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $type = null;

    public ?string $trainerId = null;

    public ?string $published = null;

    public bool $showAdvanced = false;

    public function mount(): void
    {
        $this->applyPeriod('this_week');
    }

    public function setPeriod(string $period): void
    {
        $this->applyPeriod($period);
    }

    protected function applyPeriod(string $period): void
    {
        if (! array_key_exists($period, $this->quickPeriods) && $period !== 'custom') {
            return;
        }

        $this->period = $period;

        if ($period === 'custom') {
            return;
        }

        [$from, $to] = match ($period) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'this_week' => [now()->startOfWeek(), now()->endOfWeek()],
            'this_month' => [now()->startOfMonth(), now()->endOfMonth()],
            'next_week' => [now()->addWeek()->startOfWeek(), now()->addWeek()->endOfWeek()],
            default => [now()->startOfWeek(), now()->endOfWeek()],
        };

        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    public function toggleAdvanced(): void
    {
        $this->showAdvanced = ! $this->showAdvanced;
    }

    public function getQuickPeriodsProperty(): array
    {
        return [
            'today' => ['label' => 'Hari ini', 'hint' => 'Sesi hari ini saja'],
            'this_week' => ['label' => 'Minggu ini', 'hint' => 'Senin–Minggu'],
            'next_week' => ['label' => 'Minggu depan', 'hint' => 'Jadwal minggu berikutnya'],
            'this_month' => ['label' => 'Bulan ini', 'hint' => 'Dari tanggal 1'],
            'custom' => ['label' => 'Pilih tanggal sendiri', 'hint' => 'Atur tanggal awal & akhir'],
        ];
    }

    public function getPeriodLabelProperty(): string
    {
        return $this->quickPeriods[$this->period]['label'] ?? $this->period;
    }

    public function getPeriodRangeLabelProperty(): string
    {
        if (! $this->dateFrom || ! $this->dateTo) {
            return 'Tanggal belum diisi';
        }

        $from = \Illuminate\Support\Carbon::parse($this->dateFrom);
        $to = \Illuminate\Support\Carbon::parse($this->dateTo);

        if ($from->isSameDay($to)) {
            return $from->translatedFormat('d M Y');
        }

        return $from->translatedFormat('d M Y').' s/d '.$to->translatedFormat('d M Y');
    }

    public function getTrainersProperty()
    {
        return Trainer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    public function getRowsProperty()
    {
        $published = $this->published;
        $publishedBool = ($published === null || $published === '')
            ? null
            : (bool) (int) $published;

        return app(OwnerReportService::class)->schedules(
            $this->dateFrom,
            $this->dateTo,
            $this->type ?: null,
            $this->trainerId ? (int) $this->trainerId : null,
            $publishedBool,
        );
    }

    public function exportExcel(): BinaryFileResponse
    {
        $rows = $this->rows;
        PanelActivityLogger::log('Export Excel Laporan Jadwal', properties: [
            'count' => $rows->count(),
            'period' => $this->periodLabel,
        ], event: 'export', logName: 'owner');

        return Excel::download(
            new OwnerReportExport(
                $rows,
                ['Tanggal', 'Jam', 'Kelas', 'Program', 'Paket', 'Coach', 'Kapasitas', 'Booking aktif', 'Status workout', 'Published?'],
                fn ($item) => [
                    optional($item->session_date)->translatedFormat('d M Y'),
                    $item->time_range,
                    $item->class_name,
                    $item->schedule?->type_label,
                    $item->schedule?->package_name,
                    $item->trainer?->name ?? 'Belum di-assign',
                    $item->capacity,
                    $item->activeBookings->count(),
                    $item->workout_status,
                    $item->schedule?->is_published ? 'Ya' : 'Belum',
                ],
                'Laporan jadwal — '.$this->periodLabel,
                $this->periodRangeLabel.' · '.$rows->count().' sesi'
            ),
            'jadwal-'.Str::slug($this->periodLabel).'-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $rows = $this->rows;
        PanelActivityLogger::log('Export PDF Laporan Jadwal', properties: [
            'count' => $rows->count(),
            'period' => $this->periodLabel,
        ], event: 'export', logName: 'owner');

        $pdf = Pdf::loadView('exports.owner-jadwal-pdf', [
            'rows' => $rows,
            'filters' => [
                'period' => $this->periodLabel,
                'range' => $this->periodRangeLabel,
            ],
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print($pdf->output()),
            'jadwal-'.Str::slug($this->periodLabel).'-'.now()->format('Ymd-His').'.pdf'
        );
    }
}
