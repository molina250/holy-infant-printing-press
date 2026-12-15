<?php

namespace App\Http\Controllers;

use App\Mail\OrderReadyMail;
use App\Models\Order;
use App\Services\ReportPdfGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $scope = $request->query('scope', 'all');
        $activeBoardOrders = array_values(array_filter(
            Order::active(),
            fn ($o) => $o['job_status'] !== 'Completed'
        ));
        $orders = $activeBoardOrders;

        $myCount = count(array_filter($activeBoardOrders, fn ($o) => (int) ($o['assigned_staff_id'] ?? 0) === $user->id));
        $unassignedCount = count(array_filter($activeBoardOrders, fn ($o) => empty($o['assigned_staff_id'])));

        if ($scope === 'mine') {
            $orders = array_values(array_filter($activeBoardOrders, fn ($o) => (int) ($o['assigned_staff_id'] ?? 0) === $user->id));
        } elseif ($scope === 'unassigned') {
            $orders = array_values(array_filter($activeBoardOrders, fn ($o) => empty($o['assigned_staff_id'])));
        }

        return view('pages.production', [
            'user' => $user,
            'orders' => $orders,
            'scope' => $scope,
            'myCount' => $myCount,
            'unassignedCount' => $unassignedCount,
            'totalCount' => count($activeBoardOrders),
        ]);
    }

    public function claim(Request $request, string $id): RedirectResponse
    {
        $result = Order::claimTask($id, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['production' => $result['error']])
            : back()->with('success', $result['message']);
    }

    public function release(Request $request, string $id): RedirectResponse
    {
        $result = Order::releaseTask($id, $request->user());

        return isset($result['error'])
            ? back()->withErrors(['production' => $result['error']])
            : back()->with('success', $result['message']);
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $status = $request->validate([
            'job_status' => ['required', 'in:Pending,In Production,Ready for Pickup,Completed'],
        ])['job_status'];

        $result = Order::updateJobStatus($id, $status, $request->user());

        if (isset($result['error'])) {
            return back()->withErrors(['production' => $result['error']]);
        }

        $message = $result['message'];
        if ($status === 'Ready for Pickup') {
            $emailNote = $this->trySendReadyEmail($id, $request);
            if ($emailNote !== '') {
                $message .= ' ' . $emailNote;
            }
        }

        return back()->with('success', $message);
    }

    public function markNotified(Request $request, string $id): RedirectResponse
    {
        $msg = Order::markNotified($id, $request->user());
        if (! $msg) {
            return back();
        }

        $emailNote = $this->trySendReadyEmail($id, $request);
        if ($emailNote !== '') {
            $msg .= ' ' . $emailNote;
        }

        return back()->with('success', $msg);
    }

    private function trySendReadyEmail(string $orderId, Request $request): string
    {
        $order = Order::find($orderId);
        $email = trim((string) ($order['customer_email'] ?? ''));

        if (! $order || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        $queueUrl = $request->getSchemeAndHttpHost() . '/queue?id=' . urlencode($order['id']);

        try {
            Mail::to($email)->send(new OrderReadyMail($order, $queueUrl));
            return "Pickup email sent to {$email}.";
        } catch (\Throwable $e) {
            Log::warning('Failed to send Ready for Pickup email.', [
                'order_id' => $order['id'],
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    public function records(Request $request): View
    {
        return view('pages.staff-records', $this->buildRecordsData($request));
    }

    public function downloadRecords(Request $request, ReportPdfGenerator $pdf): Response
    {
        $data = $this->buildRecordsData($request);
        $binary = $pdf->generateStaffRecords($data);

        $slug = $data['period'] === 'custom'
            ? ($data['from'] ?: 'start') . '-to-' . ($data['to'] ?: 'end')
            : $data['period'] . '-' . Carbon::today()->toDateString();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="holy-infant-completed-tasks-' . $slug . '.pdf"',
        ]);
    }

    private function buildRecordsData(Request $request): array
    {
        $user = $request->user();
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

        $completed = array_values(array_filter(Order::all(), function ($o) use ($inPeriod, $user) {
            if ($o['job_status'] !== 'Completed') {
                return false;
            }
            if ((int) ($o['assigned_staff_id'] ?? 0) !== $user->id) {
                return false;
            }
            $refDate = $o['completed_date'] ?? ($o['created_date'] ?? null);
            return $inPeriod($refDate);
        }));

        $totalQty = array_sum(array_map(fn ($o) => (float) ($o['quantity'] ?? 0), $completed));

        $periodLabel = match ($period) {
            'today' => 'Today (' . $today->format('M d, Y') . ')',
            'week' => 'This Week (' . $today->copy()->startOfWeek()->format('M d') . ' - ' . $today->format('M d, Y') . ')',
            'month' => 'This Month (' . $today->format('F Y') . ')',
            'custom' => ($fromDate ? $fromDate->format('M d, Y') : 'Start') . ' to ' . ($toDate ? $toDate->format('M d, Y') : 'Present'),
            default => 'All Time',
        };

        return [
            'user' => $user,
            'records' => $completed,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'period_label' => $periodLabel,
            'stats' => [
                'completed_count' => count($completed),
                'total_units' => $totalQty,
            ],
        ];
    }
}
