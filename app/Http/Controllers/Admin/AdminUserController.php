<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminUser;
use App\Models\Role;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index()
    {
        $adminUsers = Admin::with('role')->where('id','!=',1)->latest()->paginate(10);
        return view('admin.admin-users.index', compact('adminUsers'));
    }

    public function create()
    {
        $roles = Role::all();
        return view('admin.admin-users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:admins,email',
            'password' => 'required|min:6',
            // 'role_id'  => 'required|exists:roles,id',
        ]);

        Admin::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => bcrypt($request->password),
            'show_password' =>$request->password,
            // 'role_id'  => $request->role_id,
        ]);

        return redirect()->route('admin.admin-users.index')->with('success', 'Admin user added successfully.');
    }

    public function edit($id)
    {
        $adminUser = Admin::findOrFail($id);
        $roles = Role::all();

        return view('admin.admin-users.edit', compact('adminUser', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $adminUser = Admin::findOrFail($id);

        $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|unique:admins,email,' . $adminUser->id,
            // 'role_id' => 'required|exists:roles,id',
        ]);

        $data = [
            'name'    => $request->name,
            'email'   => $request->email,
            // 'role_id' => $request->role_id,
        ];

        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
            $data['show_password'] =$request->password;
        }

        $adminUser->update($data);

        return redirect()->route('admin.admin-users.index')->with('success', 'Admin user updated successfully.');
    }

    public function destroy($id)
    {
        $adminUser = Admin::findOrFail($id);

        if ($adminUser->isProtected()) {
            return redirect()
                ->route('admin.admin-users.index')
                ->with('error', 'The primary admin account cannot be deleted.');
        }

        $adminUser->delete();

        return redirect()->route('admin.admin-users.index')->with('success', 'Admin user deleted successfully.');
    }
    
    public function enquiry_list(Request $request){
        $entries = $request->get('entries', 10);
        $query = Contact::query();  
       
        $contact = $query->orderBy('id', 'desc')->paginate($entries);
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.enquiry_list', compact('contact'))->render()
            ]);
        }
        
        return view('admin.enquiry_list', compact('contact'));
    }
    
    public function enquiry_destroy($id)
    {
        $adminUser = Contact::findOrFail($id);
        $adminUser->delete();

        return redirect()->route('admin.enquiry.list')->with('success', 'Enquiry deleted successfully.');
    }
    
}
