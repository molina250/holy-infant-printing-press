<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — Holy Infant Printing Press Co.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
</head>
<body>
<div class="login-shell">
    {{-- Left Press Black Brand Panel — Centered Official Seal Logo --}}
    <section class="login-left">
        <div class="login-left-inner">
            <img src="{{ asset('images/holy-infant-logo.png') }}" alt="Holy Infant Printing Press Co. Official Seal" class="login-seal">

            <div class="login-brand-name">HOLY INFANT PRINTING PRESS CO.</div>
            <div class="login-brand-tagline">Integrated Print Order Management, POS &amp; Inventory System</div>
            <div class="login-brand-divider"></div>
            <div class="login-brand-address">Ground Floor, Paper Tree, Bolton Street, Davao City &middot; Est. 2024</div>
        </div>
    </section>

    {{-- Right Clean Forgot Password Card --}}
    <section class="login-right">
        <div class="login-card">
            <h1 style="font-family:var(--font-display);font-size:23px;font-weight:700;color:var(--ink-900);line-height:1.25;">Forgot Password?</h1>
            <p style="font-size:13px;color:var(--ink-500);margin-top:6px;margin-bottom:22px;">
                Enter your employee email or registered recovery Gmail and we'll email you a one-time password reset link.
            </p>

            @if(session('status'))
                <div class="alert-strip alert-success" style="margin-bottom:18px;">
                    <div class="alert-strip-left" style="align-items:flex-start;">
                        <span class="alert-icon" style="margin-top:1px;"><x-icon name="check-circle" :size="17" /></span>
                        <span>{{ session('status') }}</span>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert-strip alert-danger" style="margin-bottom:18px;">
                    <div class="alert-strip-left">
                        <span class="alert-icon"><x-icon name="alert" :size="17" /></span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" style="display:flex;flex-direction:column;gap:16px;">
                @csrf

                <div class="field">
                    <label for="email" class="field-label">Registered Email Address<span class="field-req">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="input {{ $errors->has('email') ? 'input-error' : '' }}"
                        placeholder="name@holyinfantpress.com"
                        required
                        autofocus
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:4px;">
                    <span>Send Reset Link</span>
                </button>
            </form>

            <div style="text-align:center;margin-top:20px;">
                <a href="{{ route('login') }}" class="forgot-link" style="font-size:13px;">&larr; Back to Sign In</a>
            </div>
        </div>
    </section>
</div>
</body>
</html>
