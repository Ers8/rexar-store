<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Menyusun laporan penjualan Owner dalam format Excel (.xlsx) yang siap dibaca:
 * sheet "Ringkasan" berisi KPI & komposisi, sheet "Transaksi" berisi detail transaksi selesai.
 */
class OwnerReportExcel
{
    private const CURRENCY_FORMAT = '"Rp" #,##0';

    private const DATE_TIME_FORMAT = 'DD/MM/YYYY HH:MM';

    private const COLOR_DARK = '111827';

    private const COLOR_AMBER = 'F59E0B';

    private const COLOR_AMBER_DARK = 'B45309';

    private const COLOR_AMBER_SOFT = 'FEF3C7';

    private const COLOR_AMBER_TEXT = '92400E';

    private const COLOR_BORDER = 'E5E7EB';

    private const COLOR_ROW_ALT = 'F9FAFB';

    private const COLOR_MUTED = '6B7280';

    private const COLOR_GREEN = '047857';

    private const COLOR_BLUE = '0369A1';

    private const COLOR_PURPLE = '6D28D9';

    private const COLOR_RED = 'B91C1C';

    /**
     * @param  Collection<int, Order>  $orders  Transaksi selesai pada periode terpilih (terurut naik).
     * @param  array<string, int>  $statusCounts  Jumlah pesanan per status pada periode terpilih.
     */
    public function build(
        Collection $orders,
        string $periodLabel,
        array $statusCounts = [],
        float $profitMargin = 0.18,
    ): Spreadsheet {
        $orders = $orders->values();
        $storeName = StoreSetting::current()->name ?: 'REXAR STORE';
        $generatedAt = now();

        $count = $orders->count();
        $totalRevenue = (int) $orders->sum('total');
        $profit = (int) round($totalRevenue * $profitMargin);
        $avgOrder = $count > 0 ? (int) round($totalRevenue / $count) : 0;
        $marginPct = (int) round($profitMargin * 100);

        $dateOf = fn (Order $o): Carbon => ($o->paid_at ?? $o->created_at ?? $generatedAt)->copy();

        $bestDay = $orders
            ->groupBy(fn (Order $o) => $dateOf($o)->toDateString())
            ->map(fn ($group, $date) => ['date' => $date, 'total' => (int) $group->sum('total')])
            ->sortByDesc('total')
            ->first();
        $bestDayLabel = $bestDay
            ? Carbon::parse($bestDay['date'])->locale('id')->translatedFormat('d M Y')
            : '-';
        $bestDayTotal = $bestDay['total'] ?? 0;

        $serviceMeta = [
            'topup' => ['label' => 'Top Up Game', 'color' => self::COLOR_AMBER_TEXT],
            'joki' => ['label' => 'Jasa Joki', 'color' => self::COLOR_BLUE],
            'akun' => ['label' => 'JB Akun', 'color' => self::COLOR_PURPLE],
        ];
        $serviceAgg = array_fill_keys(array_keys($serviceMeta), ['count' => 0, 'total' => 0]);
        foreach ($orders as $order) {
            $key = isset($serviceMeta[$order->service_type]) ? $order->service_type : 'topup';
            $serviceAgg[$key]['count']++;
            $serviceAgg[$key]['total'] += (int) $order->total;
        }

        $topProducts = $orders
            ->groupBy('item')
            ->map(fn ($group, $item) => [
                'item' => $item,
                'qty' => $group->count(),
                'total' => (int) $group->sum('total'),
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values();

        $payments = $orders
            ->groupBy('payment_method')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'total' => (int) $group->sum('total'),
            ])
            ->sortByDesc('total')
            ->values();

        $statusRows = [
            ['Selesai', (int) ($statusCounts['SELESAI'] ?? $count), self::COLOR_GREEN],
            ['Pending', (int) ($statusCounts['PENDING'] ?? 0), self::COLOR_AMBER_TEXT],
            ['Diproses', (int) ($statusCounts['DIPROSES'] ?? 0), self::COLOR_BLUE],
            ['Ditolak', (int) ($statusCounts['DITOLAK'] ?? 0), self::COLOR_RED],
            ['Kedaluwarsa', (int) ($statusCounts['KEDALUWARSA'] ?? 0), self::COLOR_MUTED],
        ];
        $statusTotal = array_sum(array_column($statusRows, 1));

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator($storeName)
            ->setLastModifiedBy($storeName)
            ->setTitle("Laporan Penjualan {$periodLabel}")
            ->setDescription("Rekapitulasi laporan penjualan {$storeName} periode {$periodLabel}.");

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan');
        $this->buildSummarySheet(
            $summary,
            $storeName,
            $periodLabel,
            $generatedAt,
            $marginPct,
            $count,
            $totalRevenue,
            $profit,
            $avgOrder,
            $bestDayLabel,
            $bestDayTotal,
            $serviceMeta,
            $serviceAgg,
            $statusRows,
            $statusTotal,
            $topProducts,
            $payments,
        );

        $transactions = $spreadsheet->createSheet();
        $transactions->setTitle('Transaksi');
        $this->buildTransactionsSheet($transactions, $periodLabel, $orders, $count, $totalRevenue);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function buildSummarySheet(
        Worksheet $sheet,
        string $storeName,
        string $periodLabel,
        Carbon $generatedAt,
        int $marginPct,
        int $count,
        int $totalRevenue,
        int $profit,
        int $avgOrder,
        string $bestDayLabel,
        int $bestDayTotal,
        array $serviceMeta,
        array $serviceAgg,
        array $statusRows,
        int $statusTotal,
        Collection $topProducts,
        Collection $payments,
    ): void {
        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setARGB('FF' . self::COLOR_AMBER);

        foreach (['A' => 34, 'B' => 19, 'C' => 21, 'D' => 25, 'E' => 19, 'F' => 23] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        // ===== Header laporan =====
        foreach (['1' => 17, '2' => 31, '3' => 17, '4' => 16, '5' => 8, '6' => 21] as $row => $height) {
            $sheet->getRowDimension($row)->setRowHeight($height);
        }

        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', mb_strtoupper($storeName) . '  •  LAPORAN PENJUALAN');
        $this->font($sheet, 'A1', 9, true, self::COLOR_AMBER_DARK);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', 'Rekapitulasi Laporan Penjualan');
        $this->font($sheet, 'A2', 20, true, self::COLOR_DARK);
        $sheet->getStyle('A2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->mergeCells('A3:F3');
        $sheet->setCellValue('A3', "Periode: {$periodLabel}   •   Dibuat: " . $generatedAt->locale('id')->translatedFormat('d M Y, H:i'));
        $this->font($sheet, 'A3', 9.5, true, self::COLOR_MUTED);
        $sheet->getStyle('A3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->mergeCells('A4:F4');
        $sheet->setCellValue('A4', 'Omset dihitung dari tanggal lunas (fallback tanggal order).');
        $this->font($sheet, 'A4', 8.5, false, self::COLOR_MUTED)->setItalic(true);
        $sheet->getStyle('A4:F4')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->setColor($this->color(self::COLOR_AMBER));

        // ===== Ringkasan KPI =====
        $this->writeSectionHeader($sheet, 'A6:F6', 'Ringkasan Kinerja');

        $sheet->getRowDimension(7)->setRowHeight(19);
        $sheet->getRowDimension(8)->setRowHeight(28);
        $sheet->getRowDimension(9)->setRowHeight(17);
        $sheet->getStyle('A7:F7')->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . self::COLOR_AMBER_SOFT);
        $sheet->getStyle('A8:F9')->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFFFFF');

        $kpis = [
            ['col' => 'A', 'label' => 'Total Omset', 'value' => $totalRevenue, 'fmt' => self::CURRENCY_FORMAT, 'note' => "{$count} transaksi selesai", 'color' => self::COLOR_DARK, 'size' => 13],
            ['col' => 'B', 'label' => 'Estimasi Laba Bersih', 'value' => $profit, 'fmt' => self::CURRENCY_FORMAT, 'note' => "Estimasi {$marginPct}% dari omset", 'color' => self::COLOR_GREEN, 'size' => 13],
            ['col' => 'C', 'label' => 'Rata-rata / Transaksi', 'value' => $avgOrder, 'fmt' => self::CURRENCY_FORMAT, 'note' => "Dari {$count} transaksi", 'color' => self::COLOR_DARK, 'size' => 13],
            ['col' => 'D', 'label' => 'Transaksi Selesai', 'value' => $count, 'fmt' => '0', 'note' => 'Status SELESAI', 'color' => self::COLOR_DARK, 'size' => 13],
            ['col' => 'E', 'label' => 'Hari Terbaik', 'value' => $bestDayLabel, 'fmt' => null, 'note' => $bestDayLabel !== '-' ? 'Puncak omset harian' : 'Belum ada transaksi', 'color' => self::COLOR_DARK, 'size' => 11.5],
            ['col' => 'F', 'label' => 'Omset Hari Terbaik', 'value' => $bestDayTotal, 'fmt' => self::CURRENCY_FORMAT, 'note' => $bestDayLabel !== '-' ? $bestDayLabel : '-', 'color' => self::COLOR_DARK, 'size' => 12],
        ];

        foreach ($kpis as $kpi) {
            $col = $kpi['col'];
            $sheet->setCellValue("{$col}7", mb_strtoupper($kpi['label']));
            $this->font($sheet, "{$col}7", 7.5, true, self::COLOR_AMBER_TEXT);
            $sheet->getStyle("{$col}7")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->setCellValue("{$col}8", $kpi['value']);
            $this->font($sheet, "{$col}8", $kpi['size'], true, $kpi['color']);
            $sheet->getStyle("{$col}8")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);
            if ($kpi['fmt'] !== null) {
                $sheet->getStyle("{$col}8")->getNumberFormat()->setFormatCode($kpi['fmt']);
            }

            $sheet->setCellValue("{$col}9", $kpi['note']);
            $this->font($sheet, "{$col}9", 7.5, false, self::COLOR_MUTED);
            $sheet->getStyle("{$col}9")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);
        }

        $this->applyTableBorders($sheet, 'A7:F9', true);

        // ===== Komposisi layanan & status pesanan =====
        $sheet->getRowDimension(10)->setRowHeight(10);
        $sheet->getRowDimension(11)->setRowHeight(21);
        $sheet->getRowDimension(12)->setRowHeight(21);
        $this->writeSectionHeader($sheet, 'A11:C11', 'Komposisi Layanan');
        $this->writeSectionHeader($sheet, 'D11:F11', 'Status Pesanan');

        $this->writeTableHeaderRow($sheet, 'A12:C12', ['Layanan', 'Transaksi', 'Omset'], [
            'A' => Alignment::HORIZONTAL_LEFT,
            'B' => Alignment::HORIZONTAL_CENTER,
            'C' => Alignment::HORIZONTAL_RIGHT,
        ]);
        $this->writeTableHeaderRow($sheet, 'D12:F12', ['Status', 'Jumlah', 'Persentase'], [
            'D' => Alignment::HORIZONTAL_LEFT,
            'E' => Alignment::HORIZONTAL_CENTER,
            'F' => Alignment::HORIZONTAL_CENTER,
        ]);

        $serviceStart = 13;
        $row = $serviceStart;
        foreach ($serviceMeta as $key => $meta) {
            $sheet->setCellValue("A{$row}", $meta['label']);
            $this->font($sheet, "A{$row}", 9.5, true, $meta['color']);
            $sheet->setCellValue("B{$row}", $serviceAgg[$key]['count']);
            $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('0');
            $sheet->setCellValue("C{$row}", $serviceAgg[$key]['total']);
            $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            $this->styleBodyRow($sheet, "A{$row}:C{$row}", [
                'B' => Alignment::HORIZONTAL_CENTER,
                'C' => Alignment::HORIZONTAL_RIGHT,
            ]);
            $row++;
        }

        $serviceTotalRow = $row;
        $sheet->setCellValue("A{$serviceTotalRow}", 'Total');
        $sheet->setCellValue("B{$serviceTotalRow}", $count);
        $sheet->setCellValue("C{$serviceTotalRow}", $totalRevenue);
        $sheet->getStyle("C{$serviceTotalRow}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        $style = $sheet->getStyle("A{$serviceTotalRow}:C{$serviceTotalRow}");
        $style->getFont()->setBold(true)->setSize(9.5)->setColor($this->color(self::COLOR_DARK));
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF' . self::COLOR_ROW_ALT);
        $style->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->setColor($this->color(self::COLOR_AMBER_DARK));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("B{$serviceTotalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C{$serviceTotalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $this->applyTableBorders($sheet, "A12:C{$serviceTotalRow}");

        $statusRow = 13;
        foreach ($statusRows as [$label, $statusCount, $color]) {
            $share = $statusTotal > 0 ? $statusCount / $statusTotal : 0;
            $sheet->setCellValue("D{$statusRow}", $label);
            $this->font($sheet, "D{$statusRow}", 9.5, true, $color);
            $sheet->setCellValue("E{$statusRow}", $statusCount);
            $sheet->getStyle("E{$statusRow}")->getNumberFormat()->setFormatCode('0');
            $sheet->setCellValue("F{$statusRow}", $share);
            $sheet->getStyle("F{$statusRow}")->getNumberFormat()->setFormatCode('0.0%');
            $this->styleBodyRow($sheet, "D{$statusRow}:F{$statusRow}", [
                'E' => Alignment::HORIZONTAL_CENTER,
                'F' => Alignment::HORIZONTAL_CENTER,
            ]);
            $statusRow++;
        }
        $this->applyTableBorders($sheet, 'D12:F' . ($statusRow - 1));

        $sheet->getRowDimension(18)->setRowHeight(17);
        $sheet->mergeCells('A18:F18');
        $sheet->setCellValue('A18', 'Persentase status dihitung dari seluruh pesanan pada periode terpilih.');
        $this->font($sheet, 'A18', 7.5, false, self::COLOR_MUTED)->setItalic(true);

        // ===== Produk terlaris & metode pembayaran =====
        $sheet->getRowDimension(19)->setRowHeight(10);
        $sheet->getRowDimension(20)->setRowHeight(21);
        $sheet->getRowDimension(21)->setRowHeight(21);
        $this->writeSectionHeader($sheet, 'A20:C20', 'Produk Terlaris (Top 5)');
        $this->writeSectionHeader($sheet, 'D20:F20', 'Metode Pembayaran');

        $this->writeTableHeaderRow($sheet, 'A21:C21', ['Produk', 'Terjual', 'Omset'], [
            'A' => Alignment::HORIZONTAL_LEFT,
            'B' => Alignment::HORIZONTAL_CENTER,
            'C' => Alignment::HORIZONTAL_RIGHT,
        ]);
        $this->writeTableHeaderRow($sheet, 'D21:F21', ['Metode', 'Transaksi', 'Nominal'], [
            'D' => Alignment::HORIZONTAL_LEFT,
            'E' => Alignment::HORIZONTAL_CENTER,
            'F' => Alignment::HORIZONTAL_RIGHT,
        ]);

        $detailRows = max($topProducts->count(), $payments->count(), 1);
        $firstDetailRow = 22;
        for ($i = 0; $i < $detailRows; $i++) {
            $r = $firstDetailRow + $i;
            $sheet->getRowDimension($r)->setRowHeight(26);

            $product = $topProducts->get($i);
            if ($product) {
                $sheet->setCellValue("A{$r}", $product['item']);
                $sheet->setCellValue("B{$r}", $product['qty']);
                $sheet->setCellValue("C{$r}", $product['total']);
                $this->font($sheet, "A{$r}", 9, true, self::COLOR_DARK);
                $sheet->getStyle("A{$r}")->getAlignment()->setWrapText(true);
            } elseif ($i === 0) {
                $sheet->setCellValue("A{$r}", 'Belum ada produk terjual');
                $this->font($sheet, "A{$r}", 9, false, self::COLOR_MUTED)->setItalic(true);
            }
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('0');
            $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            $this->styleBodyRow($sheet, "A{$r}:C{$r}", [
                'B' => Alignment::HORIZONTAL_CENTER,
                'C' => Alignment::HORIZONTAL_RIGHT,
            ]);

            $payment = $payments->get($i);
            if ($payment) {
                $sheet->setCellValue("D{$r}", $payment['name']);
                $sheet->setCellValue("E{$r}", $payment['count']);
                $sheet->setCellValue("F{$r}", $payment['total']);
                $this->font($sheet, "D{$r}", 9, true, self::COLOR_DARK);
                $sheet->getStyle("D{$r}")->getAlignment()->setWrapText(true);
            } elseif ($i === 0) {
                $sheet->setCellValue("D{$r}", 'Belum ada pembayaran masuk');
                $this->font($sheet, "D{$r}", 9, false, self::COLOR_MUTED)->setItalic(true);
            }
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode('0');
            $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            $this->styleBodyRow($sheet, "D{$r}:F{$r}", [
                'E' => Alignment::HORIZONTAL_CENTER,
                'F' => Alignment::HORIZONTAL_RIGHT,
            ]);
        }

        $lastDetailRow = $firstDetailRow + $detailRows - 1;
        $this->applyTableBorders($sheet, "A21:C{$lastDetailRow}");
        $this->applyTableBorders($sheet, "D21:F{$lastDetailRow}");

        // ===== Footer =====
        $footerRow = $lastDetailRow + 2;
        $sheet->getRowDimension($footerRow)->setRowHeight(19);
        $sheet->mergeCells("A{$footerRow}:F{$footerRow}");
        $sheet->setCellValue(
            "A{$footerRow}",
            "Dokumen dibuat otomatis oleh Panel Admin {$storeName}.  Estimasi laba bersih memakai margin {$marginPct}% dari total omset."
        );
        $this->font($sheet, "A{$footerRow}", 7.5, false, self::COLOR_MUTED);
        $sheet->getStyle("A{$footerRow}:F{$footerRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$footerRow}:F{$footerRow}")->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)
            ->setColor($this->color(self::COLOR_BORDER));

        // ===== Page setup (siap cetak) =====
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()
            ->setTop(0.45)->setBottom(0.45)->setLeft(0.4)->setRight(0.4)
            ->setHeader(0.2)->setFooter(0.2);
    }

    private function buildTransactionsSheet(
        Worksheet $sheet,
        string $periodLabel,
        Collection $orders,
        int $count,
        int $totalRevenue,
    ): void {
        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setARGB('FF' . self::COLOR_DARK);

        foreach ([
            'A' => 21, 'B' => 19, 'C' => 19, 'D' => 24, 'E' => 17,
            'F' => 16, 'G' => 56, 'H' => 23, 'I' => 19, 'J' => 17,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        // Judul & meta
        $sheet->getRowDimension(1)->setRowHeight(29);
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'Detail Transaksi Selesai');
        $sheet->getStyle('A1:J1')->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . self::COLOR_DARK);
        $this->font($sheet, 'A1', 12.5, true, 'FFFFFF');
        $sheet->getStyle('A1')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setIndent(1);
        $sheet->getStyle('A1:J1')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)
            ->setColor($this->color(self::COLOR_AMBER));

        $sheet->getRowDimension(2)->setRowHeight(21);
        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue(
            'A2',
            "Periode {$periodLabel}   •   {$count} transaksi selesai   •   Total omset Rp " . number_format($totalRevenue, 0, ',', '.')
        );
        $sheet->getStyle('A2:J2')->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . self::COLOR_ROW_ALT);
        $this->font($sheet, 'A2', 9, true, self::COLOR_MUTED);
        $sheet->getStyle('A2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setIndent(1);
        $sheet->getStyle('A2:J2')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)
            ->setColor($this->color(self::COLOR_BORDER));

        // Header tabel
        $sheet->getRowDimension(3)->setRowHeight(25);
        $headers = [
            'A' => ['Kode', Alignment::HORIZONTAL_LEFT],
            'B' => ['Tanggal Order', Alignment::HORIZONTAL_CENTER],
            'C' => ['Tanggal Lunas', Alignment::HORIZONTAL_CENTER],
            'D' => ['Pelanggan', Alignment::HORIZONTAL_LEFT],
            'E' => ['Telepon', Alignment::HORIZONTAL_CENTER],
            'F' => ['Layanan', Alignment::HORIZONTAL_LEFT],
            'G' => ['Item', Alignment::HORIZONTAL_LEFT],
            'H' => ['Metode', Alignment::HORIZONTAL_LEFT],
            'I' => ['Status Pembayaran', Alignment::HORIZONTAL_CENTER],
            'J' => ['Total', Alignment::HORIZONTAL_RIGHT],
        ];
        $sheet->getStyle('A3:J3')->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . self::COLOR_AMBER);
        foreach ($headers as $col => [$label, $align]) {
            $sheet->setCellValue("{$col}3", $label);
            $sheet->getStyle("{$col}3")->getAlignment()
                ->setHorizontal($align)
                ->setVertical(Alignment::VERTICAL_CENTER);
        }
        $this->font($sheet, 'A3:J3', 9, true, self::COLOR_DARK);
        $sheet->getStyle('A3:J3')->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)
            ->setColor($this->color(self::COLOR_AMBER_DARK));

        $serviceNames = ['topup' => 'Top Up Game', 'joki' => 'Jasa Joki', 'akun' => 'JB Akun'];

        $row = 4;
        foreach ($orders as $order) {
            $sheet->getRowDimension($row)->setRowHeight(20);

            $sheet->setCellValue("A{$row}", $order->order_code);
            $this->font($sheet, "A{$row}", 9, true, self::COLOR_AMBER_DARK);

            if ($order->created_at) {
                $sheet->setCellValue("B{$row}", ExcelDate::PHPToExcel($order->created_at));
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode(self::DATE_TIME_FORMAT);
            } else {
                $sheet->setCellValue("B{$row}", '-');
            }

            if ($order->paid_at) {
                $sheet->setCellValue("C{$row}", ExcelDate::PHPToExcel($order->paid_at));
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode(self::DATE_TIME_FORMAT);
            } else {
                $sheet->setCellValue("C{$row}", '-');
            }

            $sheet->setCellValue("D{$row}", $order->customer);
            $sheet->setCellValueExplicit("E{$row}", (string) ($order->phone ?? ''), DataType::TYPE_STRING);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('@');
            $sheet->setCellValue("F{$row}", $serviceNames[$order->service_type] ?? 'Top Up Game');
            $sheet->setCellValue("G{$row}", $order->item);
            $sheet->setCellValue("H{$row}", $order->payment_method);
            $sheet->setCellValue("I{$row}", $order->payment_status ?: '-');
            $sheet->setCellValue("J{$row}", (int) $order->total);
            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);

            $range = "A{$row}:J{$row}";
            $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle($range)->getBorders()->getBottom()
                ->setBorderStyle(Border::BORDER_THIN)
                ->setColor($this->color(self::COLOR_BORDER));

            if ($row % 2 === 0) {
                $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF' . self::COLOR_ROW_ALT);
            }

            $sheet->getStyle("B{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $this->font($sheet, "J{$row}", 9.5, true, self::COLOR_DARK);

            $status = strtoupper((string) $order->payment_status);
            if ($status === 'PAID') {
                $this->font($sheet, "I{$row}", 9, true, self::COLOR_GREEN);
            } elseif ($status === 'PENDING') {
                $this->font($sheet, "I{$row}", 9, true, self::COLOR_AMBER_TEXT);
            } elseif (in_array($status, ['DENY', 'CANCEL', 'FAILURE', 'DITOLAK'], true)) {
                $this->font($sheet, "I{$row}", 9, true, self::COLOR_RED);
            }

            $row++;
        }

        // Baris total
        $totalRow = $row;
        $sheet->getRowDimension($totalRow)->setRowHeight(24);
        $sheet->mergeCells("A{$totalRow}:I{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", "TOTAL ({$periodLabel})");
        $sheet->setCellValue("J{$totalRow}", $totalRevenue);
        $sheet->getStyle("J{$totalRow}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);

        $totalStyle = $sheet->getStyle("A{$totalRow}:J{$totalRow}");
        $totalStyle->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . self::COLOR_AMBER_SOFT);
        $totalStyle->getFont()->setBold(true)->setSize(10)->setColor($this->color(self::COLOR_DARK));
        $totalStyle->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $totalStyle->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_DOUBLE)
            ->setColor($this->color(self::COLOR_AMBER_DARK));
        $totalStyle->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)
            ->setColor($this->color(self::COLOR_BORDER));
        $sheet->getStyle("A{$totalRow}:I{$totalRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
            ->setIndent(1);
        $sheet->getStyle("J{$totalRow}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Filter, freeze, dan pengaturan cetak
        $lastDataRow = max(3, $row - 1);
        $sheet->setAutoFilter("A3:J{$lastDataRow}");
        $sheet->freezePane('A4');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 3);
        $sheet->getPageMargins()
            ->setTop(0.45)->setBottom(0.45)->setLeft(0.35)->setRight(0.35)
            ->setHeader(0.2)->setFooter(0.2);
    }

    private function writeSectionHeader(Worksheet $sheet, string $range, string $title): void
    {
        [$start] = explode(':', $range);
        $sheet->mergeCells($range);
        $sheet->setCellValue($start, $title);
        $this->font($sheet, $range, 10, true, self::COLOR_DARK);
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($range)->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)
            ->setColor($this->color(self::COLOR_AMBER));
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<string, string>  $alignments
     */
    private function writeTableHeaderRow(Worksheet $sheet, string $range, array $labels, array $alignments): void
    {
        $cells = explode(':', $range);
        $startCol = preg_replace('/\d+/', '', $cells[0]);
        $row = (int) preg_replace('/\D+/', '', $cells[0]);

        foreach ($labels as $index => $label) {
            $col = chr(ord($startCol) + $index);
            $sheet->setCellValue("{$col}{$row}", $label);
            $sheet->getStyle("{$col}{$row}")->getAlignment()
                ->setHorizontal($alignments[$col] ?? Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);
        }

        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF' . self::COLOR_DARK);
        $style->getFont()->setBold(true)->setSize(8.5)->setColor($this->color('FFFFFF'));
    }

    /**
     * @param  array<string, string>  $alignments
     */
    private function styleBodyRow(Worksheet $sheet, string $range, array $alignments): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setSize(9.5)->setColor($this->color(self::COLOR_DARK));
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        foreach ($alignments as $col => $align) {
            $firstRow = (int) preg_replace('/\D+/', '', explode(':', $range)[0]);
            $sheet->getStyle("{$col}{$firstRow}")->getAlignment()->setHorizontal($align);
        }
    }

    private function applyTableBorders(Worksheet $sheet, string $range, bool $inside = true): void
    {
        $border = $sheet->getStyle($range)->getBorders();
        $color = $this->color(self::COLOR_BORDER);

        $border->getTop()->setBorderStyle(Border::BORDER_THIN)->setColor($color);
        $border->getBottom()->setBorderStyle(Border::BORDER_THIN)->setColor($color);
        $border->getLeft()->setBorderStyle(Border::BORDER_THIN)->setColor($color);
        $border->getRight()->setBorderStyle(Border::BORDER_THIN)->setColor($color);

        if ($inside) {
            $border->getHorizontal()->setBorderStyle(Border::BORDER_THIN)->setColor($color);
            $border->getVertical()->setBorderStyle(Border::BORDER_THIN)->setColor($color);
        }
    }

    private function font(Worksheet $sheet, string $range, float $size, bool $bold = false, string $hex = self::COLOR_DARK): \PhpOffice\PhpSpreadsheet\Style\Font
    {
        return $sheet->getStyle($range)->getFont()
            ->setSize($size)
            ->setBold($bold)
            ->setColor($this->color($hex));
    }

    private function color(string $hex): Color
    {
        return new Color('FF' . strtoupper(ltrim($hex, '#')));
    }
}
