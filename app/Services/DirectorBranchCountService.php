<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DirectorBranchCountService
{
    /** Resolve the scope from the user's level, never from whether counts are zero. */
    public function forUser(User $user): array
    {
        return $this->countSkills($this->membersQuery($user));
    }

    /** Shared membership scope for homepage totals and Build Your Team. */
    public function membersQuery(User $user): Builder
    {
        $members = User::query()->where('status', 'Active')->where('id', '<>', $user->id);
        if (strcasecmp((string) $user->level?->designation?->name, 'Director') === 0) {
            // Director-level users keep the existing own-network scope.
            return $members
                ->where(function ($query) use ($user) {
                    $query->where('director_id', $user->id)
                        ->orWhere('star_level_id', $user->id)
                        ->orWhere('upline_id', $user->id);
                });
        }

        // Non-Director levels see the entire branch of their selected director,
        // including colleagues, even when they also have their own members.
        $directorId = (int) $user->director_id;
        if (!$directorId || !User::whereKey($directorId)->exists()) {
            return $members->whereRaw('1 = 0');
        }

        // Traverse all stored downward relationships. Colleagues and deeper
        // descendants belong to the same selected-director branch. Inactive
        // intermediates must not hide their active descendants.
        $seen = [$directorId => true];
        $frontier = [$directorId];
        while ($frontier) {
            $next = [];
            foreach (array_chunk($frontier, 1000) as $parents) {
                $children = User::query()->where(function ($query) use ($parents) {
                    $query->whereIn('director_id', $parents)
                        ->orWhereIn('star_level_id', $parents)
                        ->orWhereIn('upline_id', $parents);
                })->pluck('id');
                foreach ($children as $id) {
                    $id = (int) $id;
                    if (isset($seen[$id])) continue;
                    $seen[$id] = true;
                    $next[] = $id;
                }
            }
            $frontier = $next;
        }

        unset($seen[$directorId], $seen[(int) $user->id]);
        return $members->whereIn('id', array_keys($seen));
    }

    private function countSkills(Builder $query): array
    {
        $counts = [1 => 0, 2 => 0, 3 => 0];
        $totals = $query->where('status', 'Active')->whereIn('skill_level_id', [1, 2, 3])
            ->selectRaw('skill_level_id, COUNT(*) as total')
            ->groupBy('skill_level_id')->pluck('total', 'skill_level_id');
        foreach ($totals as $skillId => $total) {
            $counts[(int) $skillId] = (int) $total;
        }

        return $counts;
    }
}
