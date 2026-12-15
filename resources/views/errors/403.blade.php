@extends('layouts.app')

@section('title', 'Access Restricted')
@section('page_title', 'Access Restricted')
@section('page_subtitle', 'Role-based security protection · Holy Infant Printing Press Co.')

@section('content')
<div class="card" style="max-width:520px;margin:48px auto;text-align:center;">
    <div class="card-body" style="padding:40px 28px;display:flex;flex-direction:column;align-items:center;gap:14px;">
        <div class="kpi-icon-box kpi-icon-red" style="width:54px;height:54px;border-radius:14px;">
            <x-icon name="lock" :size="26" />
        </div>
        <h2 style="font-family:var(--font-display);font-size:20px;font-weight:700;">403 — Access Restricted</h2>
        <p style="color:var(--ink-500);font-size:13.5px;max-width:380px;">
            Your current role (<strong>{{ auth()->user()->roleLabel() }}</strong>) does not have permission to open this module.
        </p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary" style="margin-top:6px;">
            <x-icon name="dashboard" :size="16" />
            <span>Back to Dashboard</span>
        </a>
    </div>
</div>
@endsection
