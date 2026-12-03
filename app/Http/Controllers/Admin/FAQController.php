<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FAQController extends Controller
{
    
    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Faq::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $faq = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.faq.index', compact('faq'))->render()
            ]);
        }
        
        return view('admin.faq.index', compact('faq'));
    }

    public function create(){
        return view('admin.faq.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'question' => 'required',
            'answer'   => 'nullable',
        ]);

        Faq::create($request->only('question','answer'));

        return redirect()->route('admin.faq.index')->with('success', 'FAQ created successfully!');
    }

     public function edit($id)
    {
        $faq = Faq::findOrFail($id);
        return view('admin.faq.edit', compact('faq'));
    }

    public function update(Request $request, $id)
    {
        $faq = Faq::findOrFail($id);

        $request->validate([
            'question' => 'required',
            'answer'   => 'nullable',
        ]);

        $faq->update($request->only('question','answer'));

        return redirect()->route('admin.faq.index')->with('success', 'FAQ updated successfully!');
    }

    public function destroy($id)
    {
        $faq = Faq::findOrFail($id);
        $faq->delete();

        return redirect()->route('admin.faq.index')->with('success', 'FAQ deleted successfully!');
    }

}
