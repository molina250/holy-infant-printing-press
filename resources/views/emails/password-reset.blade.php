<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset — Holy Infant Printing Press Co.</title>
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
                <h2 style="margin:0 0 12px;font-size:18px;color:#111113;">Reset Your Password</h2>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#374151;">
                    Hello <strong>{{ $user->name }}</strong>, we received a request to reset the password for your employee account (<strong>{{ $user->email }}</strong>).
                </p>
                <div style="text-align:center;margin:24px 0;">
                    <a href="{{ $resetUrl }}" style="display:inline-block;padding:12px 24px;background:#F7861B;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;border-radius:8px;">
                        Reset Password
                    </a>
                </div>
                <p style="margin:0 0 10px;font-size:12.5px;line-height:1.5;color:#6B7280;">
                    This link expires in 60 minutes. If you didn't request a password reset, you can safely ignore this email.
                </p>
                <p style="margin:14px 0 0;font-size:11.5px;color:#9CA3AF;word-break:break-all;">
                    Direct link: {{ $resetUrl }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
