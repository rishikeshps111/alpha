<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegistrationUserGroupSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('registration_user_groups')->upsert(
            collect(range(1, 12))->map(fn (int $position) => [
                'name' => 'User ' . $position,
                'sort_order' => $position,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all(),
            ['name'],
            ['sort_order', 'updated_at']
        );
    }
}
