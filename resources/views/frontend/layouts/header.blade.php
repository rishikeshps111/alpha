 @php
$site= \App\Models\SiteSetting::first();
 @endphp
 <header class="header-logo-only" style="padding: 10px 0; background: #fff; border-bottom: 1px solid #eee;">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="thumbnail">
                        <a href="{{route('home')}}">
                            @if($site->logo)
                            <img src="{{asset($site->logo)}}" alt="logo" style="max-height: 55px; width: auto;">
                            @endif
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>