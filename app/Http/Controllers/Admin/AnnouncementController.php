<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return datatables()->eloquent(Announcement::query()->select('announcements.*'))
                ->addIndexColumn()
                ->editColumn('status', fn (Announcement $announcement) => '<div class="form-check form-switch"><input class="form-check-input announcement-status" type="checkbox" data-id="'.$announcement->id.'" '.($announcement->status === 'active' ? 'checked' : '').'></div>')
                ->addColumn('action', fn (Announcement $announcement) => '<button type="button" class="btn btn-sm btn-primary announcement-edit" data-id="'.$announcement->id.'"><i class="fa-solid fa-pen"></i></button> <button type="button" class="btn btn-sm btn-danger announcement-delete" data-id="'.$announcement->id.'"><i class="fa-solid fa-trash"></i></button>')
                ->rawColumns(['status', 'action'])
                ->toJson();
        }

        return view('admin.announcements.index');
    }

    public function store(Request $request)
    {
        $announcement = Announcement::create($this->validatedData($request));

        return response()->json(['status' => true, 'message' => 'Announcement created successfully.', 'data' => $announcement], 201);
    }

    public function show(Announcement $announcement)
    {
        return response()->json(['status' => true, 'data' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $announcement->update($this->validatedData($request));

        return response()->json(['status' => true, 'message' => 'Announcement updated successfully.', 'data' => $announcement]);
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return response()->json(['status' => true, 'message' => 'Announcement deleted successfully.']);
    }

    public function updateStatus(Request $request, Announcement $announcement)
    {
        $data = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $announcement->update($data);

        return response()->json(['status' => true, 'message' => 'Announcement status updated successfully.']);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'position' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }
}
