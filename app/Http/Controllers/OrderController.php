<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'All');
        $paymentFilter = $request->query('payment', 'All');
        $channelFilter = $request->query('channel', 'All');
        $period = $request->query('period', 'all');
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $search = trim((string) $request->query('q', ''));
        $allOrders = Order::all();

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

        $filtered = array_values(array_filter($allOrders, function ($o) use ($statusFilter, $paymentFilter, $channelFilter, $search, $inPeriod) {
            if ($statusFilter !== 'All' && $o['job_status'] !== $statusFilter) {
                return false;
            }
            if ($paymentFilter !== 'All' && $o['payment_status'] !== $paymentFilter) {
                return false;
            }
            if ($channelFilter !== 'All' && ($o['channel'] ?? '') !== $channelFilter) {
                return false;
            }
            if (! $inPeriod($o['created_date'] ?? null)) {
                return false;
            }
            if ($search !== '') {
                $hay = strtolower($o['id'] . ' ' . $o['customer_name'] . ' ' . ($o['customer_phone'] ?? '') . ' ' . $o['service_name'] . ' ' . $o['channel']);
                return str_contains($hay, strtolower($search));
            }
            return true;
        }));

        $counts = [
            'All' => count($allOrders),
            'Pending' => count(array_filter($allOrders, fn ($o) => $o['job_status'] === 'Pending')),
            'In Production' => count(array_filter($allOrders, fn ($o) => $o['job_status'] === 'In Production')),
            'Ready for Pickup' => count(array_filter($allOrders, fn ($o) => $o['job_status'] === 'Ready for Pickup')),
            'Completed' => count(array_filter($allOrders, fn ($o) => $o['job_status'] === 'Completed')),
            'Voided' => count(array_filter($allOrders, fn ($o) => $o['job_status'] === 'Voided')),
        ];

        $nonVoidFiltered = array_filter($filtered, fn ($o) => $o['job_status'] !== 'Voided');
        $summary = [
            'count' => count($filtered),
            'total_value' => array_sum(array_column($nonVoidFiltered, 'total_amount')),
            'total_paid' => array_sum(array_column($nonVoidFiltered, 'amount_paid')),
            'total_balance' => array_sum(array_map(fn ($o) => max(0, $o['total_amount'] - $o['amount_paid']), $nonVoidFiltered)),
        ];

        return view('pages.orders', [
            'user' => $request->user(),
            'orders' => $filtered,
            'counts' => $counts,
            'summary' => $summary,
            'statusFilter' => $statusFilter,
            'paymentFilter' => $paymentFilter,
            'channelFilter' => $channelFilter,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'paymentsByOrder' => Payment::groupedByOrder(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'string'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'keypad_phone' => ['nullable', 'boolean'],
            'customer_phone' => ['required_if:keypad_phone,1', 'nullable', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:120'],
            'channel' => ['required', 'in:Walk-in,Facebook,Phone,Email'],
            'cart_items' => ['nullable', 'string'],
            'service_id' => ['nullable', 'string'],
            'service_name' => ['required_without_all:service_id,cart_items', 'nullable', 'string', 'max:150'],
            'color_mode' => ['nullable', 'in:bw,colored'],
            'size_specs' => ['required_without:cart_items', 'nullable', 'string', 'max:150'],
            'custom_size' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required_without:cart_items', 'nullable', 'numeric', 'min:1'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'design_notes' => ['nullable', 'string', 'max:500'],
            'file_name' => ['nullable', 'string', 'max:180'],
            'file_source' => ['nullable', 'in:Facebook Messenger,Email,Bluetooth,USB / Flash Drive'],
            'pickup_date' => ['nullable', 'string', 'max:80'],
            'discount_type' => ['nullable', 'in:none,discount_card'],
            'payment_method' => ['nullable', 'in:Cash,GCash,Maya,MariBank,GoTyme'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'material_id' => ['nullable', 'string'],
            'material_qty' => ['nullable', 'numeric', 'min:0'],
            'addon_id' => ['nullable', 'string'],
            'print_receipt' => ['nullable', 'in:0,1'],
        ], [
            'customer_phone.required_if' => 'Contact number is required for customers using a keypad phone.',
        ]);

        $result = Order::createWithOptionalPayment($data, $request->user());

        if (isset($result['error'])) {
            return back()->withInput()->withErrors([$result['error_field'] => $result['error']]);
        }

        $order = $result['order'];
        $msg = "Order {$order['id']} created.";
        $wantReceipt = ($data['print_receipt'] ?? '1') === '1';

        if ($wantReceipt) {
            if (! empty($result['receipt_id'])) {
                return redirect()->route('pos', ['receipt' => $result['receipt_id']])
                    ->with('success', $msg . " Receipt {$result['receipt_id']} ready to print.");
            }

            return redirect()->route('pos', ['order_slip' => $order['id']])
                ->with('success', $msg . ' Order slip ready to print.');
        }

        return redirect()->route('orders')->with('success', $msg);
    }

    public function storePayment(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:Cash,GCash,Maya,MariBank,GoTyme'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        if ($data['payment_method'] !== 'Cash' && trim((string) ($data['reference_number'] ?? '')) === '') {
            return back()->withErrors(['reference_number' => 'Reference number is required for ' . $data['payment_method'] . '.']);
        }

        $result = Order::recordPayment($id, $data, $request->user());

        if (isset($result['error'])) {
            return back()->withErrors(['amount' => $result['error']]);
        }

        return redirect()->route('pos', ['receipt' => $result['receipt_id']])
            ->with('success', "Payment recorded. Receipt {$result['receipt_id']} issued.");
    }

    public function void(Request $request, string $id): RedirectResponse
    {
        $result = Order::requestOrVoid($id, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['order' => $result['error']])
            : back()->with('success', $result['message']);
    }

    public function decideDiscount(Request $request, string $id): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'in:approve,decline']])['decision'];
        $msg = Order::decideDiscount($id, $decision, $request->user());

        return $msg ? back()->with('success', $msg) : back();
    }

    public function decideVoid(Request $request, string $id): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'in:approve,decline']])['decision'];
        $msg = Order::decideVoid($id, $decision, $request->user());

        return $msg ? back()->with('success', $msg) : back();
    }
}
