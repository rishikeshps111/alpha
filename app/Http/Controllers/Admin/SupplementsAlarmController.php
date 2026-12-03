<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SessionTitle;
use App\Models\SupplementAlarm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplementsAlarmController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('supplements_alarms.index');

        $entries = $request->get('entries', 10);
        $query = SupplementAlarm::with(['sessionTitle', 'user', 'createdByAdmin']);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($builder) use ($search) {
                $builder->where('session_title', 'like', '%' . $search . '%')
                    ->orWhereHas('sessionTitle', function ($sessionTitleQuery) use ($search) {
                        $sessionTitleQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('distributor_id', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('createdByAdmin', function ($adminQuery) use ($search) {
                        $adminQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        $supplementAlarms = $query->latest()->paginate($entries);

        return view('admin.supplements-alarms.index', [
            'supplementAlarms' => $supplementAlarms,
            'canCreate' => $this->hasPermission('supplements_alarms.create'),
            'canEdit' => $this->hasPermission('supplements_alarms.edit'),
            'canDelete' => $this->hasPermission('supplements_alarms.delete'),
        ]);
    }

    public function create()
    {
        $this->authorizePermission('supplements_alarms.create');

        return view('admin.supplements-alarms.create', [
            'sessionTitles' => $this->sessionTitles(),
            'users' => $this->users(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizePermission('supplements_alarms.create');

        SupplementAlarm::create($this->payload($request));

        return redirect()->route('admin.supplements-alarms.index')->with('success', 'Supplements alarm created successfully.');
    }

    public function edit($id)
    {
        $this->authorizePermission('supplements_alarms.edit');

        $supplementAlarm = SupplementAlarm::with(['sessionTitle', 'user', 'createdByAdmin'])->findOrFail($id);

        return view('admin.supplements-alarms.edit', [
            'supplementAlarm' => $supplementAlarm,
            'sessionTitles' => $this->sessionTitles(),
            'users' => $this->users(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizePermission('supplements_alarms.edit');

        $supplementAlarm = SupplementAlarm::findOrFail($id);
        $supplementAlarm->update($this->payload($request, $supplementAlarm));

        return redirect()->route('admin.supplements-alarms.index')->with('success', 'Supplements alarm updated successfully.');
    }

    public function destroy($id)
    {
        $this->authorizePermission('supplements_alarms.delete');

        $supplementAlarm = SupplementAlarm::findOrFail($id);
        $supplementAlarm->delete();

        return redirect()->route('admin.supplements-alarms.index')->with('success', 'Supplements alarm deleted successfully.');
    }

    private function payload(Request $request, ?SupplementAlarm $supplementAlarm = null): array
    {
        $validated = $request->validate([
            'session_title_id' => 'required|exists:session_titles,id',
            'user_id' => 'required|exists:users,id',
            'session_time' => 'required|date_format:H:i',
            'description' => 'nullable|string',
            'status' => 'required|in:Active,Inactive',
        ]);

        $sessionTitle = SessionTitle::query()->findOrFail($validated['session_title_id']);
        $adminUser = Auth::guard('admin')->user();

        return [
            'session_title_id' => $sessionTitle->id,
            'session_title' => $sessionTitle->name,
            'user_id' => $validated['user_id'],
            'created_by_admin_user_id' => $supplementAlarm?->created_by_admin_user_id ?? $adminUser?->id,
            'session_time' => $validated['session_time'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ];
    }

    private function sessionTitles()
    {
        return SessionTitle::query()->active()->orderBy('name')->get();
    }

    private function users()
    {
        return User::query()->orderBy('name')->get(['id', 'name', 'distributor_id', 'status']);
    }

    private function authorizePermission(string $slug): void
    {
        abort_unless($this->hasPermission($slug), 403);
    }

    private function hasPermission(string $slug): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin && $admin->hasPermission($slug);
    }
}