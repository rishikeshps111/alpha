<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Role;
use Illuminate\Http\Request;

class ContentManagementController extends Controller
{
    public function index(Request $request){

        $entries = $request->get('entries', 10);
        $query = Content::query();     
        
        if ($request->filled('search')) {
            $query->where('title', 'LIKE', '%' . $request->search . '%');
        }
        
        if ($request->filled('type')) {
            $query->where('type' , $request->type );
        }
       
        $content = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.content.index', compact('content'))->render()
            ]);
        }
        return view('admin.content.index',compact('content'));
    }

    public function create(){
        $categories = \App\Models\ContentCategory::orderBy('name')->pluck('name')->all(); 
         $roles = Role::get();
        return view('admin.content.create',compact('categories','roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'type' => 'required|in:video,document,link',
            'category' => ['nullable', 'string', 'max:191', \Illuminate\Validation\Rule::in(array_merge(\App\Models\ContentCategory::pluck('name')->all(), isset($content) ? [$content->category] : []))],
             'video_type' => 'required_if:type,video',
            'video_file' => 'required_if:video_type,upload|mimes:mp4,mov,avi|max:51200',
            'video_url' => 'required_if:video_type,url',
            'file' => 'required_if:type,document|mimes:pdf',
            'link' => 'required_if:type,link',
            'passcode' => 'nullable|string|max:255',

            // 'assign_role' => 'required_if:type,video'
        ]);

        $data = $request->all();

        if ($request->video_type == 'upload' && $request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $filename = time().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads/videos'), $filename);

            $data['video_url'] = 'uploads/videos/'.$filename;
        }

        if (!in_array($request->type, ['video', 'link'], true)) {
            $data['passcode'] = null;
        }
        

        // File Upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/content'), $filename);
            $data['file'] = 'uploads/content/' . $filename;
        }

        Content::create($data);

        return redirect()->route('admin.content.index')->with('success', 'Content Added Successfully');
    }

    public function edit($id){
        $categories = \App\Models\ContentCategory::orderBy('name')->pluck('name')->all(); 
         $roles = Role::get();
         $content=Content::findorFail($id);
         if ($content->category && !in_array($content->category, $categories)) $categories[] = $content->category;
        return view('admin.content.edit',compact('categories','roles','content'));
    }

    public function update(Request $request, $id)
    {
        $content = Content::findOrFail($id);

        $request->validate([
            'title' => 'required',
            'type' => 'required|in:video,document,link',
            'category' => ['nullable', 'string', 'max:191', \Illuminate\Validation\Rule::in(array_merge(\App\Models\ContentCategory::pluck('name')->all(), isset($content) ? [$content->category] : []))],

            'video_type' => 'required_if:type,video',
            'video_file' => 'required_if:video_type,upload|mimes:mp4,mov,avi|max:51200',
            'video_url' => 'required_if:video_type,url',
            'file' => 'nullable|mimes:pdf',
            'link' => 'required_if:type,link',
            'passcode' => 'nullable|string|max:255',

            // 'assign_role' => 'required_if:type,video'
        ]);

        $data = $request->all();

        if ($request->type == 'video') {

            if ($request->video_type == 'upload' && $request->hasFile('video_file')) {

                if ($content->video_url && file_exists(public_path($content->video_url))) {
                    unlink(public_path($content->video_url));
                }

                $file = $request->file('video_file');
                $filename = time().'_'.$file->getClientOriginalName();
                $file->move(public_path('uploads/videos'), $filename);

                $data['video_url'] = 'uploads/videos/'.$filename;
            }

            if ($request->video_type == 'url') {
                $data['video_url'] = $request->video_url;
            }

            $data['file'] = null;
            $data['link'] = null;
        }

        if ($request->hasFile('file')) {

            if ($content->file && file_exists(public_path($content->file))) {
                unlink(public_path($content->file));
            }

            $file = $request->file('file');
            $filename = time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/content'), $filename);

            $data['file'] = 'uploads/content/' . $filename;
        }

        if ($request->type == 'link') {
            $data['video_url'] = null;
            $data['file'] = null;
        } elseif ($request->type == 'document') {
            $data['passcode'] = null;
        }

        $content->update($data);

        return redirect()->route('admin.content.index')->with('success', 'Content Updated Successfully');
    }

    public function destroy($id)
    {
        $content = Content::findOrFail($id);

        // Delete uploaded file if exists
        if ($content->file && file_exists(public_path($content->file))) {
            unlink(public_path($content->file));
        }

        $content->delete();

        return redirect()->route('admin.content.index')->with('success', 'Content Deleted Successfully');
    }
    
    public function preview($id)
    {
        $content = Content::findOrFail($id);
        return view('admin.content.preview', compact('content'));
    }


}
