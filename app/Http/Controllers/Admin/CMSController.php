<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AboutPage;
use App\Models\CmsPage;
use App\Models\SocialMediaSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CMSController extends Controller
{
    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = CmsPage::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $cms = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.cms.index', compact('cms'))->render()
            ]);
        }
        
        return view('admin.cms.index', compact('cms'));
    }

    public function create(){
        return view('admin.cms.create');

    }

    public function store(Request $request)
    {
        $request->validate([
            'title'           => 'required',
            'content'         => 'required',
            'seo_title'       => 'required',
            'seo_keywords'    => 'required',
            'seo_description' => 'required',
        ]);

        $data = $request->only([
            'title',
            'content',
            'seo_title',
            'seo_keywords',
            'seo_description'
        ]);

        $data['slug'] = Str::slug($request->title);

        CmsPage::create($data);

        return redirect()->route('admin.cms.index')->with('success', 'Page created successfully!');
    }

     public function edit($id){
        $cms=CmsPage::findorFail($id);
        return view('admin.cms.edit',compact('cms'));

    }


    public function update(Request $request, $id)
    {
        $page = CmsPage::findOrFail($id);

        $request->validate([
            'title'           => 'required',
            'content'         => 'required',
            'seo_title'       => 'required',
            'seo_keywords'    => 'required',
            'seo_description' => 'required',
        ]);

        $data = $request->only([
            'title',
            'content',
            'seo_title',
            'seo_keywords',
            'seo_description'
        ]);

        $data['slug'] = Str::slug($request->title);

        $page->update($data);

        return redirect()->route('admin.cms.index')->with('success', 'Page updated successfully!');
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
        ]);

        $file = $request->file('file');
        $directory = public_path('uploads/cms');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return response()->json([
            'url' => URL::to('uploads/cms/' . $filename),
        ]);
    }

    public function destroy($id)
    {
        $page = CmsPage::findOrFail($id);

        $page->delete();

        return redirect()->back()->with('success', 'Page deleted successfully!');
    }

     public function about()
    {
        $about = AboutPage::first();
        return view('admin.cms.about', compact('about'));
    }

     public function about_update(Request $request)
    {
        $about = AboutPage::first();

        if (!$about) {
            $about = new AboutPage();
        }

        // Image upload
          if ($request->hasFile('banner_image')) {
            $file = $request->file('banner_image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/about'), $filename); // Move to public/uploads/about
            $about->banner_image = 'uploads/about/'.$filename;
        }

        // About Image
        if ($request->hasFile('about_image')) {
            $file = $request->file('about_image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/about'), $filename);
            $about->about_image = 'uploads/about/'.$filename;
        }

        // Commitment Image
        if ($request->hasFile('commitment_image')) {
            $file = $request->file('commitment_image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/about'), $filename);
            $about->commitment_image = 'uploads/about/'.$filename;
        }

        $about->banner_title = $request->banner_title;
        $about->about_title = $request->about_title;

        $about->about_description = $request->about_description;

        $about->who_we_are = $request->who_we_are;
        $about->vision = $request->vision;
        $about->mission = $request->mission;

        $about->core_values = $request->core_values;
        $about->services = $request->services;
        $about->industries = $request->industries;
        $about->why_choose = $request->why_choose;
        $about->seo_title = $request->seo_title;
        $about->seo_keywords = $request->seo_keywords;
        $about->seo_description = $request->seo_description;
        
        $about->commitment = $request->commitment;

        $about->save();

        return back()->with('success','Updated Successfully');
    }

    public function socialMediaSettings()
    {
        $settings = SocialMediaSetting::first();
        return view('admin.cms.social_media', compact('settings'));
    }

    public function saveSocialMediaSettings(Request $request)
    {
        $request->validate([
            'facebook_url'  => 'nullable|url|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'threads_url'   => 'nullable|url|max:500',
            'telegram_url'  => 'nullable|url|max:500',
        ]);

        $settings = SocialMediaSetting::first();

        if (!$settings) {
            $settings = new SocialMediaSetting();
        }

        $settings->facebook_url = $request->facebook_url;
        $settings->instagram_url = $request->instagram_url;
        $settings->threads_url = $request->threads_url;
        $settings->telegram_url = $request->telegram_url;

        $settings->save();

        return back()->with('success', 'Social Media Settings updated successfully.');
    }
}
