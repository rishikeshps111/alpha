<?php
// app/Http/Controllers/Admin/HowItWorkController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\HowItWork;
use Illuminate\Support\Facades\Storage;

class HowItWorkController extends Controller
{
    public function index(Request $request)
    {
         $entries = $request->get('entries', 10);
        $query = HowItWork::query(); 
       
        $steps = $query->orderBy('step_number')->paginate($entries);
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.how_it_works.index', compact('steps'))->render()
            ]);
        }
        return view('admin.how_it_works.index', compact('steps'));
    }

    public function create()
    {
        return view('admin.how_it_works.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'step_number' => 'required|integer',
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png',
        ]);

  $data = $request->only(['step_number','title','description']);
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/how_it_works'), $filename); 
            $data['image'] = 'uploads/how_it_works/'.$filename; 
        }

        HowItWork::create($data);

        return redirect()->route('admin.how_it_works.index')->with('success','Step added successfully.');
    }

    public function edit( $id)
    {
        $howItWork=HowItWork::findorFail($id);
        return view('admin.how_it_works.edit', compact('howItWork'));
    }

    public function update(Request $request,  $id)
    {
        $request->validate([
            'step_number' => 'required|integer',
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png',
        ]);
        $howItWork=HowItWork::findorFail($id);
        $data = $request->only(['step_number','title','description']);
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($howItWork->image && file_exists(public_path($howItWork->image))) {
                unlink(public_path($howItWork->image));
            }
    
            // Store new image in public/uploads/how_it_works
            $file = $request->file('image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/how_it_works'), $filename);
            $data['image'] = 'uploads/how_it_works/'.$filename; // Save path to DB
        }

        $howItWork->update($data);

        return redirect()->route('admin.how_it_works.index')->with('success','Step updated successfully.');
    }

    public function destroy(HowItWork $id)
    {
        $howItWork=HowItWork::findorFail($id);
        if($howItWork->image) {
            Storage::disk('public')->delete($howItWork->image);
        }
        $howItWork->delete();

        return redirect()->back()->with('success','Step deleted successfully.');
    }
}