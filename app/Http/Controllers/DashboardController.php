<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Services\ShopStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $allOrders = Order::all();
        $activeOrders = Order::active();
        $allPayments = Payment::all();
        $inventory = InventoryItem::all();
        $todayStr = Carbon::today()->toDateString();

        $todayPayments = array_values(array_filter(
            $allPayments,
            fn ($p) => str_starts_with($p['paid_date'] ?? '', $todayStr)
        ));

        $todaySales = array_sum(array_column($todayPayments, 'amount'));
        $grossRevenue = array_sum(array_column($activeOrders, 'total_amount'));
        $allTimeCollected = array_sum(array_column($allPayments, 'amount'));
        $outstandingBalance = array_sum(array_map(fn ($o) => max(0, $o['total_amount'] - $o['amount_paid']), $activeOrders));
        $collectionRate = $grossRevenue > 0 ? round(($allTimeCollected / $grossRevenue) * 100, 1) : 0;
        $avgOrderValue = count($activeOrders) > 0 ? round($grossRevenue / count($activeOrders), 2) : 0;

        $activeJobCount = count(array_filter($activeOrders, fn ($o) => in_array($o['job_status'], ['Pending', 'In Production'], true)));
        $readyCount = count(array_filter($activeOrders, fn ($o) => $o['job_status'] === 'Ready for Pickup'));
        $pendingCount = count(array_filter($activeOrders, fn ($o) => $o['job_status'] === 'Pending'));
        $inProdCount = count(array_filter($activeOrders, fn ($o) => $o['job_status'] === 'In Production'));
        $completedCount = count(array_filter($activeOrders, fn ($o) => $o['job_status'] === 'Completed'));
        $voidedOrders = array_values(array_filter($allOrders, fn ($o) => $o['job_status'] === 'Voided'));
        $voidedCount = count($voidedOrders);
        $voidedValue = array_sum(array_column($voidedOrders, 'total_amount'));
        $voidRate = count($allOrders) > 0 ? round(($voidedCount / count($allOrders)) * 100, 1) : 0;
        $completionRate = count($activeOrders) > 0 ? round(($completedCount / count($activeOrders)) * 100, 1) : 0;

        $lowStockItems = array_values(array_filter($inventory, fn ($i) => in_array($i['status'], ['Low Stock', 'Out of Stock'], true)));
        $outStockCount = count(array_filter($inventory, fn ($i) => $i['status'] === 'Out of Stock'));
        $healthyStockCount = count(array_filter($inventory, fn ($i) => $i['status'] === 'In Stock'));
        $inventoryHealth = count($inventory) > 0 ? round(($healthyStockCount / count($inventory)) * 100, 1) : 100;
        $inventoryValue = array_sum(array_map(fn ($i) => ($i['current_stock'] ?? 0) * ($i['unit_cost'] ?? 0), $inventory));

        $methods = [
            'Cash' => '#111113',
            'GCash' => '#2563EB',
            'Maya' => '#16A34A',
            'MariBank' => '#F7861B',
            'GoTyme' => '#0891B2',
        ];
        $paymentPool = $user->hasRole(User::ROLE_OWNER) ? $allPayments : $todayPayments;
        $poolTotal = array_sum(array_column($paymentPool, 'amount'));
        $collections = [];
        foreach ($methods as $method => $color) {
            $mRows = array_filter($paymentPool, fn ($p) => $p['method'] === $method);
            $sum = array_sum(array_column($mRows, 'amount'));
            $collections[] = [
                'method' => $method,
                'count' => count($mRows),
                'amount' => $sum,
                'pct' => $poolTotal > 0 ? round(($sum / $poolTotal) * 100) : 0,
                'color' => $color,
            ];
        }

        $channelColors = [
            'Walk-in' => '#111113',
            'Facebook' => '#2563EB',
            'Phone' => '#F7861B',
            'Email' => '#0891B2',
        ];
        $channelBi = [];
        foreach ($channelColors as $ch => $color) {
            $chOrders = array_filter($activeOrders, fn ($o) => ($o['channel'] ?? '') === $ch);
            $rev = array_sum(array_column($chOrders, 'total_amount'));
            $channelBi[] = [
                'channel' => $ch,
                'count' => count($chOrders),
                'revenue' => $rev,
                'pct' => $grossRevenue > 0 ? round(($rev / $grossRevenue) * 100) : 0,
                'color' => $color,
            ];
        }

        $svcMap = [];
        foreach ($activeOrders as $o) {
            $name = $o['service_name'] ?: 'Custom Print';
            if (! isset($svcMap[$name])) {
                $svcMap[$name] = ['name' => $name, 'count' => 0, 'revenue' => 0.0];
            }
            $svcMap[$name]['count']++;
            $svcMap[$name]['revenue'] += $o['total_amount'];
        }
        usort($svcMap, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);
        $topServices = array_slice($svcMap, 0, 5);
        $maxSvcRev = ! empty($topServices) ? $topServices[0]['revenue'] : 0;
        foreach ($topServices as &$ts) {
            $ts['pct'] = $maxSvcRev > 0 ? round(($ts['revenue'] / $maxSvcRev) * 100) : 0;
        }
        unset($ts);

        $pendingPos = array_values(array_filter(PurchaseOrder::all(), fn ($po) => $po['status'] === 'Pending'));
        $pendingDiscounts = array_values(array_filter($allOrders, fn ($o) => ($o['discount_status'] ?? 'none') === 'pending'));
        $pendingVoids = array_values(array_filter($allOrders, fn ($o) => ! empty($o['void_requested']) && $o['job_status'] !== 'Voided'));
        $pendingAdjustments = StockAdjustment::pending();

        $todayExpectedCash = array_sum(array_map(fn ($p) => ($p['method'] ?? '') === 'Cash' ? (float) $p['amount'] : 0, $todayPayments));
        $todayEwalletTotal = array_sum(array_map(fn ($p) => ($p['method'] ?? '') !== 'Cash' ? (float) $p['amount'] : 0, $todayPayments));
        $cashClosings = app(ShopStore::class)->read()['cash_closings'] ?? [];
        $todayClosing = collect($cashClosings)->firstWhere('closing_date', $todayStr);

        return view('pages.dashboard', [
            'user' => $user,
            'orders' => array_slice($allOrders, 0, 8),
            'allActiveOrders' => $activeOrders,
            'allPayments' => $allPayments,
            'voidedOrders' => $voidedOrders,
            'cashClosings' => array_slice($cashClosings, 0, 10),
            'todayExpectedCash' => round($todayExpectedCash, 2),
            'todayEwalletTotal' => round($todayEwalletTotal, 2),
            'todayClosing' => $todayClosing,
            'inventory' => $inventory,
            'lowStockItems' => $lowStockItems,
            'collections' => $collections,
            'channelBi' => $channelBi,
            'topServices' => $topServices,
            'auditLogs' => AuditLog::latest(8),
            'stats' => [
                'today_sales' => $todaySales,
                'gross_revenue' => $grossRevenue,
                'total_collected' => $allTimeCollected,
                'outstanding' => $outstandingBalance,
                'collection_rate' => $collectionRate,
                'aov' => $avgOrderValue,
                'completion_rate' => $completionRate,
                'inventory_health' => $inventoryHealth,
                'inventory_value' => $inventoryValue,
                'active_jobs' => $activeJobCount,
                'ready_pickup' => $readyCount,
                'pending_jobs' => $pendingCount,
                'in_prod_jobs' => $inProdCount,
                'completed_jobs' => $completedCount,
                'voided_jobs' => $voidedCount,
                'voided_value' => $voidedValue,
                'void_rate' => $voidRate,
                'low_stock' => count($lowStockItems),
                'out_stock' => $outStockCount,
                'healthy_stock' => $healthyStockCount,
                'total_skus' => count($inventory),
                'total_orders' => count($activeOrders),
                'total_customers' => count(Customer::all()),
            ],
            'approvals' => [
                'pos' => $pendingPos,
                'discounts' => $pendingDiscounts,
                'voids' => $pendingVoids,
                'adjustments' => $pendingAdjustments,
                'total' => count($pendingPos) + count($pendingDiscounts) + count($pendingVoids) + count($pendingAdjustments),
            ],
        ]);
    }

    public function submitCashBalancing(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:250'],
        ]);

        $store = app(ShopStore::class);
        $state = $store->read();
        $todayStr = Carbon::today()->toDateString();

        $todayPayments = array_filter($state['payments'] ?? [], fn ($p) => str_starts_with($p['paid_date'] ?? '', $todayStr));
        $expectedCash = round(array_sum(array_map(fn ($p) => ($p['method'] ?? '') === 'Cash' ? (float) $p['amount'] : 0, $todayPayments)), 2);
        $ewalletTotal = round(array_sum(array_map(fn ($p) => ($p['method'] ?? '') !== 'Cash' ? (float) $p['amount'] : 0, $todayPayments)), 2);
        $actualCash = round((float) $data['actual_cash'], 2);
        $variance = round($actualCash - $expectedCash, 2);
        $status = abs($variance) < 0.01 ? 'Balanced' : ($variance < 0 ? 'Short' : 'Over');

        $id = $store->nextCode($state, 'closing', 'CLS-', 4);
        $entry = [
            'id' => $id,
            'closing_date' => $todayStr,
            'submitted_by' => $request->user()->name,
            'expected_cash' => $expectedCash,
            'actual_cash' => $actualCash,
            'variance' => $variance,
            'status' => $status,
            'ewallet_total' => $ewalletTotal,
            'grand_total' => round($expectedCash + $ewalletTotal, 2),
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'submitted_at' => Carbon::now()->format('M d, Y · g:i A'),
        ];

        array_unshift($state['cash_closings'], $entry);
        $varSign = $variance > 0 ? '+' : '';
        AuditLog::record(
            $state,
            $request->user()->name,
            $request->user()->roleShort(),
            'Submitted Cash Balancing',
            "{$id} · {$status} (Expected ₱" . number_format($expectedCash, 2) . ' / Actual ₱' . number_format($actualCash, 2) . " · {$varSign}₱" . number_format($variance, 2) . ')'
        );
        $store->write($state);

        return back()->with('success', "End-of-day cash balancing ({$id}) submitted to Owner — Status: {$status}.");
    }
}
