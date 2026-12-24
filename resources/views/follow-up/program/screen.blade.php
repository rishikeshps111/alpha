<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nine Day Program</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/follow-up-program/css/new-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/follow-up-program/css/style.css') }}">
    <style>.program-action{border:0;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:8px}.program-error{color:#b42318;margin-bottom:18px}.program-actions{display:flex;flex-wrap:wrap;justify-content:center;gap:12px}.program-actions .enter-btn{width:auto;min-width:170px}.step-btn.disabled{opacity:.5;pointer-events:none}.program-day{font-weight:700;color:#004a73}.program-mark{margin:16px auto;padding:12px 18px;border-radius:10px;background:#e8f5fb;color:#004a73;font-size:18px;font-weight:700;text-align:center}</style>
</head>
<body><section class="new-dash-bg py-4"><div class="bg-overlay"></div><div class="container position-relative"><div class="row min-vh-100 align-items-center justify-content-center"><div class="col-lg-5 col-md-7 col-sm-10"><div class="login-card {{ $screen === 'intro' || $screen === 'welcome' ? 'text-center' : '' }}">
    @if($screen === 'entry')
        <div class="brand-icon"><i class="fa-solid fa-user-shield"></i></div><div class="text-center mb-4"><h2 class="main-title mt-3">Welcome</h2><p class="subtitle">Please enter your details to continue.</p></div>
        <form method="POST" action="{{ route('follow-up.program.lookup') }}">@csrf<div class="mb-4"><label class="form-label" for="programDistributor">Enter Your Dist ID Number</label><div class="input-group custom-input"><span class="input-group-text"><i class="fa-solid fa-id-card"></i></span><input id="programDistributor" type="text" class="form-control" placeholder="Enter your Dist ID Number" name="distributor_id" value="{{ old('distributor_id') }}" autocomplete="username" required></div><small class="input-hint"><i class="fa-solid fa-circle-info"></i> Please enter your registered Dist ID.</small>@error('distributor_id')<div class="program-error">{{ $message }}</div>@enderror</div><button class="enter-btn program-action" type="submit">Enter <i class="fa-solid fa-arrow-right"></i></button></form>
    @elseif($screen === 'intro')
        <div class="brand-icon"><i class="fa-solid fa-brain"></i></div>
        <h2 class="main-title mt-3">Before You Start</h2>
        <p class="subtitle mb-4">Before starting work from home, complete this mandatory program.</p>
        <div class="program-box"><div class="program-icon"><i class="fa-solid fa-calendar-check"></i></div><div class="program-content"><h4>Nine Day Mindset<br>Checking Program</h4><p>Complete all nine sessions to continue your journey.</p></div><div class="program-badge"><i class="fa-solid fa-star"></i></div></div>
        <div class="notice-info"><i class="fa-solid fa-circle-info"></i> Your progress will be saved automatically.</div>
        <form method="POST" action="{{ route('follow-up.program.join') }}">@csrf<button class="enter-btn program-action" type="submit">ENTER <i class="fa-solid fa-arrow-right"></i></button></form>
    @elseif($screen === 'welcome')
        <div class="brand-icon"><i class="fa-solid fa-calendar-day"></i></div>
        <h2 class="main-title mt-3">WELCOME TO <span>DAY {{ $day }}</span></h2>
        <p class="subtitle mb-4">Be active, stay positive and give your best.</p>
        <div class="day-check-box"><div class="check-heading"><div class="text-start"><h5>YOUR HR WILL CHECK</h5></div></div><div class="check-list">
            <div class="check-item"><div class="number">01</div><div class="check-content"><h6>How You Interact?</h6><p>Your communication and interaction with others.</p></div><i class="fa-solid fa-comments check-arrow"></i></div>
            <div class="check-item"><div class="number">02</div><div class="check-content"><h6>How You Participate?</h6><p>Your involvement and active participation.</p></div><i class="fa-solid fa-users check-arrow"></i></div>
            <div class="check-item"><div class="number">03</div><div class="check-content"><h6>How You React?</h6><p>Your attitude and response in different situations.</p></div><i class="fa-solid fa-brain check-arrow"></i></div>
        </div></div><a href="{{ route('follow-up.program.verify') }}" class="enter-btn program-action mt-3">NEXT <i class="fa-solid fa-arrow-right"></i></a>
    @elseif($screen === 'verify')
        <div class="brand-icon"><i class="fa-solid fa-user-shield"></i></div><div class="text-center mb-4"><h2 class="main-title mt-3">MINDSET CHECKING<br>PROGRAM DAY {{ $day }}</h2><p class="subtitle">Please enter the program passcode to complete this session.</p></div>
        <div class="info-box"><h3>{{ $assignment->user?->name }} <span>Dist ID: {{ $assignment->user?->distributor_id }}</span></h3></div>
        <div class="hr-contact-box"><div class="hr-icon"><i class="fa-solid fa-headset"></i></div><div class="hr-info"><small>Need assistance?</small><h6>HR Name - {{ $assignment->hr?->user?->name }}</h6></div>@if($assignment->hr?->user?->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $assignment->hr->user->phone) }}" class="call-btn"><i class="fa-solid fa-phone"></i> Call</a>@endif</div>
        <form method="POST" action="{{ route('follow-up.program.complete') }}">@csrf<input type="hidden" name="day" value="{{ $day }}"><div class="mb-4"><label class="form-label" for="programPasscode">Enter Passcode</label><div class="input-group custom-input"><span class="input-group-text"><i class="fa-solid fa-id-card"></i></span><input id="programPasscode" type="password" class="form-control" name="passcode" placeholder="Enter Passcode" autocomplete="off" required></div>@error('passcode')<div class="program-error">{{ $message }}</div>@enderror</div><button type="submit" class="enter-btn program-action">Enter <i class="fa-solid fa-arrow-right"></i></button></form>
    @elseif($screen === 'completion' || $screen === 'day9')
        <div class="success-icon"><i class="fa-solid fa-check"></i></div><div class="text-center mb-4"><div class="completion-box"><h4>{{ $assignment->user?->name }} Successfully Completed</h4><h5>YOUR DAY {{ $day }} SESSION</h5>@if($day < 9)<p>Great work! Keep up your positive attitude and continue your mindset journey.</p>@endif</div>
        @if($latestMark !== null)<div class="program-mark">Latest Mark: {{ $latestMark }}/100</div>@endif
        @if($day === 9)<div class="welcome-video-section"><div class="video-heading"><h5>WELCOME VIDEO</h5></div><div class="video-preview"><video controls playsinline preload="metadata"><source src="{{ asset('assets/follow-up-program/video/1.mp4') }}" type="video/mp4">Your browser does not support video playback.</video></div><p class="video-caption"><i class="fa-solid fa-circle-info"></i> Please watch the welcome video before proceeding.</p></div>@endif</div>
        <div class="info-box-2"><h3>{{ $assignment->user?->name }} <span>Dist ID: {{ $assignment->user?->distributor_id }}</span></h3></div><div class="hr-contact-box"><div class="hr-info flex-hr-info"><h6>THANKS TO HR {{ $assignment->hr?->user?->name }}</h6></div></div>
        <div class="program-actions">
            @if($day < 9)
                @if($latestFile)<a href="{{ route('follow-up.program.download') }}" class="enter-btn program-action"><i class="fa-solid fa-download"></i> Download File</a>@endif
                <a href="{{ route('follow-up.program.index') }}" class="enter-btn program-action">Next Day <i class="fa-solid fa-arrow-right"></i></a>
            @else
                <a href="{{ route('follow-up.program.finished') }}" class="enter-btn program-action">I'm Ready to Work <i class="fa-solid fa-arrow-right"></i></a>
            @endif
            <a href="https://wa.me/?text={{ rawurlencode(route('follow-up.program.share', $completion->share_token)) }}" target="_blank" rel="noopener noreferrer" class="enter-btn whatsapp-btn program-action"><i class="fa-brands fa-whatsapp"></i> Share on WhatsApp</a>
        </div>
    @elseif($screen === 'finished')
        <div class="brand-icon"><i class="fa-solid fa-flag-checkered"></i></div><div class="text-center mb-4"><h2 class="main-title mt-3">DAY 9 COMPLETED!</h2><p class="subtitle">Congratulations! You have completed your nine day mindset checking program.</p></div><div class="day7-success"><i class="fa-solid fa-circle-check"></i><span>Welcome to the next stage of your journey!</span></div>
        <div class="next-step-list">
            @foreach(['prime_meeting_link' => ['PRIME MEETING LINK', 'Join the prime meeting session.', 'fa-video'], 'super_group_link' => ['JOIN SUPER GROUP', 'Connect with the super group.', 'fa-users'], 'grade_group_link' => ['JOIN GRADE 1 GROUP', 'Connect with your Grade 1 team.', 'fa-graduation-cap'], 'pr_group_link' => ['JOIN PR GROUP', 'Stay connected with the PR team.', 'fa-bullhorn']] as $field => $item)
                <div class="next-step-card"><div class="step-icon"><i class="fa-solid {{ $item[2] }}"></i></div><div class="step-content"><h5>{{ $item[0] }}</h5><p>{{ $item[1] }}</p></div>@if($assignment->hr?->$field)<a href="{{ $assignment->hr->$field }}" target="_blank" rel="noopener noreferrer" class="step-btn">JOIN <i class="fa-solid fa-arrow-up-right-from-square"></i></a>@else<span class="step-btn disabled">Coming soon</span>@endif</div>
            @endforeach
        </div>
    @endif
    <div class="bottom-text"><i class="fa-solid fa-shield-halved"></i> Nine Day Mindset Checking Program</div>
</div></div></div></div></section></body></html>
