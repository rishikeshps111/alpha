<!DOCTYPE html>
<html lang="en">
@include('admin.layouts.header')
<body class="bodybg-img">

@include('admin.layouts.sidebar')

@php
$notifications = App\Models\Notification::where('is_read', 0)->latest()->take(5)->get();
$unreadCount = App\Models\Notification::where('is_read', 0)->count();
@endphp
<div class="main-content">
    <div class="topbar">
        <h5 class="mb-0">@yield('title')</h5>
         <div class="top-right-end">
            <li class="nav-item dropdown">
                <a class="nav-link position-relative" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa fa-bell"></i>
                    @if($unreadCount > 0)
                        <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>
            
                <ul class="dropdown-menu dropdown-menu-end p-2" style="width:300px;">
                    @forelse($notifications as $notification)
                            <li>
                                 @if($notification->job_application_id)
                                <a style="color:#000;" href="{{ route('admin.applied.job.show', $notification->job_application_id) }}" class="dropdown-item {{ $notification->is_read ? '' : 'fw-bold' }}">
                                    {{ $notification->message }}
                                </a>
                            @elseif($notification->user_id)
                                 <a style="color:#000;" href="{{ route('admin.users.index', ['notification_id' => $notification->id]) }}" class="dropdown-item {{ $notification->is_read ? '' : 'fw-bold' }}">
                                     {{ $notification->message }}
                                </a>
                            @endif
                        </li>
                    @empty
                        <li>
                            <span class="dropdown-item">No notifications</span>
                        </li>
                    @endforelse
                </ul>
            </li>
                        
            <span>{{ Auth::guard('admin')->user()->role->name ?? '' }}</span>

            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <div class="page-content">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </div>
</div>

 


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script src="{{asset('assets/vendor/apexcharts/apexcharts.min.js')}}"></script>
  {{--<script src="{{asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')}}"></script>--}}
  <script src="{{asset('assets/vendor/chart.js/chart.umd.js')}}"></script>
  <script src="{{asset('assets/vendor/echarts/echarts.min.js')}}"></script>
  <script src="{{asset('assets/vendor/quill/quill.js')}}"></script>
  <script src="{{asset('assets/vendor/simple-datatables/simple-datatables.js')}}"></script>
  <script src="{{asset('assets/vendor/tinymce/tinymce.min.js')}}"></script>
  <script src="{{asset('assets/vendor/php-email-form/validate.js')}}"></script> 
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
{{--<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>--}}
 <script>
setInterval(function(){
    fetch("{{ route('admin.notification.data') }}")
    .then(res => res.json())
    .then(data => {
        var nc = document.getElementById('notif-count');
        var nl = document.getElementById('notif-list');
        if (nc) nc.innerText = data.count;
        if (nl) nl.innerHTML = data.html;
    });
}, 10000);
</script>

@yield('scripts')

</body>
</html>