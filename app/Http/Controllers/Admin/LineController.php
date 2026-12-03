<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Line;
use Illuminate\Http\Request;

class LineController extends Controller
{
    public function index(Request $request)
    {
         $entries = $request->get('entries', 10);
        $query = Line::query();     
        
        if ($request->filled('search')) {
            $query->where('line_name', 'LIKE', '%' . $request->search . '%');
        }
       
        $lines = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.lines.index', compact('lines'))->render()
            ]);
        }
        return view('admin.lines.index', compact('lines'));
    }

    public function create()
    {
        return view('admin.lines.create');
    }

    // Store
    public function store(Request $request)
    {
        $request->validate([
            'line_name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        Line::create($request->all());

        return redirect()->route('admin.lines.index')->with('success', 'Line added successfully');
    }

    // Edit Page
    public function edit($id)
    {
        $line = Line::findOrFail($id);
        return view('admin.lines.edit', compact('line'));
    }

    // Update
    public function update(Request $request, $id)
    {
        $request->validate([
            'line_name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        $line = Line::findOrFail($id);
        $line->update($request->all());

        return redirect()->route('admin.lines.index')->with('success', 'Line updated successfully');
    }

    // Delete
    public function destroy($id)
    {
        Line::findOrFail($id)->delete();
        return back()->with('success', 'Line deleted successfully');
    }
}
