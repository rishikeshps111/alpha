<?php

namespace App\Http\Controllers;

use App\Models\RegistrationApplication;
use App\Models\RegistrationShareLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RegistrationShareController extends Controller
{
    public function show(Request $request, string $token)
    {
        $shareLink = $this->shareLink($token);
        $search = trim((string) $request->query('q', ''));
        $search = mb_substr($search, 0, 100);

        $query = $this->registrationsFor($shareLink)
            ->with(['state:id,name', 'district:id,name', 'language:id,name', 'userGroup:id,name']);
        if ($search !== '') {
            $query->where(function ($matches) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $matches->where('name', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhere('created_at', 'like', $like)
                    ->orWhereHas('state', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('district', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('language', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('userGroup', fn ($q) => $q->where('name', 'like', $like));
            });
        }

        $registrations = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();
        return response()->view('registration-share.show', compact('shareLink', 'registrations', 'search'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function updateStatus(Request $request, string $token, RegistrationApplication $registration)
    {
        $shareLink = $this->shareLink($token);
        abort_unless($this->registrationsFor($shareLink)->whereKey($registration->id)->exists(), 404);
        $data = $request->validate(['is_marked' => ['required', 'boolean']]);
        $registration->update(['is_marked' => $data['is_marked']]);

        return response()->json(['is_marked' => $registration->is_marked])
            ->header('Cache-Control', 'private, no-store');
    }

    private function shareLink(string $token): RegistrationShareLink
    {
        return RegistrationShareLink::with('userGroup')
            ->where('token_hash', hash('sha256', $token))->firstOrFail();
    }

    private function registrationsFor(RegistrationShareLink $shareLink): Builder
    {
        return RegistrationApplication::query()
            ->whereBetween('created_at', [
                $shareLink->start_date->format('Y-m-d').' 00:00:00',
                $shareLink->end_date->format('Y-m-d').' 23:59:59',
            ])
            ->when($shareLink->registration_user_group_id !== null,
                fn (Builder $query) => $query->where('registration_user_group_id', $shareLink->registration_user_group_id));
    }
}
