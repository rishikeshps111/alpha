<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UpLine;
use Illuminate\Http\Request;

class UpLineController extends Controller
{
    public function index(Request $request)
    {
         $entries = $request->get('entries', 10);
        $query = UpLine::query();     
        
        if ($request->filled('search')) {
            $query->where('line_name', 'LIKE', '%' . $request->search . '%');
        }
       
        $lines = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.uplines.index', compact('lines'))->render()
            ]);
        }
        return view('admin.uplines.index', compact('lines'));
    }

    public function create()
    {
        return view('admin.uplines.create');
    }

    // Store
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        UpLine::create($request->all());

        return redirect()->route('admin.uplines.index')->with('success', 'UpLine added successfully');
    }

    // Edit Page
    public function edit($id)
    {
        $line = UpLine::findOrFail($id);
        return view('admin.uplines.edit', compact('line'));
    }

    // Update
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        $line = UpLine::findOrFail($id);
        $line->update($request->all());

        return redirect()->route('admin.uplines.index')->with('success', 'UpLine updated successfully');
    }

    // Delete
    public function destroy($id)
    {
        UpLine::findOrFail($id)->delete();
        return back()->with('success', 'UpLine deleted successfully');
    }
}
