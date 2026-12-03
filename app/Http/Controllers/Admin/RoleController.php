<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;

class RoleController extends Controller
{
     public function index(Request $request)
    {
        $entries = $request->get('entries', 10);
        $query = Role::with(['permissions', 'designation']); 
       
        $roles = $query->orderBy('id', 'desc')->paginate($entries);
        $permissions = Permission::all();
        $designations = Designation::query()->orderBy('name')->get();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.roles.index', compact('roles','permissions','designations'))->render()
            ]);
        }
        return view('admin.roles.index', compact('roles','permissions','designations'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'designation_id' => 'nullable|exists:designations,id',
        ]);

        Role::create([
            'name' => $request->name,
            'designation_id' => $request->designation_id,
            'is_star_above' => $request->boolean('is_star_above'),
            'target_users' => $request->target_users,
            'access' => $request->access,
        ]);

        return redirect()->route('admin.roles.index')->with('success', 'Role added successfully.');
    }
    
    public function edit($id,Request $request)
    {
         $entries = $request->get('entries', 10);
        $query = Role::with(['permissions', 'designation']); 
       
        $roles = $query->orderBy('id', 'desc')->paginate($entries);
        $permissions = Permission::all();
        $designations = Designation::query()->orderBy('name')->get();
        $role = Role::findOrFail($id);

        if ($role->isProtected()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'The primary admin role cannot be edited.');
        }

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.roles.index', compact('roles','permissions','role','designations'))->render()
            ]);
        }
        return view('admin.roles.index', compact('role', 'roles','permissions','designations'));
    }
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'designation_id' => 'nullable|exists:designations,id',
            'target_users' => 'nullable|numeric',
        ]);
    
        $role = Role::findOrFail($id);

        if ($role->isProtected()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'The primary admin role cannot be edited.');
        }
    
        $role->update([
            'name' => $request->name,
            'designation_id' => $request->designation_id,
            'is_star_above' => $request->boolean('is_star_above'),
            'target_users' => $request->target_users,
            'access' => $request->access,
        ]);
    
        return redirect()->route('admin.roles.index')
            ->with('success', 'Role updated successfully!');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);

        if ($role->isProtected()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'The primary admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
    
    public function updatePermissions(Request $request, $roleId)
    {
        $role = Role::findOrFail($roleId);

        if ($role->isProtected()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'The primary admin role permissions cannot be changed.');
        }
    
        $role->permissions()->sync($request->permissions ?? []);
    
        return redirect()->back()->with('success', 'Permissions updated successfully.');
    }
    
    
}
