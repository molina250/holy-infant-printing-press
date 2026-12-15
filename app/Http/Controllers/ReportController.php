<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Services\ReportPdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.reports', $this->buildReportData($request));
    }

    public function download(Request $request, ReportPdfGenerator $pdf): Response
    {
        $data = $this->buildReportData($request);
        $data['prepared_for'] = $request->user()->name;

        $binary = $pdf->generate($data);
        $slug = $data['period'] === 'custom'
            ? ($data['from'] ?: 'start') . '-to-' . ($data['to'] ?: 'end')
            : $data['period'] . '-' . Carbon::today()->toDateString();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="holy-infant-report-' . $slug . '.pdf"',
        ]);
    }

    private function buildReportData(Request $request): array
    {
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $period = $request->query('period', 'all');

        if ($from !== '' || $to !== '') {
            $period = 'custom';
        }

        $today = Carbon::today();
        try {
            $fromDate = $from !== '' ? Carbon::parse($from)->startOfDay() : null;
        } catch (\Throwable) {
            $fromDate = null;
            $from = '';
        }
        try {
            $toDate = $to !== '' ? Carbon::parse($to)->endOfDay() : null;
        } catch (\Throwable) {
            $toDate = null;
            $to = '';
        }

        if ($fromDate && $toDate && $fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
            [$from, $to] = [$fromDate->toDateString(), $toDate->toDateString()];
        }

        $inPeriod = function (?string $dateStr) use ($period, $today, $fromDate, $toDate): bool {
            if ($period === 'all' || ! $dateStr) {
                return true;
            }
            $d = Carbon::parse($dateStr);
            if ($period === 'custom') {
                if ($fromDate && $d->lt($fromDate)) {
                    return false;
                }
                if ($toDate && $d->gt($toDate)) {
                    return false;
                }
                return true;
            }

            return match ($period) {
                'today' => $d->isSameDay($today),
                'week' => $d->greaterThanOrEqualTo($today->copy()->startOfWeek()),
                'month' => $d->isSameMonth($today),
                default => true,
            };
        };

        $allOrdersInPeriod = array_values(array_filter(Order::all(), fn ($o) => $inPeriod($o['created_date'] ?? null)));
        $orders = array_values(array_filter($allOrdersInPeriod, fn ($o) => $o['job_status'] !== 'Voided'));
        $payments = array_values(array_filter(Payment::all(), fn ($p) => $inPeriod($p['paid_date'] ?? null)));
        $inventory = InventoryItem::all();
        $movements = InventoryItem::movements(100);
        $purchaseOrders = PurchaseOrder::all();
        $auditLogs = AuditLog::latest(100);

        $grossSales = array_sum(array_column($orders, 'total_amount'));
        $cashCollected = array_sum(array_map(fn ($p) => $p['method'] === 'Cash' ? $p['amount'] : 0, $payments));
        $ewalletCollected = array_sum(array_map(fn ($p) => $p['method'] !== 'Cash' ? $p['amount'] : 0, $payments));
        $outstanding = array_sum(array_map(fn ($o) => max(0, $o['total_amount'] - $o['amount_paid']), $orders));

        $methods = ['Cash', 'GCash', 'Maya', 'MariBank', 'GoTyme'];
        $reconciliation = [];
        foreach ($methods as $m) {
            $mPayments = array_filter($payments, fn ($p) => $p['method'] === $m);
            $reconciliation[] = [
                'method' => $m,
                'txns' => count($mPayments),
                'amount' => array_sum(array_column($mPayments, 'amount')),
            ];
        }

        // Revenue by service
        $revMap = [];
        foreach ($orders as $o) {
            $svc = $o['service_name'] ?: 'Custom Print';
            $revMap[$svc] = ($revMap[$svc] ?? 0) + $o['total_amount'];
        }
        arsort($revMap);
        $maxRev = ! empty($revMap) ? max($revMap) : 0;
        $palette = ['#F7861B', '#111113', '#FDB813', '#F26A0F', '#6E6E76'];
        $servicesRevenue = [];
        $idx = 0;
        foreach ($revMap as $name => $amt) {
            $servicesRevenue[] = [
                'name' => $name,
                'amount' => $amt,
                'pct' => $maxRev > 0 ? round(($amt / $maxRev) * 100) : 0,
                'color' => $palette[$idx % count($palette)],
            ];
            $idx++;
        }

        // Daily Sales vs Collections Trend (for Line/Bar Graph)
        $dateMap = [];
        foreach ($orders as $o) {
            $d = $o['created_date'] ?? $today->toDateString();
            if (! isset($dateMap[$d])) {
                $dateMap[$d] = ['sales' => 0.0, 'collected' => 0.0];
            }
            $dateMap[$d]['sales'] += $o['total_amount'];
        }
        foreach ($payments as $p) {
            $d = $p['paid_date'] ?? $today->toDateString();
            if (! isset($dateMap[$d])) {
                $dateMap[$d] = ['sales' => 0.0, 'collected' => 0.0];
            }
            $dateMap[$d]['collected'] += $p['amount'];
        }
        ksort($dateMap);
        $trendLabels = [];
        $trendSales = [];
        $trendCollected = [];
        foreach ($dateMap as $dateStr => $vals) {
            $trendLabels[] = Carbon::parse($dateStr)->format('M d');
            $trendSales[] = round($vals['sales'], 2);
            $trendCollected[] = round($vals['collected'], 2);
        }

        // Operational Report Metrics
        $pipeline = [
            'Pending' => count(array_filter($allOrdersInPeriod, fn ($o) => $o['job_status'] === 'Pending')),
            'In Production' => count(array_filter($allOrdersInPeriod, fn ($o) => $o['job_status'] === 'In Production')),
            'Ready for Pickup' => count(array_filter($allOrdersInPeriod, fn ($o) => $o['job_status'] === 'Ready for Pickup')),
            'Completed' => count(array_filter($allOrdersInPeriod, fn ($o) => $o['job_status'] === 'Completed')),
            'Voided' => count(array_filter($allOrdersInPeriod, fn ($o) => $o['job_status'] === 'Voided')),
        ];

        $discountCardOrders = array_filter($orders, fn ($o) => ($o['discount_type'] ?? 'none') === 'discount_card' || ($o['discount_amount'] ?? 0) > 0);
        $totalDiscountGiven = array_sum(array_column($orders, 'discount_amount'));
        $voidRate = count($allOrdersInPeriod) > 0 ? round(($pipeline['Voided'] / count($allOrdersInPeriod)) * 100, 1) : 0;

        $movementCounts = [
            'Usage' => count(array_filter($movements, fn ($m) => $m['type'] === 'Usage')),
            'Restock' => count(array_filter($movements, fn ($m) => $m['type'] === 'Restock')),
            'Adjustment' => count(array_filter($movements, fn ($m) => $m['type'] === 'Adjustment')),
        ];

        $poCounts = [
            'Pending' => count(array_filter($purchaseOrders, fn ($po) => $po['status'] === 'Pending')),
            'Confirmed' => count(array_filter($purchaseOrders, fn ($po) => $po['status'] === 'Confirmed')),
            'Ready to Ship' => count(array_filter($purchaseOrders, fn ($po) => $po['status'] === 'Ready to Ship')),
            'Completed' => count(array_filter($purchaseOrders, fn ($po) => $po['status'] === 'Completed')),
            'TotalValue' => array_sum(array_map(fn ($po) => $po['status'] !== 'Declined' ? $po['total_cost'] : 0, $purchaseOrders)),
        ];

        // Employee Operational Activity Summary
        $empMap = [];
        foreach ($auditLogs as $log) {
            $key = $log['user'];
            if (! isset($empMap[$key])) {
                $empMap[$key] = ['user' => $log['user'], 'role' => $log['role'], 'actions' => 0, 'last_action' => $log['action'], 'last_time' => $log['time']];
            }
            $empMap[$key]['actions']++;
        }
        $employeeActivity = array_values($empMap);

        $lowStock = array_values(array_filter($inventory, fn ($i) => $i['status'] !== 'In Stock'));
        $inventoryValue = array_sum(array_map(fn ($i) => ($i['current_stock'] ?? 0) * ($i['unit_cost'] ?? 0), $inventory));
        $completedCount = $pipeline['Completed'];
        $collectionRate = $grossSales > 0 ? round((($cashCollected + $ewalletCollected) / $grossSales) * 100, 1) : 0;
        $aov = count($orders) > 0 ? round($grossSales / count($orders), 2) : 0;

        $channelColors = ['Walk-in' => '#111113', 'Facebook' => '#2563EB', 'Phone' => '#F7861B', 'Email' => '#0891B2'];
        $channelBi = [];
        foreach ($channelColors as $ch => $color) {
            $chOrders = array_filter($orders, fn ($o) => ($o['channel'] ?? '') === $ch);
            $rev = array_sum(array_column($chOrders, 'total_amount'));
            $channelBi[] = [
                'channel' => $ch,
                'count' => count($chOrders),
                'revenue' => $rev,
                'pct' => $grossSales > 0 ? round(($rev / $grossSales) * 100) : 0,
                'color' => $color,
            ];
        }

        $periodLabel = match ($period) {
            'today' => 'Today (' . $today->format('M d, Y') . ')',
            'week' => 'This Week (' . $today->copy()->startOfWeek()->format('M d') . ' - ' . $today->format('M d, Y') . ')',
            'month' => 'This Month (' . $today->format('F Y') . ')',
            'custom' => ($fromDate ? $fromDate->format('M d, Y') : 'Start') . ' to ' . ($toDate ? $toDate->format('M d, Y') : 'Present'),
            default => 'All Time',
        };

        return [
            'user' => $request->user(),
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'period_label' => $periodLabel,
            'summary' => [
                'gross_sales' => $grossSales,
                'order_count' => count($orders),
                'completed_count' => $completedCount,
                'completion_rate' => count($orders) > 0 ? round(($completedCount / count($orders)) * 100, 1) : 0,
                'collection_rate' => $collectionRate,
                'aov' => $aov,
                'cash_collected' => $cashCollected,
                'ewallet_collected' => $ewalletCollected,
                'outstanding' => $outstanding,
                'unpaid_count' => count(array_filter($orders, fn ($o) => $o['payment_status'] !== 'Paid')),
                'inventory_value' => $inventoryValue,
            ],
            'reconciliation' => $reconciliation,
            'servicesRevenue' => $servicesRevenue,
            'channelBi' => $channelBi,
            'lowStock' => $lowStock,
            'charts' => [
                'trend_labels' => $trendLabels,
                'trend_sales' => $trendSales,
                'trend_collected' => $trendCollected,
                'payment_labels' => array_column($reconciliation, 'method'),
                'payment_values' => array_map(fn ($r) => round($r['amount'], 2), $reconciliation),
                'service_labels' => array_column($servicesRevenue, 'name'),
                'service_values' => array_map(fn ($s) => round($s['amount'], 2), $servicesRevenue),
                'pipeline_labels' => array_keys($pipeline),
                'pipeline_values' => array_values($pipeline),
            ],
            'operational' => [
                'pipeline' => $pipeline,
                'void_rate' => $voidRate,
                'discount_card_count' => count($discountCardOrders),
                'total_discount_given' => $totalDiscountGiven,
                'movements' => $movementCounts,
                'po' => $poCounts,
                'employee_activity' => $employeeActivity,
                'orders_log' => array_slice($allOrdersInPeriod, 0, 15),
            ],
        ];
    }
}
