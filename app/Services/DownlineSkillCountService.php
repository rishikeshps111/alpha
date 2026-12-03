<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DownlineSkillCountService
{
    /** Count each descendant once, following only the stored upline chain. */
    public function forUser(User $user): array
    {
        $counts = [1 => 0, 2 => 0, 3 => 0];
        $totals = $this->membersQuery($user)->whereIn('skill_level_id', [1, 2, 3])
            ->selectRaw('skill_level_id, COUNT(*) AS total')->groupBy('skill_level_id')
            ->pluck('total', 'skill_level_id');
        foreach ($totals as $skillId => $total) {
            $counts[(int) $skillId] = (int) $total;
        }

        return $counts;
    }

    public function membersQuery(User $user, bool $includeSelf = false): Builder
    {
        $seen = [(int) $user->getKey() => true];
        $frontier = [(int) $user->getKey()];

        while ($frontier) {
            $next = [];
            foreach (array_chunk($frontier, 1000) as $parents) {
                $children = User::query()->whereIn('upline_id', $parents)->pluck('id');
                foreach ($children as $childId) {
                    $id = (int) $childId;
                    if (isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $next[] = $id;
                }
            }
            $frontier = $next;
        }

        if (! $includeSelf) {
            unset($seen[(int) $user->getKey()]);
        }

        return User::query()->whereIn('id', array_keys($seen));
    }

    /** List the stored direct members, including inactive users. */
    public function directMembersQuery(User $user): Builder
    {
        return User::query()->where('upline_id', $user->getKey())
            ->where('id', '<>', $user->getKey());
    }
}
