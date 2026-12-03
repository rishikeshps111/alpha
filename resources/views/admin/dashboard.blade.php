@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="content">

    {{-- Dashboard Header --}}
    <div class="dash-header mb-4">
        <div>
            <h4 class="dash-title">Dashboard Overview</h4>
            <p class="dash-subtitle">
                <i class="fa-solid fa-clock me-1"></i>
                Counting period: {{ $windowStart->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A') }}
                &rarr; {{ $windowEnd->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A') }} IST
            </p>
        </div>
        <div class="dash-date">
            <i class="fa-solid fa-calendar-days me-1"></i>
            {{ now('Asia/Kolkata')->format('d M Y, h:i:s A') }} IST
        </div>
    </div>

    {{-- Row 1: Live Counts --}}
    <div class="row g-4 mb-4">

        {{-- Widget 1: Live Count --}}
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.mux-videos.index') }}" class="dash-card-link">
                <div class="dash-card dash-card--live">
                    <div class="dash-card__icon-wrap">
                        <i class="fa-solid fa-tower-broadcast"></i>
                    </div>
                    <div class="dash-card__body">
                        <div class="dash-card__label">Live Count</div>
                        <div class="dash-card__value counter" data-target="{{ $liveCount }}">0</div>
                        <div class="dash-card__meta">Mux video viewers today (12 AM to 11:59:59 PM IST)</div>
                    </div>
                    <div class="dash-card__pulse"></div>
                </div>
            </a>
        </div>

        {{-- Widget 2: Video Copied Count --}}
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.content.index') }}" class="dash-card-link">
                <div class="dash-card dash-card--video">
                    <div class="dash-card__icon-wrap">
                        <i class="fa-solid fa-circle-play"></i>
                    </div>
                    <div class="dash-card__body">
                        <div class="dash-card__label">Video Copied Count</div>
                        <div class="dash-card__value counter" data-target="{{ $videoCopiedCount }}">0</div>
                        <div class="dash-card__meta">Content plays today (12 AM to 11:59:59 PM IST)</div>
                    </div>
                </div>
            </a>
        </div>

        {{-- Widget 3: Last Training Status --}}
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.attendance.index') }}" class="dash-card-link">
                <div class="dash-card dash-card--training">
                    <div class="dash-card__icon-wrap">
                        <i class="fa-solid fa-person-chalkboard"></i>
                    </div>
                    <div class="dash-card__body">
                        <div class="dash-card__label">Last Training Status</div>
                        <div class="dash-card__value counter" data-target="{{ $trainingCount }}">0</div>
                        <div class="dash-card__meta">Total attendance records (all time)</div>
                    </div>
                </div>
            </a>
        </div>

    </div>

    {{-- Row 2: Skill Level Counts --}}
    <div class="row g-4">

        {{-- Widget 4: LM Leader Count --}}
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.users.index') }}" class="dash-card-link">
                <div class="dash-card dash-card--lm">
                    <div class="dash-card__icon-wrap">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div class="dash-card__body">
                        <div class="dash-card__label">LM Leader Count</div>
                        <div class="dash-card__value counter" data-target="{{ $lmCount }}">0</div>
                        <div class="dash-card__meta">Skill Level: Learning Mode (LM)</div>
                        <div class="dash-card__statuses" aria-label="Learning Mode user status counts">
                            <span>Active: <strong>{{ $leaderStatusCounts[1]['active'] }}</strong></span>
                            <span>Inactive: <strong>{{ $leaderStatusCounts[1]['inactive'] }}</strong></span>
                        </div>
                    </div>
                    <div class="dash-card__badge">LM</div>
                </div>
            </a>
        </div>

        {{-- Widget 5: TM Leader Count --}}
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.users.index') }}" class="dash-card-link">
                <div class="dash-card dash-card--tm">
                    <div class="dash-card__icon-wrap">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                    <div class="dash-card__body">
                        <div class="dash-card__label">TM Leader Count</div>
                        <div class="dash-card__value counter" data-target="{{ $tmCount }}">0</div>
                        <div class="dash-card__meta">Skill Level: Teaching Mode (TM)</div>
                        <div class="dash-card__statuses" aria-label="Teaching Mode user status counts">
                            <span>Active: <strong>{{ $leaderStatusCounts[2]['active'] }}</strong></span>
                            <span>Inactive: <strong>{{ $leaderStatusCounts[2]['inactive'] }}</strong></span>
                        </div>
                    </div>
                    <div class="dash-card__badge">TM</div>
                </div>
            </a>
        </div>

        {{-- Widget 6: DM Leader Count --}}
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.users.index') }}" class="dash-card-link">
                <div class="dash-card dash-card--dm">
                    <div class="dash-card__icon-wrap">
                        <i class="fa-solid fa-copy"></i>
                    </div>
                    <div class="dash-card__body">
                        <div class="dash-card__label">DM Leader Count</div>
                        <div class="dash-card__value counter" data-target="{{ $dmCount }}">0</div>
                        <div class="dash-card__meta">Skill Level: Duplication Mode (DM)</div>
                        <div class="dash-card__statuses" aria-label="Duplication Mode user status counts">
                            <span>Active: <strong>{{ $leaderStatusCounts[3]['active'] }}</strong></span>
                            <span>Inactive: <strong>{{ $leaderStatusCounts[3]['inactive'] }}</strong></span>
                        </div>
                    </div>
                    <div class="dash-card__badge">DM</div>
                </div>
            </a>
        </div>

    </div>

</div>

<style>
/* ── Dashboard header ── */
.dash-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.dash-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 4px;
}
.dash-subtitle {
    font-size: 0.78rem;
    color: #64748b;
    margin: 0;
    font-style: italic;
}
.dash-date {
    font-size: 0.82rem;
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 500;
    white-space: nowrap;
}

/* ── Card base ── */
.dash-card-link {
    text-decoration: none !important;
    display: block;
}
.dash-card {
    position: relative;
    border-radius: 18px;
    padding: 26px 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    overflow: hidden;
    transition: transform .25s ease, box-shadow .25s ease;
    box-shadow: 0 4px 20px rgba(0,0,0,.12);
    min-height: 130px;
    cursor: pointer;
}
.dash-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 32px rgba(0,0,0,.18);
}

/* ── Icon ── */
.dash-card__icon-wrap {
    width: 60px;
    height: 60px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    flex-shrink: 0;
    background: rgba(255,255,255,.22);
    color: #fff;
    backdrop-filter: blur(6px);
}

/* ── Body text ── */
.dash-card__body {
    flex: 1;
    min-width: 0;
}
.dash-card__label {
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: rgba(255,255,255,.85);
    margin-bottom: 4px;
}
.dash-card__value {
    font-size: 2.4rem;
    font-weight: 800;
    color: #fff;
    line-height: 1;
    margin-bottom: 6px;
}
.dash-card__meta {
    font-size: 0.72rem;
    color: rgba(255,255,255,.75);
    font-style: italic;
}
.dash-card__statuses {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 12px;
    margin-top: 10px;
    color: #fff;
    font-size: 0.75rem;
}
.dash-card__statuses span {
    padding: 3px 8px;
    border-radius: 6px;
    background: rgba(0,0,0,.16);
}

/* ── Skill level badge ── */
.dash-card__badge {
    position: absolute;
    top: 14px;
    right: 16px;
    background: rgba(255,255,255,.25);
    color: #fff;
    font-size: 0.7rem;
    font-weight: 800;
    padding: 3px 10px;
    border-radius: 20px;
    letter-spacing: .08em;
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255,255,255,.35);
}

/* ── Pulse animation for live card ── */
.dash-card__pulse {
    position: absolute;
    top: 16px;
    right: 20px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #4ade80;
    box-shadow: 0 0 0 0 rgba(74,222,128,.7);
    animation: pulse-live 1.8s infinite;
}
@keyframes pulse-live {
    0%   { box-shadow: 0 0 0 0 rgba(74,222,128,.7); }
    70%  { box-shadow: 0 0 0 10px rgba(74,222,128,0); }
    100% { box-shadow: 0 0 0 0 rgba(74,222,128,0); }
}

/* ── Gradient themes ── */
.dash-card--live     { background: linear-gradient(135deg, #0f4c81 0%, #1e88e5 100%); }
.dash-card--video    { background: linear-gradient(135deg, #6a1b9a 0%, #ab47bc 100%); }
.dash-card--training { background: linear-gradient(135deg, #1b5e20 0%, #43a047 100%); }
.dash-card--lm       { background: linear-gradient(135deg, #bf360c 0%, #ef6c00 100%); }
.dash-card--tm       { background: linear-gradient(135deg, #0d47a1 0%, #1565c0 100%); }
.dash-card--dm       { background: linear-gradient(135deg, #004d40 0%, #00897b 100%); }

/* ── Decorative background circle ── */
.dash-card::before {
    content: '';
    position: absolute;
    right: -30px;
    bottom: -30px;
    width: 110px;
    height: 110px;
    border-radius: 50%;
    background: rgba(255,255,255,.08);
    pointer-events: none;
}
.dash-card::after {
    content: '';
    position: absolute;
    right: 30px;
    bottom: -50px;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
    pointer-events: none;
}
</style>

<script>
/* Animated counter on page load */
document.addEventListener('DOMContentLoaded', function () {
    const counters = document.querySelectorAll('.counter');
    const duration = 1200; // ms

    counters.forEach(function (el) {
        const target = parseInt(el.dataset.target, 10);
        if (target === 0) { el.textContent = '0'; return; }

        const start = performance.now();
        function step(now) {
            const elapsed  = now - start;
            const progress = Math.min(elapsed / duration, 1);
            // Ease-out cubic
            const ease = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.floor(ease * target).toLocaleString('en-IN');
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    });
});
</script>

@endsection
