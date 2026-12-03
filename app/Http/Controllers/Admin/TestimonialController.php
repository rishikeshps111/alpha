<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    
    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Testimonial::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $testimonial = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.testimonial.index', compact('testimonial'))->render()
            ]);
        }
        
        return view('admin.testimonial.index', compact('testimonial'));
    }

    public function create(){
        return view('admin.testimonial.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'testimonial' => 'required|string',
             'rating' => 'required|integer|min:1|max:5',
        ]);

        Testimonial::create($request->only('name','testimonial','title','status','rating'));

        return redirect()->route('admin.testimonials.index')->with('success','Testimonial added successfully!');
    }

    public function edit($id)
    {
        $testi = Testimonial::findOrFail($id);
        return view('admin.testimonial.edit', compact('testi'));
    }

    public function update(Request $request, $id)
    {
        $testimonial = Testimonial::findOrFail($id);

        $request->validate([
            'name'        => 'required|string|max:255',
            'testimonial' => 'required|string',
             'rating' => 'required|integer|min:1|max:5',
        ]);

        $testimonial->update($request->only('name','testimonial','title','status','rating'));

        return redirect()->route('admin.testimonials.index')->with('success','Testimonial updated successfully!');
    }

    public function destroy($id)
    {
        $testimonial = Testimonial::findOrFail($id);
        $testimonial->delete();

        return redirect()->route('admin.testimonials.index')->with('success','Testimonial deleted successfully!');
    }

}
