<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\AnnouncementNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AnnouncementNoticeController extends Controller
{
    public function index()
    {
        return view('admin.notifications.announcements', ['notices' => AnnouncementNotice::latest('id')->paginate(20)]);
    }
    private function data(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'short_description' => 'required|string|max:2000',
            'display_datetime' => 'nullable|date_format:Y-m-d\TH:i',
            'delivery_weekdays' => 'nullable|array|min:1',
            'delivery_weekdays.*' => 'integer|between:0,6|distinct',
            'delivery_time' => 'nullable|required_with:delivery_weekdays|date_format:H:i',
            'is_active' => 'required|boolean',
        ]);
    }
    public function store(Request $request)
    {
        AnnouncementNotice::create($this->data($request));
        return back()->with('success', 'Announcement notification added.');
    }
    public function update(Request $request, AnnouncementNotice $notice)
    {
        $data = $this->data($request);
        $notice->update($data + ['revision' => DB::raw('revision + 1')]);
        return back()->with('success', 'Announcement notification updated.');
    }
    public function destroy(AnnouncementNotice $notice)
    {
        $notice->delete();
        return back()->with('success', 'Announcement notification removed.');
    }
}
