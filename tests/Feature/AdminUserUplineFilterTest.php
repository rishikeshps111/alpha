<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminUserUplineFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('distributor_id')->nullable();
            $table->string('phone')->nullable(); $table->string('mobile_no')->nullable();
            $table->string('email')->nullable(); $table->string('status')->nullable();
            $table->unsignedBigInteger('upline_id')->nullable(); $table->unsignedBigInteger('role')->nullable();
            $table->unsignedBigInteger('skill_level_id')->nullable(); $table->string('api_token')->nullable();
            $table->boolean('is_protected')->default(false); $table->timestamps();
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('password');
            $table->unsignedBigInteger('role_id')->nullable(); $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id(); $table->string('slug'); $table->timestamps();
        });
        Schema::create('role_permission', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id'); $table->unsignedBigInteger('permission_id');
        });
        Schema::create('skill_levels', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id(); $table->string('logo')->nullable(); $table->string('favicon')->nullable(); $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id(); $table->boolean('is_read')->default(false); $table->timestamps();
        });
        DB::table('roles')->insert(['id' => 1, 'name' => 'Admin']);
        DB::table('site_settings')->insert(['logo' => '', 'favicon' => '']);
        $adminId = DB::table('admins')->insertGetId([
            'name' => 'Super Admin', 'email' => 'admin@example.test', 'password' => 'secret', 'role_id' => 1,
        ]);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
    }

    protected function tearDown(): void
    {
        foreach (['notifications', 'site_settings', 'skill_levels', 'role_permission', 'permissions', 'roles', 'admins', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function user(string $name, string $distributorId, ?int $uplineId = null, string $status = 'Active'): int
    {
        return DB::table('users')->insertGetId([
            'name' => $name, 'distributor_id' => $distributorId,
            'upline_id' => $uplineId, 'status' => $status,
        ]);
    }

    public function test_filter_matches_only_direct_upline_and_combines_with_search_and_status(): void
    {
        $first = $this->user('First Upline', 'UP1');
        $second = $this->user('Second Upline', 'UP2');
        $this->user('Priya Active', 'P1', $first);
        $this->user('Priya Inactive', 'P2', $first, 'Inactive');
        $this->user('Other Branch', 'O1', $second);
        $direct = $this->user('Direct Child', 'D1', $first);
        $this->user('Grandchild', 'G1', $direct);

        $this->get('/admin/list-users?upline_id='.$first)->assertOk()
            ->assertSee('Priya Active')->assertSee('Priya Inactive')->assertSee('Direct Child')
            ->assertDontSee('Other Branch')->assertDontSee('Grandchild');
        $this->get('/admin/list-users?upline_id='.$first.'&search=Priya&status=Active')->assertOk()
            ->assertSee('Priya Active')->assertDontSee('Priya Inactive')->assertDontSee('Direct Child');
        $this->getJson('/admin/list-users?upline_id=999999')->assertUnprocessable()->assertJsonValidationErrors('upline_id');
    }

    public function test_upline_search_and_selected_filter_survive_ajax_pagination_and_page_size(): void
    {
        $first = $this->user('First Upline', 'UP1');
        $second = $this->user('Second Upline', 'UP2');
        for ($i = 1; $i <= 12; $i++) {
            $this->user('Member '.$i, 'M'.$i, $first);
        }
        $this->user('Other Member', 'OTHER', $second);

        $this->getJson('/admin/list-users/uplines?q=UP1')->assertOk()->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.id', $first)->assertJsonPath('results.0.text', 'First Upline (UP1)');
        $page = $this->get('/admin/list-users?upline_id='.$first)->assertOk()
            ->assertSee('value="'.$first.'" selected', false)
            ->assertSee('name="upline_id" value="'.$first.'"', false)
            ->assertDontSee('Other Member');
        $this->assertMatchesRegularExpression('/href="[^"]*page=2[^"]*upline_id='.$first.'[^"]*"|href="[^"]*upline_id='.$first.'[^"]*page=2[^"]*"/', $page->getContent());
        $this->getJson('/admin/list-users?upline_id='.$first.'&entries=20', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Member 12')->assertDontSee('Other Member');
    }
}
