<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\AnnouncementNotice;
use App\Services\MobileNotificationService;
use Illuminate\Http\Request;
class MobileNotificationController extends Controller
{
    public function index(Request $request, MobileNotificationService $service)
    {
        $service->sync($request->user());
        $query = $service->visible($request->user());
        $unread = (clone $query)->whereNull('read_at')->count();
        $items = $query->orderByDesc('event_at')->orderByDesc('id')->paginate(30);
        $items->through(fn ($item) => $item->only(['id', 'type', 'title', 'message', 'data', 'event_at', 'read_at']));
        return response()->json(['status' => true, 'timezone' => 'Asia/Kolkata', 'unread_count' => $unread, 'data' => $items]);
    }
    public function read(Request $request, int $notification, MobileNotificationService $service)
    {
        $item = $service->visible($request->user())->findOrFail($notification);
        if (!$item->read_at) $item->update(['read_at' => now()]);
        return response()->json(['status' => true, 'data' => ['id' => $item->id, 'read_at' => $item->read_at]]);
    }
    public function announcements()
    {
        return response()->json(['status' => true, 'data' => AnnouncementNotice::where('is_active', true)->latest('id')->paginate(30)]);
    }
    public function announcement(int $notice)
    {
        return response()->json(['status' => true, 'data' => AnnouncementNotice::where('is_active', true)->findOrFail($notice)]);
    }
}
