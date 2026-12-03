<?php

namespace App\Services;

use App\Models\RegistrationApplication;
use App\Models\RegistrationUserGroup;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RegistrationApplicationAssignmentService
{
    public function create(array $data): RegistrationApplication
    {
        return DB::transaction(function () use ($data) {
            $groups = RegistrationUserGroup::query()
                ->orderBy('sort_order')
                ->lockForUpdate()
                ->get();

            if ($groups->isEmpty()) {
                throw new RuntimeException('Registration user groups are not configured.');
            }

            $lastApplication = RegistrationApplication::query()
                ->whereNotNull('registration_user_group_id')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $lastGroupIndex = $lastApplication
                ? $groups->search(fn (RegistrationUserGroup $group) => $group->id === $lastApplication->registration_user_group_id)
                : false;
            $nextGroupIndex = $lastGroupIndex === false
                ? 0
                : ($lastGroupIndex + 1) % $groups->count();
            $nextGroup = $groups[$nextGroupIndex];

            return RegistrationApplication::create([
                ...$data,
                'registration_user_group_id' => $nextGroup->id,
            ]);
        });
    }
}
