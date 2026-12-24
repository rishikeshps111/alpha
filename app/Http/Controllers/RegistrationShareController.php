<?php

namespace App\Http\Controllers;

use App\Models\RegistrationApplication;
use App\Models\RegistrationShareLink;
use Illuminate\Http\Request;

class RegistrationShareController extends Controller
{
    public function show(Request $request, string $token)
    {
        $shareLink = RegistrationShareLink::with('userGroup')
            ->where('token_hash', hash('sha256', $token))->firstOrFail();
        $search = trim((string) $request->query('q', ''));
        $search = mb_substr($search, 0, 100);

        $query = RegistrationApplication::query()
            ->with(['state:id,name', 'district:id,name', 'language:id,name', 'userGroup:id,name'])
            ->with('guestSession:id,registration_application_id,wfa_owner_name,unlocked_at')
            ->whereBetween('created_at', [
                $shareLink->start_date->format('Y-m-d').' 00:00:00',
                $shareLink->end_date->format('Y-m-d').' 23:59:59',
            ]);
        if ($shareLink->registration_user_group_id !== null) {
            $query->where('registration_user_group_id', $shareLink->registration_user_group_id);
        }
        if ($search !== '') {
            $query->where(function ($matches) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $matches->where('name', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhere('created_at', 'like', $like)
                    ->orWhereHas('state', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('district', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('language', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('userGroup', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('guestSession', fn ($q) => $q->where('wfa_owner_name', 'like', $like));
            });
        }

        $registrations = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return response()->view('registration-share.show', compact('shareLink', 'registrations', 'search'))
            ->header('Cache-Control', 'private, no-store');
    }
}
