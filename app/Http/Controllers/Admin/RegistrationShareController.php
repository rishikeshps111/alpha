<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistrationShareLink;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationShareController extends Controller
{
    public function store(Request $request)
    {
        abort_unless((int) $request->user('admin')?->role_id === Role::PRIMARY_ROLE_ID, 403);

        $data = $request->validate([
            'user_group_id' => ['nullable', 'integer', Rule::exists('registration_user_groups', 'id')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $token = bin2hex(random_bytes(32));
        RegistrationShareLink::create([
            'token_hash' => hash('sha256', $token),
            'token' => $token,
            'registration_user_group_id' => $data['user_group_id'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'created_by' => $request->user('admin')->id,
        ]);

        return redirect()->route('admin.registration-app.index')
            ->with('success', 'Public registration link created. Copy it from the links below.');
    }

    public function destroy(Request $request, RegistrationShareLink $shareLink)
    {
        abort_unless((int) $request->user('admin')?->role_id === Role::PRIMARY_ROLE_ID, 403);

        $shareLink->delete();

        return redirect()->route('admin.registration-app.index')
            ->with('success', 'Public registration link removed.');
    }
}
