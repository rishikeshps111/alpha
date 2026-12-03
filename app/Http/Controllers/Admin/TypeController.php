<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Type;
use Illuminate\Http\Request;

class TypeController extends Controller
{
     public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Type::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $types = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.type.index', compact('types'))->render()
            ]);
        }
        return view('admin.type.index', compact('types'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.type.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
         $request->validate([
            'name'     => 'required|string|max:255',
            'status'   => 'required|in:Active,Inactive',
        ]);

        Type::create([
            'name'     => $request->name,
            'status'   => $request->status,
        ]);

        return redirect()->route('admin.types.index')->with('success', 'Type added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
           $type = Type::findOrFail($id);
        return view('admin.type.edit', compact('type'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
          $request->validate([
            'name'     => 'required|string|max:255',
            'status'   => 'required|in:Active,Inactive',
        ]);

        $type = Type::findOrFail($id);

        $type->update([
            'name'     => $request->name,
            'status'   => $request->status,
        ]);

        return redirect()->route('admin.types.index')->with('success', 'Type updated successfully.');
    
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
          $type = Type::findOrFail($id);
        $type->delete();

        return redirect()->route('admin.types.index')->with('success', 'Type deleted successfully.');
    }
}
