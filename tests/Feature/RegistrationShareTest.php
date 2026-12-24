<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\RegistrationShareLink;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationShareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('admins', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email');
            $table->string('password'); $table->unsignedBigInteger('role_id'); $table->timestamps();
        });
        Schema::create('registration_user_groups', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        foreach (['registration_states', 'registration_districts', 'registration_languages'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id(); $table->string('name'); $table->timestamps();
            });
        }
        Schema::create('registration_applications', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('mobile');
            $table->unsignedBigInteger('state_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->unsignedBigInteger('language_id')->nullable();
            $table->unsignedBigInteger('registration_user_group_id')->nullable();
            $table->timestamp('whatsapp_shared_at')->nullable(); $table->timestamps();
        });
        Schema::create('registration_guest_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('registration_application_id');
            $table->string('wfa_owner_name')->nullable();
            $table->timestamp('unlocked_at')->nullable(); $table->timestamps();
        });
        (require base_path('database/migrations/2026_12_18_000000_add_is_marked_to_registration_applications.php'))->up();
        (require base_path('database/migrations/2026_12_14_000000_create_registration_share_links_table.php'))->up();
        DB::table('registration_user_groups')->insert([
            ['id' => 1, 'name' => 'User 1'], ['id' => 2, 'name' => 'User 2'],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('registration_share_links');
        (require base_path('database/migrations/2026_12_18_000000_add_is_marked_to_registration_applications.php'))->down();
        Schema::dropIfExists('registration_guest_sessions');
        Schema::dropIfExists('registration_applications');
        foreach (['registration_languages', 'registration_districts', 'registration_states', 'registration_user_groups', 'admins'] as $name) {
            Schema::dropIfExists($name);
        }
        parent::tearDown();
    }

    private function signIn(int $roleId): Admin
    {
        $id = DB::table('admins')->insertGetId([
            'name' => 'Admin', 'email' => "admin{$roleId}@example.test",
            'password' => 'secret', 'role_id' => $roleId,
        ]);
        $admin = Admin::findOrFail($id);
        $this->actingAs($admin, 'admin');
        return $admin;
    }

    private function registration(string $name, int $group, string $date, string $mobile = '9876543210'): void
    {
        DB::table('registration_applications')->insert([
            'name' => $name, 'mobile' => $mobile,
            'registration_user_group_id' => $group,
            'created_at' => $date, 'updated_at' => $date,
        ]);
    }

    public function test_super_admin_can_share_live_fixed_filters_and_revoke_link(): void
    {
        $admin = $this->signIn(1);
        $this->post('/admin/registration-app/share-links', [
            'user_group_id' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertRedirect(route('admin.registration-app.index'));
        $link = RegistrationShareLink::firstOrFail();
        $this->assertSame($admin->id, $link->created_by);
        $this->assertNotSame($link->token, $link->getRawOriginal('token'));
        $url = route('registration-share.show', $link->token);

        Auth::guard('admin')->logout();
        $this->registration('Included One', 1, '2026-12-01 00:00:00');
        $this->registration('Included Last', 1, '2026-12-31 23:59:59');
        $this->registration('Other Group', 2, '2026-12-15 12:00:00');
        $this->registration('Outside Date', 1, '2027-01-01 00:00:00');
        $this->get($url.'?user_group_id=2&start_date=2020-01-01')->assertOk()
            ->assertSee('Included One')->assertSee('Included Last')
            ->assertSee('https://wa.me/919876543210')
            ->assertDontSee('Other Group')->assertDontSee('Outside Date')
            ->assertDontSee('Delete registration')->assertDontSee('id="sidebar"', false);
        $this->get($url.'?q=Included%20Last')->assertOk()
            ->assertSee('Included Last')->assertDontSee('Included One');
        $this->registration('Added Later', 1, '2026-12-10 12:00:00');
        $this->get($url)->assertSee('Added Later');

        $this->actingAs($admin, 'admin');
        $this->delete('/admin/registration-app/share-links/'.$link->id)
            ->assertRedirect(route('admin.registration-app.index'));
        $this->get($url)->assertNotFound();
    }

    public function test_only_primary_admin_can_create_or_remove_share_links(): void
    {
        $this->signIn(2);
        $this->post('/admin/registration-app/share-links', [
            'user_group_id' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertForbidden();
        $this->assertDatabaseCount('registration_share_links', 0);
        $this->signIn(1);
        $this->post('/admin/registration-app/share-links', [
            'user_group_id' => 2, 'start_date' => '2026-12-31', 'end_date' => '2026-12-01',
        ])->assertSessionHasErrors('end_date');
        $this->post('/admin/registration-app/share-links', [
            'user_group_id' => 99, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertSessionHasErrors('user_group_id');
        $this->post('/admin/registration-app/share-links', [
            'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertRedirect();
        $link = RegistrationShareLink::firstOrFail();
        $this->assertNull($link->registration_user_group_id);
        $this->signIn(2);
        $this->delete('/admin/registration-app/share-links/'.$link->id)->assertForbidden();
        $this->assertDatabaseHas('registration_share_links', ['id' => $link->id]);
    }

    public function test_public_list_paginates_without_login(): void
    {
        $this->signIn(1);
        $this->post('/admin/registration-app/share-links', [
            'user_group_id' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertRedirect();
        $url = route('registration-share.show', RegistrationShareLink::firstOrFail()->token);
        Auth::guard('admin')->logout();
        foreach (range(1, 21) as $number) {
            $this->registration('Person '.$number, 1, '2026-12-15 12:00:00');
        }

        $first = $this->get($url)->assertOk()->assertSee('Person 21')->assertDontSee('Person 1</td>', false);
        $this->assertSame(20, $first->viewData('registrations')->count());
        $second = $this->get($url.'?page=2')->assertOk()->assertSee('Person 1');
        $this->assertSame(1, $second->viewData('registrations')->count());
        $this->get('/registration-share/'.str_repeat('a', 64))->assertNotFound();
    }

    public function test_public_status_checkbox_persists_across_overlapping_links(): void
    {
        $this->signIn(1);
        $this->post('/admin/registration-app/share-links', [
            'user_group_id' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertRedirect();
        $first = RegistrationShareLink::firstOrFail();
        $this->post('/admin/registration-app/share-links', [
            'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertRedirect();
        $second = RegistrationShareLink::latest('id')->firstOrFail();
        $this->registration('Included', 1, '2026-12-15 12:00:00');
        $this->registration('Other Group', 2, '2026-12-15 12:00:00');
        $this->registration('Outside Date', 1, '2027-01-01 00:00:00');
        $included = DB::table('registration_applications')->where('name', 'Included')->value('id');
        $otherGroup = DB::table('registration_applications')->where('name', 'Other Group')->value('id');
        $outsideDate = DB::table('registration_applications')->where('name', 'Outside Date')->value('id');
        Auth::guard('admin')->logout();

        $firstUrl = route('registration-share.show', $first->token);
        $statusUrl = route('registration-share.status', [$first->token, $included]);
        $this->get($firstUrl)->assertOk()->assertSee('Mark Included')->assertSee('Not marked')
            ->assertDontSee('WFA Staff')->assertDontSee('Passcode Used (IST)');
        $this->patchJson($statusUrl, ['is_marked' => true])->assertOk()->assertJsonPath('is_marked', true);
        $this->assertDatabaseHas('registration_applications', ['id' => $included, 'is_marked' => true]);
        $this->get($firstUrl)->assertSee('Marked');
        $this->get(route('registration-share.show', $second->token))->assertSee('Marked');
        $this->patchJson($statusUrl, ['is_marked' => false])->assertOk()->assertJsonPath('is_marked', false);
        $this->get($firstUrl)->assertSee('Not marked');

        $this->patchJson(route('registration-share.status', [$first->token, $otherGroup]), ['is_marked' => true])->assertNotFound();
        $this->patchJson(route('registration-share.status', [$first->token, $outsideDate]), ['is_marked' => true])->assertNotFound();
        $this->patchJson($statusUrl, ['is_marked' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('is_marked');
        $this->patchJson(route('registration-share.status', [str_repeat('a', 64), $included]), ['is_marked' => true])->assertNotFound();
        $first->delete();
        $this->patchJson($statusUrl, ['is_marked' => true])->assertNotFound();
        $this->assertDatabaseHas('registration_applications', ['id' => $included, 'is_marked' => false]);
    }
}
