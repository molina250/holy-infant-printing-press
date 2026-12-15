@extends('layouts.app')

@section('title', 'Production Board')
@section('page_title', 'Production Board')

@section('header_actions')
    @if($user->hasRole('staff'))
        <a href="{{ route('production.records') }}" class="btn btn-secondary btn-sm">
            <x-icon name="check-circle" :size="15" />
            <span>Completed Tasks</span>
        </a>
    @endif
@endsection

@section('content')
@php
    $isStaff = $user->hasRole('staff');
    $canNotify = $user->hasRole('cashier');
    $columns = ['Pending', 'In Production', 'Ready for Pickup'];
@endphp

@if($isStaff)
    <div class="filter-bar">
        <div class="pill-tabs">
            <a href="{{ route('production', ['scope' => 'all']) }}" class="pill-tab {{ $scope === 'all' ? 'active' : '' }}" style="display:inline-flex;align-items:center;">
                All Jobs ({{ $totalCount }})
            </a>
            <a href="{{ route('production', ['scope' => 'unassigned']) }}" class="pill-tab {{ $scope === 'unassigned' ? 'active' : '' }}" style="display:inline-flex;align-items:center;">
                Unassigned ({{ $unassignedCount }})
            </a>
            <a href="{{ route('production', ['scope' => 'mine']) }}" class="pill-tab {{ $scope === 'mine' ? 'active' : '' }}" style="display:inline-flex;align-items:center;">
                My Active Tasks ({{ $myCount }})
            </a>
        </div>
    </div>
@endif

