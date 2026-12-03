<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Level;
use Illuminate\Http\Request;

class LevelController extends Controller
{
     public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Level::query();     
        
        if ($request->filled('search')) {
            $query->where('level_name', 'LIKE', '%' . $request->search . '%');
        }
       
        $levels = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.levels.index', compact('levels'))->render()
            ]);
        }
        
        return view('admin.levels.index', compact('levels'));
    }

    public function create()
    {
        return view('admin.levels.create');
    }

    // Store
    public function store(Request $request)
    {
        $request->validate([
            'level_name' => 'required|string|max:255',
            'percentage' => 'required|numeric|min:0|max:100',
            'description' => 'nullable|string'
        ]);

        Level::create($request->all());

        return redirect()->route('admin.levels.index')->with('success', 'Level added successfully');
    }

    // Edit Page
    public function edit($id)
    {
        $level = Level::findOrFail($id);
        return view('admin.levels.edit', compact('level'));
    }

    // Update
    public function update(Request $request, $id)
    {
        $request->validate([
            'level_name' => 'required|string|max:255',
            'percentage' => 'required|numeric|min:0|max:100',
            'description' => 'nullable|string'
        ]);

        $level = Level::findOrFail($id);
        $level->update($request->all());

        return redirect()->route('admin.levels.index')->with('success', 'Level updated successfully');
    }

    // Delete
    public function destroy($id)
    {
        Level::findOrFail($id)->delete();
        return back()->with('success', 'Level deleted successfully');
    }
}
