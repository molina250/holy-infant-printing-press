<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Services\ShopStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CashBalancingController extends Controller
{
    public function index(Request $request): View
    {
        $selectedDate = trim((string) $request->query('date', Carbon::today()->toDateString()));
        try {
            $selectedDate = Carbon::parse($selectedDate)->toDateString();
        } catch (\Throwable) {
            $selectedDate = Carbon::today()->toDateString();
        }

        $allPayments = Payment::all();
        $dayPayments = array_values(array_filter(
            $allPayments,
            fn ($p) => str_starts_with($p['paid_date'] ?? '', $selectedDate)
        ));

        $methods = [
            'Cash' => '#111113',
            'GCash' => '#2563EB',
            'Maya' => '#16A34A',
            'MariBank' => '#F7861B',
            'GoTyme' => '#0891B2',
        ];

        $grandTotal = round(array_sum(array_column($dayPayments, 'amount')), 2);
        $breakdown = [];
        foreach ($methods as $method => $color) {
            $rows = array_filter($dayPayments, fn ($p) => ($p['method'] ?? '') === $method);
            $sum = round(array_sum(array_column($rows, 'amount')), 2);
            $breakdown[] = [
                'method' => $method,
                'count' => count($rows),
                'amount' => $sum,
                'pct' => $grandTotal > 0 ? round(($sum / $grandTotal) * 100, 1) : 0,
                'color' => $color,
            ];
        }

        $expectedCash = round(array_sum(array_map(fn ($p) => ($p['method'] ?? '') === 'Cash' ? (float) $p['amount'] : 0, $dayPayments)), 2);
        $ewalletTotal = round(array_sum(array_map(fn ($p) => ($p['method'] ?? '') !== 'Cash' ? (float) $p['amount'] : 0, $dayPayments)), 2);

        $cashClosings = app(ShopStore::class)->read()['cash_closings'] ?? [];
        $dateClosing = collect($cashClosings)->firstWhere('closing_date', $selectedDate);

        return view('pages.cash-balancing', [
            'user' => $request->user(),
            'selectedDate' => $selectedDate,
            'dayPayments' => $dayPayments,
            'breakdown' => $breakdown,
            'expectedCash' => $expectedCash,
            'ewalletTotal' => $ewalletTotal,
            'grandTotal' => $grandTotal,
            'dateClosing' => $dateClosing,
            'cashClosings' => $cashClosings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'closing_date' => ['required', 'date'],
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:250'],
        ]);

        $dateStr = Carbon::parse($data['closing_date'])->toDateString();
        $store = app(ShopStore::class);
        $state = $store->read();

        $dayPayments = array_filter($state['payments'] ?? [], fn ($p) => str_starts_with($p['paid_date'] ?? '', $dateStr));
        $expectedCash = round(array_sum(array_map(fn ($p) => ($p['method'] ?? '') === 'Cash' ? (float) $p['amount'] : 0, $dayPayments)), 2);
        $ewalletTotal = round(array_sum(array_map(fn ($p) => ($p['method'] ?? '') !== 'Cash' ? (float) $p['amount'] : 0, $dayPayments)), 2);
        $actualCash = round((float) $data['actual_cash'], 2);
        $variance = round($actualCash - $expectedCash, 2);
        $status = abs($variance) < 0.01 ? 'Balanced' : ($variance < 0 ? 'Short' : 'Over');

        $id = $store->nextCode($state, 'closing', 'CLS-', 4);
        $entry = [
            'id' => $id,
            'closing_date' => $dateStr,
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
            "{$id} ({$dateStr}) · {$status} (Expected ₱" . number_format($expectedCash, 2) . ' / Actual ₱' . number_format($actualCash, 2) . " · {$varSign}₱" . number_format($variance, 2) . ')'
        );
        $store->write($state);

        return redirect()->route('cash-balancing', ['date' => $dateStr])
            ->with('success', "Cash balancing ({$id}) submitted to Owner — Status: {$status}.");
    }
}
