<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Country::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $country = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.location.country.index', compact('country'))->render()
            ]);
        }
        
        return view('admin.location.country.index', compact('country'));
    }

    public function create(){
        return view('admin.location.country.create');
    }

     public function store(Request $request)
    {
          $request->validate([
            'name'     => 'required|string|max:255',
            'status'   => 'required|in:Active,Inactive',
            // 'is_default' => 'required|in:0,1',
        ]);

        Country::create([
            'name'     => $request->name,
            'nationality' =>$request->nationality,
            'status'   => $request->status,
            // 'is_default' => $request->is_default,
        ]);

        return redirect()->route('admin.country.index')->with('success', 'Country added successfully.');
    }

    public function edit($id){
        $count=Country::findorFail($id);
        return view('admin.location.country.edit',compact('count'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'status'   => 'required|in:Active,Inactive',
        ]);

        $industry = Country::findOrFail($id);

        $industry->update([
            'name'     => $request->name,
            'nationality' =>$request->nationality,
            'status'   => $request->status,
            // 'is_default' => $request->is_default,
        ]);

        return redirect()->route('admin.country.index')->with('success', 'Country updated successfully.');
    }

     public function destroy(string $id)
    {
         $industry = Country::findOrFail($id);
        $industry->delete();

        return redirect()->route('admin.country.index')->with('success', 'Country deleted successfully.');
    }


    public function states(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = State::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $state = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.location.state.index', compact('state'))->render()
            ]);
        }
        
        return view('admin.location.state.index', compact('state'));
    }

    public function state_create(){
        $country=Country::where('status','Active')->get();
        return view('admin.location.state.create',compact('country'));
    }

     public function state_edit($id){
        $state=State::findorFail($id);
        $country=Country::where('status','Active')->get();
        return view('admin.location.state.create',compact('country','state'));
    }

    public function state_store(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
            'name' => 'required|string|max:255',
            'status' => 'required|in:Active,Inactive',
            // 'is_default' => 'required|boolean',
        ]);

        if ($request->is_default == 1) {
            State::where('country_id', $request->country_id)
                ->update(['is_default' => 0]);
        }

        State::create([
            'country_id' => $request->country_id,
            'name' => $request->name,
            'status' => $request->status,
            // 'is_default' => $request->is_default,
        ]);

        return redirect()->route('admin.states.index')->with('success', 'State added successfully');
    }

    public function state_update(Request $request, $id)
    {
        $state = State::findOrFail($id);

        $request->validate([
            'country_id' => 'required|exists:countries,id',
            'name' => 'required|string|max:255',
            'status' => 'required|in:Active,Inactive',
            // 'is_default' => 'required|boolean',
        ]);

        if ($request->is_default == 1) {
            State::where('country_id', $request->country_id)
                ->where('id', '!=', $id)
                ->update(['is_default' => 0]);
        }

        $state->update([
            'country_id' => $request->country_id,
            'name' => $request->name,
            'status' => $request->status,
            // 'is_default' => $request->is_default,
        ]);

        return redirect()->route('admin.states.index')->with('success', 'State updated successfully');
    }

    public function state_destroy($id)
    {
        $state = State::findOrFail($id);
        $state->delete();

        return redirect()->back()->with('success', 'State deleted successfully');
    }

    public function city(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = City::query();     
        
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }
       
        $city = $query->orderBy('id', 'desc')->paginate($entries);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.location.city.index', compact('city'))->render()
            ]);
        }
        
        return view('admin.location.city.index', compact('city'));
    }

    public function getStates($country_id)
    {
        $states = State::where('country_id', $country_id)
                    ->where('status', 'Active')
                    ->get();

        // Return JSON
        return response()->json($states);
    }

    public function getCities($state_id)
    {
        $cities = City::where('state_id', $state_id)->get();
        return response()->json($cities);
    }

    public function city_create(){
        $country=Country::where('status','Active')->get();
        return view('admin.location.city.create',compact('country'));
    }

    public function city_store(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
            'state_id' => 'required|exists:states,id',
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'status' => 'required|in:Active,Inactive',
            // 'is_default' => 'nullable|boolean',
        ]);

        // Handle image upload

        $imagePath = null;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '.' . $image->getClientOriginalExtension();
            $imagePath     = 'uploads/cities/' . $imageName;
            $image->move(public_path('uploads/cities'), $imageName);
        }

        if ($request->is_default == 1) {
            City::where('state_id', $request->state_id)
                ->update(['is_default' => 0]);
        }

        City::create([
            'country_id' => $request->country_id,
            'state_id' => $request->state_id,
            'name' => $request->name,
            'image' => $imagePath,
            'status' => $request->status,
            // 'is_default' => $request->is_default,
            // 'featured' =>$request->featured,
        ]);

        return redirect()->route('admin.city.index')->with('success', 'City added successfully');
    }

    public function city_edit($id){
        $city=City::findorFail($id);
        $country=Country::where('status','Active')->get();
        return view('admin.location.city.edit',compact('country','city'));
    }

     public function city_update(Request $request, $id)
    {
        $city = City::findOrFail($id);

        $request->validate([
            'country_id' => 'required|exists:countries,id',
            'state_id' => 'required|exists:states,id',
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'status' => 'required|in:Active,Inactive',
            'is_default' => 'nullable|boolean',
        ]);

        // Handle image upload
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('uploads/cities'), $imageName);
            $imagePath = 'uploads/cities/' . $imageName;
        } else {
            $imagePath = $city->image ?? null; // keep existing image if update
        }

        if ($request->is_default == 1) {
            City::where('state_id', $request->state_id)
                ->where('id', '!=', $id)
                ->update(['is_default' => 0]);
        }

        $city->update([
            'country_id' => $request->country_id,
            'state_id' => $request->state_id,
            'name' => $request->name,
            'image' => $imagePath,
            'status' => $request->status,
            'is_default' => $request->is_default,
            'featured' => $request->featured,
        ]);

        return redirect()->route('admin.city.index')->with('success', 'City updated successfully');
    }

    public function city_destroy($id)
    {
        $city = City::findOrFail($id);
        if ($city->is_default == 1) {
            return redirect()->back()->with('error', 'Default city cannot be deleted');
        }

        $city->delete();

        return redirect()->back()->with('success', 'City deleted successfully');
    }



}
