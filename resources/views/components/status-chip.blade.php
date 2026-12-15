@props(['status', 'dot' => true])

@php
    $variant = match ($status) {
        'Completed', 'Paid', 'In Stock', 'Active', 'Restock', 'Approved', 'Verified', 'All Matched' => 'chip-success',
        'Ready for Pickup', 'Ready to Ship', 'Partially Paid', 'Low Stock', 'Adjustment' => 'chip-gold',
        'In Production', 'Confirmed', 'Facebook', 'Email', 'Cashier / Manager' => 'chip-info',
        'Phone', 'Owner', 'Admin / Owner' => 'chip-orange',
        'Cancelled', 'Voided', 'Declined', 'Unpaid', 'Out of Stock', 'Inactive', 'Usage', 'Urgent' => 'chip-danger',
        'Pending', 'Walk-in' => 'chip-neutral',
        default => 'chip-neutral',
    };
@endphp

<span class="chip {{ $variant }}">
    @if($dot)
        <span class="chip-dot"></span>
    @endif
    {{ $status }}
</span>
