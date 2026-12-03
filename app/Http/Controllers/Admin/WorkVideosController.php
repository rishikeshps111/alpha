<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Type;
use App\Models\WorkVideo;
use Illuminate\Http\Request;

class WorkVideosController extends Controller
{
     public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = WorkVideo::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $types = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.work_videos.index', compact('types'))->render()
            ]);
        }
        return view('admin.work_videos.index', compact('types'));
    }

     public function create()
    {
        $types= Type:: where('status','Active')->get();
        return view('admin.work_videos.create',compact('types'));
    }

    public function store(Request $request)
    {
         $request->validate([
            'name'     => 'required|string|max:255',
            'status'   => 'required|in:Active,Inactive',
        ]);

        WorkVideo::create([
            'name'     => $request->name,
            'status'   => $request->status,
            'type_id'  => $request->type_id,
            'link'     => $request->link,
        ]);

        return redirect()->route('admin.work-videos.index')->with('success', 'Work Video added successfully.');
    }



}
