<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationAppDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email');
            $table->string('password'); $table->unsignedBigInteger('role_id'); $table->timestamps();
        });
        Schema::create('registration_applications', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('mobile');
            $table->unsignedBigInteger('state_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->unsignedBigInteger('language_id')->nullable();
            $table->unsignedBigInteger('registration_user_group_id')->nullable();
            $table->timestamp('whatsapp_shared_at')->nullable();
            $table->timestamps();
        });
        Schema::create('registration_guest_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('registration_application_id')->constrained()->restrictOnDelete();
            $table->string('wfa_owner_name')->nullable();
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('registration_guest_sessions');
        Schema::dropIfExists('registration_applications');
        Schema::dropIfExists('admins');
        parent::tearDown();
    }

    private function signIn(int $roleId): void
    {
        $id = DB::table('admins')->insertGetId([
            'name' => 'Admin', 'email' => "admin{$roleId}@example.test",
            'password' => 'secret', 'role_id' => $roleId,
        ]);
        $this->actingAs(Admin::findOrFail($id), 'admin');
    }

    private function registration(bool $withSession): int
    {
        $id = DB::table('registration_applications')->insertGetId([
            'name' => 'Test Registration', 'mobile' => '9876543210',
        ]);
        if ($withSession) {
            DB::table('registration_guest_sessions')->insert([
                'id' => '00000000-0000-4000-8000-000000000001',
                'registration_application_id' => $id,
            ]);
        }
        return $id;
    }

    public function test_primary_admin_can_delete_registration_and_guest_session(): void
    {
        $this->signIn(1);
        $id = $this->registration(true);
        $this->getJson('/admin/registration-app/data?draw=1&start=0&length=10', [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertSee('registration-delete')
            ->assertJsonMissingPath('data.0.wfa_staff')->assertJsonMissingPath('data.0.passcode_used_at');

        $this->deleteJson("/admin/registration-app/{$id}")->assertOk();
        $this->assertDatabaseMissing('registration_applications', ['id' => $id]);
        $this->assertDatabaseMissing('registration_guest_sessions', ['registration_application_id' => $id]);
    }

    public function test_primary_admin_can_delete_registration_without_guest_session(): void
    {
        $this->signIn(1);
        $id = $this->registration(false);

        $this->deleteJson("/admin/registration-app/{$id}")->assertOk();

        $this->assertDatabaseMissing('registration_applications', ['id' => $id]);
    }

    public function test_other_admin_cannot_see_or_use_delete(): void
    {
        $this->signIn(2);
        $id = $this->registration(true);
        $this->getJson('/admin/registration-app/data?draw=1&start=0&length=10', [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertDontSee('registration-delete');

        $this->deleteJson("/admin/registration-app/{$id}")->assertForbidden();
        $this->assertDatabaseHas('registration_applications', ['id' => $id]);
        $this->assertDatabaseHas('registration_guest_sessions', ['registration_application_id' => $id]);
    }
}
