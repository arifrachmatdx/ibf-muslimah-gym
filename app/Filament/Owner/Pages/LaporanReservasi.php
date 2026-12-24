<?php

namespace App\Filament\Owner\Pages;

use App\Exports\OwnerReportExport;
use App\Models\MembershipRegistration;
use App\Services\OwnerReportService;
use App\Support\PanelActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanReservasi extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string $view = 'filament.owner.pages.laporan-reservasi';

    protected static ?string $navigationLabel = 'Laporan Reservasi';

    protected static ?string $title = 'Laporan Reservasi';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    public string $period = 'this_month';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $status = null;

    public ?string $paymentStatus = MembershipRegistration::PAYMENT_VERIFIED;

    public ?string $type = null;

    public bool $showAdvanced = true;

    public function mount(): void
    {
        $this->applyPeriod('this_month');
    }

    public function setPeriod(string $period): void
    {
        $this->applyPeriod($period);
    }

    protected function applyPeriod(string $period): void
    {
        $presets = $this->quickPeriods;
        if (! array_key_exists($period, $presets) && $period !== 'custom') {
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
            'this_year' => [now()->startOfYear(), now()->endOfYear()],
            'last_30' => [now()->subDays(30)->startOfDay(), now()->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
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
            'today' => ['label' => 'Hari ini', 'hint' => 'Daftar masuk hari ini'],
            'this_week' => ['label' => 'Minggu ini', 'hint' => 'Senin–Minggu'],
            'this_month' => ['label' => 'Bulan ini', 'hint' => 'Dari tanggal 1'],
            'last_30' => ['label' => '30 hari terakhir', 'hint' => 'Sebulan ke belakang'],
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

    public function getRowsProperty()
    {
        return app(OwnerReportService::class)->reservations(
            $this->dateFrom,
            $this->dateTo,
            $this->status ?: null,
            $this->paymentStatus ?: null,
            $this->type ?: null,
        );
    }

    public function exportExcel(): BinaryFileResponse
    {
        $rows = $this->rows;
        PanelActivityLogger::log('Export Excel Laporan Reservasi', properties: [
            'count' => $rows->count(),
            'period' => $this->periodLabel,
        ], event: 'export', logName: 'owner');

        return Excel::download(
            new OwnerReportExport(
                $rows,
                ['Nama', 'Email', 'No. WA', 'Program', 'Paket', 'Harga', 'Status daftar', 'Status bayar', 'Kapan daftar'],
                fn ($item) => [
                    $item->name,
                    $item->email,
                    $item->phone,
                    $item->type_label,
                    $item->package_name,
                    $item->formatted_price,
                    $item->status_label,
                    $item->payment_status_label,
                    optional($item->created_at)->translatedFormat('d M Y H:i'),
                ],
                'Laporan reservasi — '.$this->periodLabel,
                $this->periodRangeLabel.' · '.$rows->count().' data'
            ),
            'reservasi-'.Str::slug($this->periodLabel).'-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $rows = $this->rows;
        PanelActivityLogger::log('Export PDF Laporan Reservasi', properties: [
            'count' => $rows->count(),
            'period' => $this->periodLabel,
        ], event: 'export', logName: 'owner');

        $pdf = Pdf::loadView('exports.owner-reservasi-pdf', [
            'rows' => $rows,
            'filters' => [
                'period' => $this->periodLabel,
                'range' => $this->periodRangeLabel,
            ],
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print($pdf->output()),
            'reservasi-'.Str::slug($this->periodLabel).'-'.now()->format('Ymd-His').'.pdf'
        );
    }
}
