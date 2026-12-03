<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SkillLevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('skill_levels')->insert([
            ['name' => 'Learning Mode', 'code' => 'LM', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Teaching Mode', 'code' => 'TM', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Duplication Mode', 'code' => 'DM', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
