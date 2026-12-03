@forelse($notifications as $notification)
    <a href="{{ route('admin.notification.read', $notification->id) }}"
       class="dropdown-item {{ $notification->is_read ? '' : 'fw-bold' }}">
        {{ $notification->message }}
    </a>
@empty
    <span class="dropdown-item">No notifications</span>
@endforelse