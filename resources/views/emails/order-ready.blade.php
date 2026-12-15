<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Ready for Pickup — Holy Infant Printing Press Co.</title>
</head>
<body style="margin:0;padding:24px;background:#F7F7F8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#111113;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#FFFFFF;border-radius:14px;border:1px solid #E5E7EB;overflow:hidden;">
        <tr>
            <td style="background:#111113;padding:22px 28px;text-align:center;">
                <div style="font-size:16px;font-weight:800;color:#FFFFFF;letter-spacing:0.02em;">HOLY INFANT PRINTING PRESS CO.</div>
                <div style="font-size:12px;color:#F7861B;margin-top:4px;">G/F Paper Tree, Bolton Street, Davao City</div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <div style="display:inline-block;padding:4px 10px;border-radius:999px;background:#DCFCE7;color:#166534;font-size:12px;font-weight:700;margin-bottom:12px;">
                    Ready for Pickup
                </div>
                <h2 style="margin:0 0 12px;font-size:18px;color:#111113;">Your Print Order is Ready!</h2>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#374151;">
                    Hello <strong>{{ $order['customer_name'] }}</strong>, your print order is complete and ready for pickup at our shop counter.
                </p>

                <table width="100%" cellpadding="0" cellspacing="0" style="background:#F9FAFB;border:1px solid #E5E7EB;border-radius:10px;padding:14px 16px;font-size:13.5px;">
                    <tr>
                        <td style="padding:4px 0;color:#6B7280;">Order ID</td>
                        <td style="padding:4px 0;text-align:right;font-weight:800;color:#111113;">{{ $order['id'] }}</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#6B7280;">Item</td>
                        <td style="padding:4px 0;text-align:right;font-weight:600;color:#111113;">{{ $order['service_name'] }} ({{ $order['size_specs'] }} &times; {{ $order['quantity'] }})</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#6B7280;">Total Amount</td>
                        <td style="padding:4px 0;text-align:right;font-weight:600;color:#111113;">&#8369;{{ number_format((float) $order['total_amount'], 2) }}</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#6B7280;">Remaining Balance</td>
                        <td style="padding:4px 0;text-align:right;font-weight:800;color:#F7861B;">&#8369;{{ number_format(max(0, (float) $order['total_amount'] - (float) $order['amount_paid']), 2) }}</td>
                    </tr>
                </table>

                <div style="text-align:center;margin:22px 0 8px;">
                    <a href="{{ $queueUrl }}" style="display:inline-block;padding:11px 22px;background:#F7861B;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:13.5px;border-radius:8px;">
                        View Order Status
                    </a>
                </div>
                <p style="margin:14px 0 0;font-size:12px;color:#6B7280;text-align:center;">
                    Please present your Order ID (<strong>{{ $order['id'] }}</strong>) at the counter upon pickup.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
