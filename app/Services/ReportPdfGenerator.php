<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class ReportPdfGenerator
{
    private array $pages = [];
    private string $currentStream = '';
    private float $y = 750.0;
    private const PAGE_W = 612.0; // US Letter 8.5 in
    private const PAGE_H = 792.0; // US Letter 11 in
    private const MARGIN_X = 44.0;

    public function generate(array $data): string
    {
        $this->pages = [];
        $this->startPage();

        // Top Press Black Header Banner + Holy Orange Accent Bar
        $this->fillRect(0, self::PAGE_H - 92, self::PAGE_W, 92, 0.067, 0.067, 0.075);
        $this->fillRect(0, self::PAGE_H - 96, self::PAGE_W, 4, 0.969, 0.525, 0.106);

        $this->text(self::MARGIN_X, self::PAGE_H - 36, 'HOLY INFANT PRINTING PRESS CO.', 'F2', 16, 1, 1, 1);
        $this->text(self::MARGIN_X, self::PAGE_H - 54, 'Business Intelligence, Sales & Inventory Report', 'F1', 10.5, 0.969, 0.525, 0.106);
        $this->text(self::MARGIN_X, self::PAGE_H - 72, 'G/F Paper Tree, Bolton Street, Davao City', 'F1', 9, 0.72, 0.72, 0.76);

        $periodLabel = 'Period: ' . $data['period_label'];
        $generatedLabel = 'Generated: ' . Carbon::now()->format('M d, Y g:i A');
        $this->textRight(self::PAGE_W - self::MARGIN_X, self::PAGE_H - 40, $periodLabel, 'F2', 9.5, 1, 1, 1);
        $this->textRight(self::PAGE_W - self::MARGIN_X, self::PAGE_H - 56, $generatedLabel, 'F1', 8.5, 0.75, 0.75, 0.78);
        $this->textRight(self::PAGE_W - self::MARGIN_X, self::PAGE_H - 70, 'Prepared for: ' . ($data['prepared_for'] ?? 'Owner'), 'F1', 8.5, 0.75, 0.75, 0.78);

        $this->y = self::PAGE_H - 122;

        // 1. Executive KPI Summary Grid (2 rows x 4 boxes)
        $this->sectionHeading('Executive KPI Summary');
        $s = $data['summary'];
        $kpis = [
            ['Gross Sales', $this->money($s['gross_sales']), $s['order_count'] . ' orders'],
            ['Collection Rate', $s['collection_rate'] . '%', 'AOV ' . $this->money($s['aov'])],
            ['Cash Collected', $this->money($s['cash_collected']), 'Physical drawer'],
            ['E-Wallet Collected', $this->money($s['ewallet_collected']), 'GCash / Maya / Banks'],
            ['Outstanding Balance', $this->money($s['outstanding']), $s['unpaid_count'] . ' unpaid/partial'],
            ['Completion Rate', $s['completion_rate'] . '%', $s['completed_count'] . ' of ' . $s['order_count'] . ' done'],
            ['Inventory Valuation', $this->money($s['inventory_value']), 'Current stock value'],
            ['Low / Out of Stock', count($data['lowStock']) . ' items', 'Needs restock'],
        ];

        $gap = 10.0;
        $boxW = (self::PAGE_W - (2 * self::MARGIN_X) - (3 * $gap)) / 4.0;
        $boxH = 52.0;

        for ($row = 0; $row < 2; $row++) {
            $this->ensureSpace($boxH + 14);
            $boxY = $this->y - $boxH;
            for ($col = 0; $col < 4; $col++) {
                $item = $kpis[$row * 4 + $col];
                $bx = self::MARGIN_X + $col * ($boxW + $gap);
                $this->fillRect($bx, $boxY, $boxW, $boxH, 0.97, 0.97, 0.98);
                $this->strokeRect($bx, $boxY, $boxW, $boxH, 0.86, 0.86, 0.88);
                $this->text($bx + 8, $boxY + 37, $item[0], 'F1', 7.8, 0.43, 0.43, 0.46);
                $this->text($bx + 8, $boxY + 21, $item[1], 'F2', 11, 0.07, 0.07, 0.08);
                $this->text($bx + 8, $boxY + 8, $item[2], 'F1', 7.5, 0.48, 0.48, 0.52);
            }
            $this->y = $boxY - 12;
        }
        $this->y -= 6;

        // 2. Collections by Payment Method
        $this->sectionHeading('Collections by Payment Method');
        $reconRows = array_map(fn ($r) => [
            $r['method'],
            $r['txns'] . ' txns',
            $this->money($r['amount']),
        ], $data['reconciliation']);
        $this->drawTable(
            ['Payment Method', 'Transactions', 'Total Collected'],
            $reconRows,
            [240, 140, 144],
            ['L', 'C', 'R']
        );

        // 3. Sales by Order Channel
        $this->sectionHeading('Sales by Order Channel');
        $chanRows = array_map(fn ($c) => [
            $c['channel'],
            $c['count'] . ' orders',
            $c['pct'] . '%',
            $this->money($c['revenue']),
        ], $data['channelBi']);
        $this->drawTable(
            ['Channel', 'Orders', 'Share', 'Revenue'],
            $chanRows,
            [180, 110, 90, 144],
            ['L', 'C', 'C', 'R']
        );

        // 4. Revenue by Printing Service
        $this->sectionHeading('Revenue by Printing Service');
        if (empty($data['servicesRevenue'])) {
            $this->ensureSpace(24);
            $this->text(self::MARGIN_X, $this->y - 12, 'No service sales recorded in this period.', 'F1', 9.5, 0.45, 0.45, 0.5);
            $this->y -= 28;
        } else {
            $svcRows = array_map(fn ($sv) => [
                $sv['name'],
                $sv['pct'] . '%',
                $this->money($sv['amount']),
            ], $data['servicesRevenue']);
            $this->drawTable(
                ['Printing Service', 'Relative Share', 'Revenue'],
                $svcRows,
                [280, 100, 144],
                ['L', 'C', 'R']
            );
        }

        // 5. Operational Reports Summary
        if (! empty($data['operational'])) {
            $op = $data['operational'];
            $pipe = $op['pipeline'];
            $this->sectionHeading('Operational Reports Summary');
            $this->drawTable(
                ['Operational Metric', 'Value', 'Notes'],
                [
                    ['Print Pipeline (Pending / In Prod / Ready / Done)', "{$pipe['Pending']} / {$pipe['In Production']} / {$pipe['Ready for Pickup']} / {$pipe['Completed']}", 'Voided: ' . $pipe['Voided'] . ' (' . $op['void_rate'] . '%)'],
                    ['Discount Card Usage', $op['discount_card_count'] . ' orders', 'Total Discounts: ' . $this->money($op['total_discount_given'])],
                    ['Inventory Movements (Usage / Restock / Adj)', "{$op['movements']['Usage']} / {$op['movements']['Restock']} / {$op['movements']['Adjustment']}", 'Digital stock log'],
                    ['Re-Supply Orders (Pending / Conf / Ship / Done)', "{$op['po']['Pending']} / {$op['po']['Confirmed']} / {$op['po']['Ready to Ship']} / {$op['po']['Completed']}", 'PO Value: ' . $this->money($op['po']['TotalValue'])],
                ],
                [230, 114, 180],
                ['L', 'C', 'R']
            );
        }

        // 6. Materials Needing Restock
        $this->sectionHeading('Materials Needing Restock');
        if (empty($data['lowStock'])) {
            $this->ensureSpace(24);
            $this->text(self::MARGIN_X, $this->y - 12, 'All tracked inventory materials are currently healthy.', 'F1', 9.5, 0.09, 0.55, 0.25);
            $this->y -= 28;
        } else {
            $stockRows = array_map(fn ($m) => [
                $m['name'],
                $m['current_stock'] . ' ' . $m['unit'],
                $m['min_stock'] . ' ' . $m['unit'],
                $m['status'],
            ], $data['lowStock']);
            $this->drawTable(
                ['Material', 'Current Stock', 'Min Stock', 'Status'],
                $stockRows,
                [234, 95, 95, 100],
                ['L', 'R', 'R', 'C']
            );
        }

        $this->finishPage();

        return $this->compilePdf();
    }

    public function generateStaffRecords(array $data): string
    {
        $this->pages = [];
        $this->startPage();

        // Header Banner
        $this->fillRect(0, self::PAGE_H - 92, self::PAGE_W, 92, 0.067, 0.067, 0.075);
        $this->fillRect(0, self::PAGE_H - 96, self::PAGE_W, 4, 0.969, 0.525, 0.106);

        $this->text(self::MARGIN_X, self::PAGE_H - 36, 'HOLY INFANT PRINTING PRESS CO.', 'F2', 16, 1, 1, 1);
        $this->text(self::MARGIN_X, self::PAGE_H - 54, 'Staff Completed Print Tasks Record', 'F1', 10.5, 0.969, 0.525, 0.106);
        $this->text(self::MARGIN_X, self::PAGE_H - 72, 'G/F Paper Tree, Bolton Street, Davao City', 'F1', 9, 0.72, 0.72, 0.76);

        $scopeLabel = 'Staff: ' . ($data['user']->name ?? 'Staff');
        $this->textRight(self::PAGE_W - self::MARGIN_X, self::PAGE_H - 40, 'Period: ' . $data['period_label'], 'F2', 9.5, 1, 1, 1);
        $this->textRight(self::PAGE_W - self::MARGIN_X, self::PAGE_H - 56, $scopeLabel, 'F1', 8.5, 0.75, 0.75, 0.78);
        $this->textRight(self::PAGE_W - self::MARGIN_X, self::PAGE_H - 70, 'Generated: ' . Carbon::now()->format('M d, Y g:i A'), 'F1', 8.5, 0.75, 0.75, 0.78);

        $this->y = self::PAGE_H - 122;

        // Summary KPIs
        $this->sectionHeading('Summary');
        $gap = 12.0;
        $boxW = (self::PAGE_W - (2 * self::MARGIN_X) - $gap) / 2.0;
        $boxH = 48.0;
        $boxY = $this->y - $boxH;

        $summaryBoxes = [
            ['Completed Tasks', (string) $data['stats']['completed_count'] . ' jobs'],
            ['Total Quantity Printed', (string) $data['stats']['total_units'] . ' units'],
        ];
        foreach ($summaryBoxes as $i => $b) {
            $bx = self::MARGIN_X + $i * ($boxW + $gap);
            $this->fillRect($bx, $boxY, $boxW, $boxH, 0.97, 0.97, 0.98);
            $this->strokeRect($bx, $boxY, $boxW, $boxH, 0.86, 0.86, 0.88);
            $this->text($bx + 10, $boxY + 32, $b[0], 'F1', 8.5, 0.43, 0.43, 0.46);
            $this->text($bx + 10, $boxY + 13, $b[1], 'F2', 13, 0.07, 0.07, 0.08);
        }
        $this->y = $boxY - 22;

        // Completed Tasks Table
        $this->sectionHeading('Completed Print Tasks');
        if (empty($data['records'])) {
            $this->text(self::MARGIN_X, $this->y - 12, 'No completed print tasks found for this filter.', 'F1', 9.5, 0.45, 0.45, 0.5);
            $this->y -= 28;
        } else {
            $rows = array_map(fn ($r) => [
                $r['id'],
                $r['completed_date'] ?? ($r['created_date'] ?? '-'),
                $r['customer_name'],
                $r['service_name'] . ' (' . $r['size_specs'] . ')',
                (string) $r['quantity'],
                $r['assigned_staff_name'] ?? '-',
            ], $data['records']);

            $this->drawTable(
                ['Order ID', 'Completed', 'Customer', 'Service & Specs', 'Qty', 'Staff'],
                $rows,
                [66, 72, 102, 158, 38, 88],
                ['L', 'C', 'L', 'L', 'R', 'L']
            );
        }

        $this->finishPage();

        return $this->compilePdf();
    }

    private function startPage(): void
    {
        $this->currentStream = '';
        $this->y = self::PAGE_H - 56;
    }

    private function finishPage(): void
    {
        // Subtle footer
        $pageNum = count($this->pages) + 1;
        $this->strokeLine(self::MARGIN_X, 36, self::PAGE_W - self::MARGIN_X, 36, 0.88, 0.88, 0.90);
        $this->text(self::MARGIN_X, 22, 'Holy Infant Printing Press Co. - Internal Management Report (Non-BIR)', 'F1', 8, 0.5, 0.5, 0.54);
        $this->textRight(self::PAGE_W - self::MARGIN_X, 22, 'Page ' . $pageNum, 'F1', 8, 0.5, 0.5, 0.54);
        $this->pages[] = $this->currentStream;
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->y - $needed < 54) {
            $this->finishPage();
            $this->startPage();
        }
    }

    private function sectionHeading(string $title): void
    {
        $this->ensureSpace(34);
        $this->fillRect(self::MARGIN_X, $this->y - 14, 4, 14, 0.969, 0.525, 0.106);
        $this->text(self::MARGIN_X + 10, $this->y - 11, $title, 'F2', 11.5, 0.07, 0.07, 0.08);
        $this->y -= 24;
    }

    private function drawTable(array $headers, array $rows, array $widths, array $aligns): void
    {
        $rowH = 22.0;
        $tableW = array_sum($widths);
        $this->ensureSpace($rowH * 2 + 10);

        // Header row
        $hy = $this->y - $rowH;
        $this->fillRect(self::MARGIN_X, $hy, $tableW, $rowH, 0.94, 0.94, 0.95);
        $this->strokeRect(self::MARGIN_X, $hy, $tableW, $rowH, 0.85, 0.85, 0.87);

        $cx = self::MARGIN_X;
        foreach ($headers as $i => $h) {
            $this->drawCellText($h, $cx, $hy + 7, $widths[$i], $aligns[$i] ?? 'L', 'F2', 8.5, 0.25, 0.25, 0.28);
            $cx += $widths[$i];
        }
        $this->y = $hy;

        foreach ($rows as $rIdx => $row) {
            if ($this->y - $rowH < 54) {
                $this->finishPage();
                $this->startPage();
            }
            $ry = $this->y - $rowH;
            if ($rIdx % 2 === 1) {
                $this->fillRect(self::MARGIN_X, $ry, $tableW, $rowH, 0.985, 0.985, 0.99);
            }
            $this->strokeLine(self::MARGIN_X, $ry, self::MARGIN_X + $tableW, $ry, 0.90, 0.90, 0.92);

            $cx = self::MARGIN_X;
            foreach ($row as $i => $val) {
                $this->drawCellText((string) $val, $cx, $ry + 7, $widths[$i], $aligns[$i] ?? 'L', 'F1', 9, 0.12, 0.12, 0.14);
                $cx += $widths[$i];
            }
            $this->y = $ry;
        }

        $this->y -= 16;
    }

    private function drawCellText(string $str, float $x, float $y, float $w, string $align, string $font, float $size, float $r, float $g, float $b): void
    {
        $clean = $this->cleanText($str);
        if (strlen($clean) > 46) {
            $clean = substr($clean, 0, 43) . '...';
        }
        if ($align === 'R') {
            $this->textRight($x + $w - 8, $y, $clean, $font, $size, $r, $g, $b);
        } elseif ($align === 'C') {
            $approxW = strlen($clean) * ($size * 0.48);
            $this->text($x + max(6, ($w - $approxW) / 2), $y, $clean, $font, $size, $r, $g, $b);
        } else {
            $this->text($x + 8, $y, $clean, $font, $size, $r, $g, $b);
        }
    }

    private function money(float $amount): string
    {
        return 'PHP ' . number_format($amount, 2);
    }

    private function cleanText(string $text): string
    {
        $text = str_replace(['₱', '—', '–', '·', '×'], ['PHP ', '-', '-', '-', 'x'], $text);
        return preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
    }

    private function escape(string $text): string
    {
        $clean = $this->cleanText($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    private function text(float $x, float $y, string $text, string $font, float $size, float $r, float $g, float $b): void
    {
        $esc = $this->escape($text);
        $this->currentStream .= sprintf("BT /%s %.2f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n", $font, $size, $r, $g, $b, $x, $y, $esc);
    }

    private function textRight(float $rightX, float $y, string $text, string $font, float $size, float $r, float $g, float $b): void
    {
        $clean = $this->cleanText($text);
        $approxW = strlen($clean) * ($size * ($font === 'F2' ? 0.53 : 0.49));
        $this->text(max(self::MARGIN_X, $rightX - $approxW), $y, $clean, $font, $size, $r, $g, $b);
    }

    private function fillRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): void
    {
        $this->currentStream .= sprintf("q %.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f Q\n", $r, $g, $b, $x, $y, $w, $h);
    }

    private function strokeRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): void
    {
        $this->currentStream .= sprintf("q %.3f %.3f %.3f RG 0.7 w %.2f %.2f %.2f %.2f re S Q\n", $r, $g, $b, $x, $y, $w, $h);
    }

    private function strokeLine(float $x1, float $y1, float $x2, float $y2, float $r, float $g, float $b): void
    {
        $this->currentStream .= sprintf("q %.3f %.3f %.3f RG 0.7 w %.2f %.2f m %.2f %.2f l S Q\n", $r, $g, $b, $x1, $y1, $x2, $y2);
    }

    private function compilePdf(): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageObjIds = [];
        $nextId = 5;
        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0f %.0f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_W,
                self::PAGE_H,
                $contentId
            );
            $pageObjIds[] = $pageId . ' 0 R';
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageObjIds) . '] /Count ' . count($pageObjIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