<div class="kanban-3">
    @foreach($columns as $stage)
        @php
            $jobs = array_values(array_filter($orders, fn ($o) => $o['job_status'] === $stage));
            $totalStageCount = count($jobs);
        @endphp
        <div class="kanban-col">
            <div class="kanban-col-head">
                <x-status-chip :status="$stage" />
                <span class="chip chip-neutral" style="height:22px;font-size:11px;">{{ $totalStageCount }}</span>
            </div>

            <div class="kanban-cards">
            @forelse($jobs as $job)
                @php
                    $assignedId = $job['assigned_staff_id'] ?? null;
                    $assignedName = $job['assigned_staff_name'] ?? null;
                    $isMine = $assignedId && (int) $assignedId === $user->id;
                    $isLockedByOther = $assignedId && (int) $assignedId !== $user->id;
                @endphp
                <div class="kanban-card" style="{{ $isMine ? 'border-color:var(--holy-orange-300);' : ($isLockedByOther ? 'opacity:0.86;' : '') }}">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                        <span class="td-id">{{ $job['id'] }}</span>
                        <x-status-chip :status="$job['channel']" :dot="false" />
                    </div>

                    <div>
                        <div class="td-strong" style="font-size:13.5px;">{{ $job['customer_name'] }}</div>
                        <div class="td-muted" style="line-height:1.4;margin-top:2px;">
                            {{ $job['service_name'] }} · {{ $job['size_specs'] }} (×{{ $job['quantity'] }})
                        </div>
                        @if(! empty($job['file_name']) || ! empty($job['file_source']))
                            <div style="margin-top:6px;padding:6px 8px;border-radius:7px;background:var(--holy-orange-50);border:1px solid var(--holy-orange-200);font-size:11.5px;line-height:1.4;">
                                @if(! empty($job['file_name']))
                                    <div style="font-weight:700;color:var(--ink-900);word-break:break-all;">File: {{ $job['file_name'] }}</div>
                                @endif
                                @if(! empty($job['file_source']))
                                    <div style="color:var(--holy-orange-700);font-weight:600;">Sent via: {{ $job['file_source'] }}</div>
                                @endif
                            </div>
                        @endif
                        @if(! empty($job['design_notes']))
                            <div class="td-muted" style="margin-top:3px;">{{ $job['design_notes'] }}</div>
                        @endif
                    </div>

                    {{-- Staff Ownership Indicator --}}
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding-top:6px;border-top:1px solid var(--ink-100);font-size:11.5px;">
                        @if($isMine)
                            <span class="chip chip-orange" style="height:22px;font-size:11px;">
                                <x-icon name="user" :size="11" />
                                My Task
                            </span>
                        @elseif($isLockedByOther)
                            <span class="chip chip-neutral" style="height:22px;font-size:11px;">
                                <x-icon name="lock" :size="11" />
                                {{ $assignedName }}
                            </span>
                        @else
                            <span class="td-muted">Unassigned</span>
                        @endif

                        @if(! empty($job['pickup_date']))
                            <span style="display:inline-flex;align-items:center;gap:4px;color:var(--ink-500);">
                                <x-icon name="clock" :size="12" />
                                {{ $job['pickup_date'] }}
                            </span>
                        @endif
                    </div>

                    {{-- Actions --}}
                    @if($stage === 'Completed')
                        <div style="font-size:12px;font-weight:600;color:var(--success-800);text-align:center;padding:4px 0;">
                            Released &check;{{ $assignedName ? ' · ' . $assignedName : '' }}
                        </div>
                    @elseif($isStaff)
                        @if(! $assignedId)
                            <form method="POST" action="{{ route('production.claim', $job['id']) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary" style="width:100%;">
                                    <x-icon name="check" :size="14" />
                                    <span>Claim Task</span>
                                </button>
                            </form>
                        @elseif($isLockedByOther)
                            <div style="padding:7px 10px;border-radius:8px;background:var(--ink-50);border:1px solid var(--ink-200);font-size:11.5px;color:var(--ink-500);text-align:center;display:flex;align-items:center;justify-content:center;gap:6px;">
                                <x-icon name="lock" :size="13" />
                                <span>Handled by {{ $assignedName }}</span>
                            </div>
                        @else
                            <div style="display:flex;flex-direction:column;gap:6px;">
                                @if($stage === 'Pending')
                                    <form method="POST" action="{{ route('production.status', $job['id']) }}">
                                        @csrf
                                        <input type="hidden" name="job_status" value="In Production">
                                        <button type="submit" class="btn btn-sm btn-primary" style="width:100%;">Start Printing</button>
                                    </form>
                                @elseif($stage === 'In Production')
                                    <form method="POST" action="{{ route('production.status', $job['id']) }}">
                                        @csrf
                                        <input type="hidden" name="job_status" value="Ready for Pickup">
                                        <button type="submit" class="btn btn-sm btn-primary" style="width:100%;">Mark Ready</button>
                                    </form>
                                @elseif($stage === 'Ready for Pickup')
                                    <form method="POST" action="{{ route('production.status', $job['id']) }}">
                                        @csrf
                                        <input type="hidden" name="job_status" value="Completed">
                                        <button type="submit" class="btn btn-sm btn-primary" style="width:100%;">Mark Released</button>
                                    </form>
                                @endif

                                @if($stage !== 'Ready for Pickup')
                                    <form method="POST" action="{{ route('production.release', $job['id']) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-secondary" style="width:100%;">Release Task</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    @elseif($canNotify && $stage === 'Ready for Pickup')
                        @if(! empty($job['notified_at']))
                            <div style="font-size:11.5px;color:var(--success-800);text-align:center;">Notified {{ $job['notified_at'] }}</div>
                        @else
                            <form method="POST" action="{{ route('production.notify', $job['id']) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary" style="width:100%;">Mark Notified</button>
                            </form>
                        @endif
                    @endif
                </div>
            @empty
                <div style="font-size:12.5px;color:var(--ink-400);text-align:center;padding:36px 10px;border:1px dashed var(--ink-200);border-radius:10px;background:var(--white);">
                    No {{ strtolower($stage) }} jobs
                </div>
            @endforelse

            @if($stage === 'Completed' && $totalStageCount > count($jobs))
                <a href="{{ $isStaff ? route('production.records') : route('orders', ['status' => 'Completed']) }}"
                   class="btn btn-sm btn-secondary" style="width:100%;margin-top:2px;">
                    View all {{ $totalStageCount }} completed &rarr;
                </a>
            @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
