<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class DebugUpline extends Command
{
    protected $signature = 'debug:upline';
    protected $description = 'Debug upline relationship for user 123456';

    public function handle()
    {
        $user = User::where('distributor_id', '123456')->first();

        if (!$user) {
            $this->error('❌ User with distributor_id 123456 not found');
            return 1;
        }

        $this->info("✅ User: {$user->name} (ID: {$user->id})");
        $this->info("   upline_id in DB: " . ($user->upline_id ?? 'NULL'));
        $this->info("   role in DB: " . ($user->role ?? 'NULL'));

        // Load relationships
        $user->load(['roles', 'upline.roles', 'upline.level']);

        if (!$user->upline) {
            $this->error('❌ ISSUE: upline_id is NULL or upline user not found');
            $this->line('   The user has no upline assigned.');
            $this->line('   → Fix: Set upline_id for this user');
            return 1;
        }

        $this->info("\n✅ Upline found: {$user->upline->name} (ID: {$user->upline->id})");
        $this->info("   upline distributor_id: {$user->upline->distributor_id}");
        $this->info("   upline role_id: " . ($user->upline->role ?? 'NULL'));

        if (!$user->upline->roles) {
            $this->warn("⚠️  Upline has no role assigned");
            $this->line("   → Fix: Assign a role to the upline user");
            return 1;
        }

        $this->info("\n✅ Upline Role: {$user->upline->roles->name}");
        $this->info("   Upline Level: {$user->upline->level?->name}");
        $this->info("\n✅ Everything looks good!");
        
        return 0;
    }
}
