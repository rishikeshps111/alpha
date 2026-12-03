<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserStatusService
{
    public function toggle(int $id): User
    {
        return DB::transaction(function () use ($id) {
            $user = User::query()->lockForUpdate()->findOrFail($id);
            $user->status = strcasecmp((string) $user->status, 'Active') === 0 ? 'Inactive' : 'Active';

            return $this->saveLocked($user);
        }, 3);
    }

    public function save(User $user): User
    {
        $changes = $user->getDirty();
        return DB::transaction(function () use ($user, $changes) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $locked->forceFill($changes);
            $saved = $this->saveLocked($locked);
            $user->setRawAttributes($saved->getAttributes(), true);

            return $saved;
        }, 3);
    }

    private function saveLocked(User $user): User
    {
        // Status changes must preserve the stored upline hierarchy.
        $user->save();
        return $user;
    }
}
