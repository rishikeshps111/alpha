<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\IndependentAlarm;
use App\Models\SkillLevel;
use Illuminate\Http\Request;
class IndependentAlarmController extends Controller
{
    public function index()
    {
        return view('admin.settings.independent-alarm', ['alarms' => IndependentAlarm::orderBy('alarm_time')->get(), 'skillLevels' => SkillLevel::orderBy('id')->get()]);
    }
    public function update(Request $request, ?IndependentAlarm $alarm = null)
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'alarm_time' => 'required|date_format:H:i',
            'enabled' => 'required|boolean', 'skill_level_ids' => 'required|array|min:1',
            'skill_level_ids.*' => 'required|integer|distinct|exists:skill_levels,id']);
        $data['skill_level_ids'] = array_map('intval', $data['skill_level_ids']);
        ($alarm ?? new IndependentAlarm)->fill($data)->save();
        return back()->with('success', 'Daily alarm saved.');
    }
    public function destroy(IndependentAlarm $alarm)
    {
        $alarm->delete();
        return back()->with('success', 'Daily alarm deleted.');
    }
}
