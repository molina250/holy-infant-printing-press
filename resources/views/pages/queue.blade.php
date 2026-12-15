<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#111113">
    <title>Live Print Queue — Holy Infant Printing Press Co.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">
    <style>
        html { scroll-behavior: smooth; }
        body { overflow-x: hidden; }

        .queue-header {
            background: var(--press-black);
            color: var(--white);
            padding: 14px clamp(14px, 3vw, 36px);
            border-bottom: 4px solid var(--holy-orange);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 30;
        }
        .queue-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }
        .queue-brand img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .queue-brand-title {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: clamp(13.5px, 3.2vw, 17px);
            letter-spacing: 0.02em;
            line-height: 1.2;
        }
        .queue-brand-sub {
            font-size: 11.5px;
            color: var(--holy-orange);
            font-weight: 500;
        }
        .queue-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .queue-wrap {
            max-width: 1280px;
            margin: 0 auto;
            padding: 16px clamp(12px, 3vw, 28px) 48px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .lookup-form {
            display: flex;
            gap: 8px;
            width: 100%;
            max-width: 460px;
        }
        .lookup-input {
            height: 44px;
            flex: 1;
            min-width: 0;
            font-size: 16px; /* Prevents iOS Safari zoom on focus */
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .lookup-btn {
            height: 44px;
            padding: 0 18px;
            flex-shrink: 0;
        }

        /* Quick Status Summary Bar (great for mobile jump links) */
        .queue-summary-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }
        .queue-summary-pill {
            background: var(--white);
            border: 1px solid var(--ink-200);
            border-radius: 12px;
            padding: 12px 10px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            box-shadow: var(--shadow-card);
            transition: transform 0.12s ease, border-color 0.12s ease;
        }
        .queue-summary-pill:active { transform: scale(0.98); }
        .queue-summary-pill.ready { border-color: var(--halo-gold-200); background: var(--halo-gold-50); }
        .queue-summary-pill.prod  { border-color: var(--info-200); background: var(--info-50); }
        .queue-summary-num {
            font-family: var(--font-display);
            font-size: clamp(20px, 5vw, 26px);
            font-weight: 800;
            color: var(--ink-900);
            line-height: 1.15;
        }
        .queue-summary-lbl {
            font-size: clamp(11px, 2.7vw, 12.5px);
            font-weight: 600;
            color: var(--ink-600);
        }

        .queue-columns {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
            align-items: start;
        }
        .queue-id-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
            gap: 10px;
        }
        .queue-ticket {
            min-height: 48px;
            padding: 12px 8px;
            border-radius: 10px;
            border: 1px solid var(--ink-200);
            background: var(--ink-50);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-display);
            font-size: 15.5px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: 0.02em;
        }
        .queue-ticket-ready {
            background: var(--halo-gold-50);
            border-color: var(--halo-gold-200);
            color: var(--halo-gold-800);
        }
        .queue-ticket-prod {
            background: var(--info-50);
            border-color: var(--info-200);
            color: var(--info-800);
        }
        .queue-ticket-highlight {
            outline: 3px solid var(--holy-orange);
            box-shadow: 0 0 0 4px rgba(247, 134, 27, 0.22);
        }

        @media (max-width: 600px) {
            .queue-columns { grid-template-columns: 1fr; }
            .lookup-form { flex-direction: column; max-width: 100%; }
            .lookup-btn { width: 100%; }
            .btn-label-hide-xs { display: none; }
            .queue-id-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
<header class="queue-header">
    <div class="queue-brand">
        <img src="{{ asset('images/holy-infant-logo.png') }}" alt="Holy Infant Printing Press Co.">
        <div style="min-width:0;">
            <div class="queue-brand-title">HOLY INFANT PRINTING PRESS CO.</div>
            <div class="queue-brand-sub">Live Print Queue</div>
        </div>
    </div>

    <div class="queue-header-actions">
        <a href="{{ route('queue', $lookup ? ['id' => $lookup] : []) }}" class="btn btn-sm btn-secondary" aria-label="Refresh Queue" style="min-height:36px;">
            <x-icon name="refresh" :size="15" />
            <span class="btn-label-hide-xs">Refresh</span>
        </a>
        @if($isLoggedIn)
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-primary" style="min-height:36px;">
                <span>&larr; <span class="btn-label-hide-xs">Dashboard</span></span>
            </a>
        @endif
    </div>
</header>

<main class="queue-wrap">
    {{-- Mobile-Friendly Order ID Lookup Card --}}
    <div class="card">
        <div class="card-body" style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
            <div>
                <div style="font-family:var(--font-display);font-size:15.5px;font-weight:700;">Check Your Order Status</div>
                <div class="td-muted">Type the Order ID from your receipt (e.g., HIP-0001).</div>
            </div>
            <form method="GET" action="{{ route('queue') }}" class="lookup-form">
                <input type="text" id="queueLookupInput" name="id" value="{{ $lookup }}" class="input lookup-input" placeholder="HIP-0001" autocomplete="off" autocapitalize="characters">
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-primary lookup-btn" style="flex:1;">Check Status</button>
                    @if($lookup !== '')
                        <a href="{{ route('queue') }}" class="btn btn-secondary lookup-btn">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        @if($lookup !== '')
            <div style="padding:0 18px 16px;">
                @if($matchedOrder)
                    <div class="alert-strip {{ $matchedOrder['job_status'] === 'Ready for Pickup' ? 'alert-warning' : ($matchedOrder['job_status'] === 'Completed' ? 'alert-success' : 'alert-info') }}">
                        <div class="alert-strip-left">
                            <span class="alert-icon"><x-icon name="check-circle" :size="18" /></span>
                            <span>
                                Order <strong>{{ $matchedOrder['id'] }}</strong>:
                                <strong>{{ $matchedOrder['job_status'] }}</strong>
                                @if($matchedOrder['job_status'] === 'Ready for Pickup')
                                    — Proceed to the counter with your receipt.
                                @endif
                            </span>
                        </div>
                        <x-status-chip :status="$matchedOrder['job_status']" />
                    </div>
                @else
                    <div class="alert-strip alert-danger">
                        <div class="alert-strip-left">
                            <span class="alert-icon"><x-icon name="alert" :size="18" /></span>
                            <span>Order ID <strong>{{ $lookup }}</strong> not found. Check the ID printed on your receipt.</span>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Quick Jump Summary Counters (Mobile & Desktop) --}}
    <div class="queue-summary-strip">
        <a href="#sec-ready" class="queue-summary-pill ready">
            <span class="queue-summary-num">{{ count($ready) }}</span>
            <span class="queue-summary-lbl">Ready for Pickup</span>
        </a>
        <a href="#sec-printing" class="queue-summary-pill prod">
            <span class="queue-summary-num">{{ count($inProduction) }}</span>
            <span class="queue-summary-lbl">In Production</span>
        </a>
        <a href="#sec-pending" class="queue-summary-pill">
            <span class="queue-summary-num">{{ count($pending) }}</span>
            <span class="queue-summary-lbl">Queued</span>
        </a>
    </div>

    {{-- Live 3-Column Public Queue Board (Order IDs Only) --}}
    <div class="queue-columns">
        <section class="card" id="sec-ready">
            <div class="card-header" style="background:var(--halo-gold-50);">
                <x-status-chip status="Ready for Pickup" />
                <span class="td-id">{{ count($ready) }}</span>
            </div>
            <div class="card-body">
                @if(empty($ready))
                    <div style="text-align:center;padding:26px 10px;color:var(--ink-400);font-size:13px;">No orders ready for pickup yet.</div>
                @else
                    <div class="queue-id-grid">
                        @foreach($ready as $o)
                            <div class="queue-ticket queue-ticket-ready {{ $lookup === $o['id'] ? 'queue-ticket-highlight' : '' }}">
                                {{ $o['id'] }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="card" id="sec-printing">
            <div class="card-header" style="background:var(--info-50);">
                <x-status-chip status="In Production" />
                <span class="td-id">{{ count($inProduction) }}</span>
            </div>
            <div class="card-body">
                @if(empty($inProduction))
                    <div style="text-align:center;padding:26px 10px;color:var(--ink-400);font-size:13px;">No orders currently printing.</div>
                @else
                    <div class="queue-id-grid">
                        @foreach($inProduction as $o)
                            <div class="queue-ticket queue-ticket-prod {{ $lookup === $o['id'] ? 'queue-ticket-highlight' : '' }}">
                                {{ $o['id'] }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="card" id="sec-pending">
            <div class="card-header">
                <x-status-chip status="Pending" />
                <span class="td-id">{{ count($pending) }}</span>
            </div>
            <div class="card-body">
                @if(empty($pending))
                    <div style="text-align:center;padding:26px 10px;color:var(--ink-400);font-size:13px;">No orders waiting in queue.</div>
                @else
                    <div class="queue-id-grid">
                        @foreach($pending as $o)
                            <div class="queue-ticket {{ $lookup === $o['id'] ? 'queue-ticket-highlight' : '' }}">
                                {{ $o['id'] }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div style="text-align:center;font-size:12px;color:var(--ink-400);padding-top:4px;">
        <span id="queueRefreshStatus">Auto-refreshes in 30s</span>
    </div>
</main>

<script>
    (function () {
        let seconds = 30;
        let paused = false;
        const statusEl = document.getElementById('queueRefreshStatus');
        const inputEl = document.getElementById('queueLookupInput');

        if (inputEl) {
            inputEl.addEventListener('focus', () => {
                paused = true;
                if (statusEl) statusEl.textContent = 'Auto-refresh paused while typing...';
            });
            inputEl.addEventListener('blur', () => {
                paused = false;
                if (statusEl) statusEl.textContent = 'Auto-refreshes in ' + seconds + 's';
            });
        }

        setInterval(() => {
            if (paused || document.hidden) return;
            seconds--;
            if (seconds <= 0) {
                window.location.reload();
                return;
            }
            if (statusEl) statusEl.textContent = 'Auto-refreshes in ' + seconds + 's';
        }, 1000);
    })();
</script>
</body>
</html>
