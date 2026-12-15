<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Holy Infant Printing Press Co.</title>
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

    {{-- Right Clean Reset Password Card --}}
    <section class="login-right">
        <div class="login-card">
            <h1 style="font-family:var(--font-display);font-size:23px;font-weight:700;color:var(--ink-900);line-height:1.25;">Set New Password</h1>
            <p style="font-size:13px;color:var(--ink-500);margin-top:6px;margin-bottom:22px;">
                Choose a new password for your employee account. Passwords are encrypted with bcrypt before saving.
            </p>

            @if($errors->any())
                <div class="alert-strip alert-danger" style="margin-bottom:18px;">
                    <div class="alert-strip-left">
                        <span class="alert-icon"><x-icon name="alert" :size="17" /></span>
                        <span>{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" style="display:flex;flex-direction:column;gap:16px;">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="field">
                    <label for="email" class="field-label">Email Address<span class="field-req">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        class="input"
                        required
                        readonly
                        style="background:var(--ink-50);color:var(--ink-600);"
                    >
                </div>

                <div class="field">
                    <label for="password" class="field-label">New Password<span class="field-req">*</span></label>
                    <div class="password-wrap">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="input {{ $errors->has('password') ? 'input-error' : '' }}"
                            placeholder="Minimum 6 characters"
                            required
                            autofocus
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)" aria-label="Show password" title="Show / Hide password">
                            <span class="eye-show"><x-icon name="eye" :size="17" /></span>
                            <span class="eye-hide" style="display:none;"><x-icon name="eye-off" :size="17" /></span>
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label for="password_confirmation" class="field-label">Confirm New Password<span class="field-req">*</span></label>
                    <div class="password-wrap">
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            class="input"
                            placeholder="Re-enter new password"
                            required
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('password_confirmation', this)" aria-label="Show password" title="Show / Hide password">
                            <span class="eye-show"><x-icon name="eye" :size="17" /></span>
                            <span class="eye-hide" style="display:none;"><x-icon name="eye-off" :size="17" /></span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:4px;">
                    <span>Update Password</span>
                </button>
            </form>

            <div style="text-align:center;margin-top:20px;">
                <a href="{{ route('login') }}" class="forgot-link" style="font-size:13px;">&larr; Back to Sign In</a>
            </div>
        </div>
    </section>
</div>

<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isMasked = input.type === 'password';
        input.type = isMasked ? 'text' : 'password';
        btn.querySelector('.eye-show').style.display = isMasked ? 'none' : 'inline-flex';
        btn.querySelector('.eye-hide').style.display = isMasked ? 'inline-flex' : 'none';
        btn.setAttribute('aria-label', isMasked ? 'Hide password' : 'Show password');
    }
</script>
</body>
</html>
