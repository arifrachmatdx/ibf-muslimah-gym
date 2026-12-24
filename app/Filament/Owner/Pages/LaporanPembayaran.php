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

class LaporanPembayaran extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static string $view = 'filament.owner.pages.laporan-pembayaran';

    protected static ?string $navigationLabel = 'Laporan Pembayaran';

    protected static ?string $title = 'Laporan Pembayaran';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 3;

    public string $period = 'this_month';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $paymentStatus = MembershipRegistration::PAYMENT_VERIFIED;

    public ?string $source = null;

    public bool $showAdvanced = true;

    public function mount(): void
    {
        $this->period = 'this_month';
        [$from, $to] = app(OwnerReportService::class)->resolvePaymentPeriod('this_month');
        $this->dateFrom = $from->toDateString();
        $this->dateTo = $to->toDateString();
    }

    public function setPeriod(string $period): void
    {
        if (! array_key_exists($period, OwnerReportService::PAYMENT_PRESETS)) {
            return;
        }

        $this->period = $period;

        if ($period !== 'custom') {
            [$from, $to] = app(OwnerReportService::class)->resolvePaymentPeriod($period);
            $this->dateFrom = $from->toDateString();
            $this->dateTo = $to->toDateString();
        }
    }

    public function toggleAdvanced(): void
    {
        $this->showAdvanced = ! $this->showAdvanced;
    }

    public function getRowsProperty()
    {
        return app(OwnerReportService::class)->payments(
            $this->period,
            $this->period === 'custom' ? $this->dateFrom : null,
            $this->period === 'custom' ? $this->dateTo : null,
            $this->paymentStatus ?: null,
            $this->source ?: null,
        );
    }

    public function getPeriodLabelProperty(): string
    {
        return OwnerReportService::PAYMENT_PRESETS[$this->period] ?? $this->period;
    }

    public function getPeriodRangeLabelProperty(): string
    {
        try {
            [$from, $to] = app(OwnerReportService::class)->resolvePaymentPeriod(
                $this->period,
                $this->dateFrom,
                $this->dateTo,
            );
        } catch (\Throwable) {
            return 'Tanggal belum lengkap';
        }

        if ($from->isSameDay($to)) {
            return $from->translatedFormat('d M Y');
        }

        return $from->translatedFormat('d M Y').' s/d '.$to->translatedFormat('d M Y');
    }

    public function getTotalAmountProperty(): int
    {
        return (int) $this->rows->sum('amount');
    }

    public function getQuickPeriodsProperty(): array
    {
        return [
            'today' => ['label' => 'Hari ini', 'hint' => 'Hanya hari ini'],
            'this_month' => ['label' => 'Bulan ini', 'hint' => 'Dari tanggal 1'],
            'this_year' => ['label' => 'Tahun ini', 'hint' => 'Januari–Desember'],
            'last_year' => ['label' => '1 tahun terakhir', 'hint' => '12 bulan ke belakang'],
            'custom' => ['label' => 'Pilih tanggal sendiri', 'hint' => 'Atur tanggal awal & akhir'],
        ];
    }

    protected function exportFilename(string $extension): string
    {
        return 'pembayaran-'.Str::slug($this->periodLabel).'-'.now()->format('Ymd-His').'.'.$extension;
    }

    public function exportExcel(): BinaryFileResponse
    {
        $rows = $this->rows;
        PanelActivityLogger::log('Export Excel Laporan Pembayaran', properties: [
            'count' => $rows->count(),
            'period' => $this->periodLabel,
        ], event: 'export', logName: 'owner');

        return Excel::download(
            new OwnerReportExport(
                $rows,
                ['Jenis', 'Nama', 'Email', 'Paket', 'Nominal', 'Status bayar', 'Diajukan', 'Sudah dicek'],
                fn ($item) => [
                    $item['source'],
                    $item['name'],
                    $item['email'],
                    $item['package'],
                    'Rp '.number_format($item['amount'], 0, ',', '.'),
                    $item['payment_status_label'],
                    optional($item['submitted_at'])->translatedFormat('d M Y H:i'),
                    optional($item['verified_at'])->translatedFormat('d M Y H:i') ?: '-',
                ],
                'Laporan pembayaran — '.$this->periodLabel,
                $this->periodRangeLabel.' · '.$rows->count().' pembayaran · total Rp '.number_format($this->totalAmount, 0, ',', '.')
            ),
            $this->exportFilename('xlsx')
        );
    }

    public function exportPdf(): StreamedResponse
    {
        $rows = $this->rows;
        PanelActivityLogger::log('Export PDF Laporan Pembayaran', properties: [
            'count' => $rows->count(),
            'period' => $this->periodLabel,
        ], event: 'export', logName: 'owner');

        $pdf = Pdf::loadView('exports.owner-pembayaran-pdf', [
            'rows' => $rows,
            'periodLabel' => $this->periodLabel.' ('.$this->periodRangeLabel.')',
            'totalAmount' => $this->totalAmount,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print($pdf->output()),
            $this->exportFilename('pdf')
        );
    }
}
