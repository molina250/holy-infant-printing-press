@extends('layouts.app')

@section('title', 'My Profile')
@section('page_title', 'My Profile')

@section('content')
<div class="grid-2">
    {{-- Profile Info & Registered Recovery Gmail --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Account Information</div>
            <x-status-chip :status="$user->roleLabel()" :dot="false" />
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}" style="display:flex;flex-direction:column;gap:14px;">
                @csrf
                <div class="field">
                    <label class="field-label">Login Email</label>
                    <input type="email" value="{{ $user->email }}" class="input" disabled style="background:var(--ink-50);color:var(--ink-500);cursor:not-allowed;">
                </div>

                <div class="field">
                    <label class="field-label">Full Name<span class="field-req">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="input" required>
                </div>

                <div class="field">
                    <label class="field-label">Contact Number</label>
                    <input type="text" name="contact_number" value="{{ old('contact_number', $user->contact_number) }}" class="input" placeholder="09XX-XXX-XXXX">
                </div>

                <div class="field">
                    <label class="field-label">Registered Gmail (Password Recovery)</label>
                    <input type="email" name="recovery_email" value="{{ old('recovery_email', $user->recovery_email) }}" class="input" placeholder="yourname@gmail.com">
                    <span class="field-helper">Forgot Password reset links will be sent to this Gmail address.</span>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-top:4px;">
                    <button type="submit" class="btn btn-primary">Save Profile</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Change Password --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Change Password</div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.password') }}" style="display:flex;flex-direction:column;gap:14px;">
                @csrf
                <div class="field">
                    <label class="field-label">Current Password<span class="field-req">*</span></label>
                    <div style="position:relative;">
                        <input type="password" name="current_password" id="curPwd" class="input" required style="padding-right:40px;">
                        <button type="button" onclick="togglePwdField('curPwd', this)" aria-label="Toggle password" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--ink-400);cursor:pointer;padding:4px;">
                            <x-icon name="eye" :size="16" />
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label">New Password<span class="field-req">*</span></label>
                    <div style="position:relative;">
                        <input type="password" name="password" id="newPwd" class="input" minlength="6" required style="padding-right:40px;">
                        <button type="button" onclick="togglePwdField('newPwd', this)" aria-label="Toggle password" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--ink-400);cursor:pointer;padding:4px;">
                            <x-icon name="eye" :size="16" />
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label">Confirm New Password<span class="field-req">*</span></label>
                    <div style="position:relative;">
                        <input type="password" name="password_confirmation" id="confirmPwd" class="input" minlength="6" required style="padding-right:40px;">
                        <button type="button" onclick="togglePwdField('confirmPwd', this)" aria-label="Toggle password" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--ink-400);cursor:pointer;padding:4px;">
                            <x-icon name="eye" :size="16" />
                        </button>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-top:4px;">
                    <button type="submit" class="btn btn-secondary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function togglePwdField(id, btn) {
        const input = document.getElementById(id);
        if (!input) return;
        const isPwd = input.type === 'password';
        input.type = isPwd ? 'text' : 'password';
        btn.style.color = isPwd ? 'var(--holy-orange)' : 'var(--ink-400)';
    }
</script>
@endpush
