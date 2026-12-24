<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiSignupActivationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('distributor_id')->unique();
            $table->string('phone')->unique();
            $table->string('email')->nullable();
            $table->string('whatsapp_no')->nullable();
            $table->unsignedBigInteger('skill_level_id')->nullable();
            $table->unsignedBigInteger('star_level_id')->nullable();
            $table->unsignedBigInteger('director_id')->nullable();
            $table->unsignedBigInteger('sponsor_id')->nullable();
            $table->unsignedBigInteger('role')->nullable();
            $table->unsignedBigInteger('level_id')->nullable();
            $table->unsignedBigInteger('upline_id')->nullable();
            $table->unsignedBigInteger('line_id')->nullable();
            $table->string('password');
            $table->string('show_password')->nullable();
            $table->string('status');
            $table->string('api_token')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->text('message');
            $table->timestamps();
        });
        (require base_path('database/migrations/2026_05_20_170000_create_user_api_tokens_table.php'))->up();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('user_api_tokens');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('users');
        parent::tearDown();
    }

    public function test_api_signup_is_inactive_without_token_until_activation(): void
    {
        $this->postJson('/api/signup', [
            'name' => 'New Member', 'distributor_id' => 'D100',
            'phone' => '9876543210', 'password' => 'secret123',
        ])->assertOk()->assertJsonPath('message', 'Signup successful')->assertJsonMissingPath('token');

        $user = User::where('distributor_id', 'D100')->firstOrFail();
        $this->assertSame('Inactive', $user->status);
        $this->assertNull($user->api_token);
        $this->assertDatabaseCount('user_api_tokens', 0);
        $this->postJson('/api/login', ['distributor_id' => 'D100', 'password' => 'secret123'])
            ->assertForbidden();

        $token = 'existing-token';
        DB::table('user_api_tokens')->insert([
            'user_id' => $user->id, 'token' => hash('sha256', $token),
        ]);
        $this->withToken($token)->postJson('/api/logout')->assertForbidden();
        $user->forceFill(['api_token' => hash('sha256', 'legacy-token')])->save();
        $this->withToken('legacy-token')->postJson('/api/logout')->assertForbidden();

        $user->update(['status' => 'Active']);
        $this->withToken($token)->postJson('/api/logout')->assertOk()
            ->assertJsonPath('message', 'Logout successful');
        $this->postJson('/api/login', ['distributor_id' => 'D100', 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('message', 'Login successful');
    }
}
