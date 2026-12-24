<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class FollowUpDownlineTree
{
    public function descendants(int $rootUserId): array
    {
        $tree = [];
        $frontier = [$rootUserId];
        while ($frontier !== []) {
            $next = [];
            foreach (DB::table('users')->whereIn('upline_id', $frontier)->get(['id', 'upline_id', 'name']) as $user) {
                if ((int) $user->id === $rootUserId || isset($tree[$user->id])) {
                    continue;
                }
                $tree[$user->id] = ['upline_id' => (int) $user->upline_id, 'name' => $user->name];
                $next[] = (int) $user->id;
            }
            $frontier = $next;
        }

        return $tree;
    }
}
