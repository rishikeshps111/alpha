<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\FollowUpAdmin;
use App\Models\FollowUpFile;
use App\Models\FollowUpHr;
use App\Models\FollowUpPasscode;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FollowUpModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('distributor_id')->nullable(); $table->unsignedBigInteger('upline_id')->nullable(); $table->timestamps();
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('password'); $table->unsignedBigInteger('role_id')->nullable(); $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        DB::table('roles')->insert(['id' => 1, 'name' => 'Admin']);
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id(); $table->string('logo')->nullable(); $table->string('favicon')->nullable(); $table->timestamps();
        });
        DB::table('site_settings')->insert(['logo' => '', 'favicon' => '']);
        Schema::create('notifications', function (Blueprint $table) {
            $table->id(); $table->boolean('is_read')->default(false); $table->timestamps();
        });
        $migration = require base_path('database/migrations/2026_12_07_000000_create_follow_up_tables.php');
        $migration->up();
        (require base_path('database/migrations/2026_12_07_000001_add_follow_up_admin_passcode_hash.php'))->up();
        (require base_path('database/migrations/2026_12_07_000002_create_follow_up_hrs_table.php'))->up();
        (require base_path('database/migrations/2026_12_07_000003_add_follow_up_hr_passcodes.php'))->up();
    }

    protected function tearDown(): void
    {
        (require base_path('database/migrations/2026_12_07_000003_add_follow_up_hr_passcodes.php'))->down();
        (require base_path('database/migrations/2026_12_07_000002_create_follow_up_hrs_table.php'))->down();
        $migration = require base_path('database/migrations/2026_12_07_000000_create_follow_up_tables.php');
        $migration->down();
        Schema::dropIfExists('notifications'); Schema::dropIfExists('site_settings');
        Schema::dropIfExists('admins'); Schema::dropIfExists('roles'); Schema::dropIfExists('users');
        parent::tearDown();
    }

    private function loginAdmin(): void
    {
        $id = DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret', 'role_id' => 1]);
        $this->actingAs(Admin::findOrFail($id), 'admin');
    }

    public function test_manage_admin_uses_existing_user_and_supports_create_edit_delete(): void
    {
        $this->loginAdmin();
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $otherUserId = DB::table('users')->insertGetId(['name' => 'Arun', 'distributor_id' => 'D200']);
        $noDistributorId = DB::table('users')->insertGetId(['name' => 'No ID']);

        $this->getJson('/admin/follow-up/admins/users?q=D300')->assertOk()
            ->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', $userId)
            ->assertJsonPath('results.0.distributor_id', 'D300');
        $this->getJson('/admin/follow-up/admins/users?q=Priya')->assertJsonCount(1, 'results');
        $this->postJson('/admin/follow-up/admins', ['user_id' => $noDistributorId, 'passcode' => 'HR1000'])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/admin/follow-up/admins', ['user_id' => $userId, 'passcode' => 'HR1001', 'distributor_id' => 'SPOOF'])
            ->assertCreated()->assertJsonPath('data.distributor_id', 'D300');
        $record = FollowUpAdmin::firstOrFail();
        $this->assertNotSame('HR1001', DB::table('follow_up_admins')->value('passcode'));
        $row = $this->getJson('/admin/follow-up/admins?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $row->assertJsonPath('data.0.user_name', 'Priya')->assertJsonPath('data.0.distributor_id', 'D300')
            ->assertJsonPath('data.0.passcode', 'HR1001');
        $this->assertStringContainsString('follow-up-admin-edit', $row->json('data.0.action'));
        $this->assertStringContainsString('follow-up-admin-delete', $row->json('data.0.action'));
        $this->assertStringContainsString('Get In', $row->json('data.0.action'));
        $this->postJson('/admin/follow-up/admins', ['user_id' => $userId, 'passcode' => 'AGAIN'])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->getJson('/admin/follow-up/admins/'.$record->id)->assertJsonPath('data.passcode', 'HR1001');
        $this->putJson('/admin/follow-up/admins/'.$record->id, ['user_id' => $otherUserId, 'passcode' => 'HR2002'])
            ->assertOk()->assertJsonPath('data.distributor_id', 'D200');
        $this->assertSame('HR2002', $record->fresh()->passcode);
        $this->deleteJson('/admin/follow-up/admins/'.$record->id)->assertOk();
        $this->assertDatabaseCount('follow_up_admins', 0);
    }

    public function test_manage_admin_passcodes_are_unique_on_create_and_update(): void
    {
        $this->loginAdmin();
        $first = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $second = DB::table('users')->insertGetId(['name' => 'Arun', 'distributor_id' => 'D200']);
        $this->postJson('/admin/follow-up/admins', ['user_id' => $first, 'passcode' => 'HR1001'])->assertCreated();
        $this->postJson('/admin/follow-up/admins', ['user_id' => $second, 'passcode' => 'HR1001'])
            ->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->assertDatabaseCount('follow_up_admins', 1);
        $this->postJson('/admin/follow-up/admins', ['user_id' => $second, 'passcode' => 'HR2002'])->assertCreated();
        $secondAdmin = FollowUpAdmin::where('user_id', $second)->firstOrFail();
        $this->putJson('/admin/follow-up/admins/'.$secondAdmin->id, ['user_id' => $second, 'passcode' => 'HR1001'])
            ->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->assertSame('HR2002', $secondAdmin->fresh()->passcode);
        $this->putJson('/admin/follow-up/admins/'.$secondAdmin->id, ['user_id' => $second, 'passcode' => 'HR2002'])->assertOk();
        $this->assertSame(FollowUpAdmin::passcodeHash('HR2002'), $secondAdmin->fresh()->passcode_hash);
        $this->assertNotSame('HR2002', $secondAdmin->fresh()->passcode_hash);
        $this->assertTrue(Schema::hasIndex('follow_up_admins', 'follow_up_admins_passcode_hash_unique'));
    }

    public function test_follow_up_admin_can_log_in_with_unique_passcode_and_log_out(): void
    {
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'HR1001']);
        $this->get('/follow-up/hrs')->assertRedirect(route('follow-up.login'));
        $this->post('/follow-up/login', ['passcode' => 'WRONG'])->assertSessionHasErrors('passcode');
        $this->post('/follow-up/login', ['passcode' => 'HR1001'])->assertRedirect(route('follow-up.hrs.index'));
        $this->get('/follow-up/hrs')->assertOk()->assertSee('Manage HR')->assertDontSee('File Upload');
        $this->post('/follow-up/logout')->assertRedirect(route('follow-up.login'));
        $this->get('/follow-up/hrs')->assertRedirect(route('follow-up.login'));
    }

    public function test_follow_up_admin_manages_only_direct_downline_hrs_and_own_records(): void
    {
        $first = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $second = DB::table('users')->insertGetId(['name' => 'Arun', 'distributor_id' => 'D200']);
        $direct = DB::table('users')->insertGetId(['name' => 'Direct', 'distributor_id' => 'D301', 'upline_id' => $first]);
        $alternate = DB::table('users')->insertGetId(['name' => 'Alternate', 'distributor_id' => 'D303', 'upline_id' => $first]);
        $grandchild = DB::table('users')->insertGetId(['name' => 'Grandchild', 'distributor_id' => 'D302', 'upline_id' => $direct]);
        $other = DB::table('users')->insertGetId(['name' => 'Other', 'distributor_id' => 'D201', 'upline_id' => $second]);
        $firstAdmin = FollowUpAdmin::create(['user_id' => $first, 'passcode' => 'HR1001']);
        $secondAdmin = FollowUpAdmin::create(['user_id' => $second, 'passcode' => 'HR2002']);
        $this->actingAs($firstAdmin, 'follow_up_admin');
        $this->getJson('/follow-up/hrs/users?q=D301')->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', $direct);
        $this->postJson('/follow-up/hrs', ['user_id' => $grandchild, 'passcode' => 'HR-3'])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/follow-up/hrs', ['user_id' => $other, 'passcode' => 'HR-4'])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/follow-up/hrs', ['user_id' => $direct])->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->postJson('/follow-up/hrs', ['user_id' => $direct, 'passcode' => 'HR-1'])->assertCreated();
        $hr = FollowUpHr::firstOrFail();
        $this->assertNotSame('HR-1', DB::table('follow_up_hrs')->value('passcode'));
        $this->assertSame(FollowUpHr::passcodeHash('HR-1'), $hr->passcode_hash);
        $this->postJson('/follow-up/hrs', ['user_id' => $direct, 'passcode' => 'HR-2'])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/follow-up/hrs', ['user_id' => $alternate, 'passcode' => 'HR-1'])->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $direct, 'passcode' => 'HR-1'])->assertOk();
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $alternate, 'passcode' => 'HR-2'])->assertOk();
        $this->assertSame($alternate, $hr->fresh()->user_id);
        $this->assertSame('HR-2', $hr->fresh()->passcode);
        $this->get('/follow-up/hrs')->assertSee('id="followUpHrPasscode"', false)->assertDontSee('value="SHARED-1"', false);
        $this->getJson('/follow-up/hrs?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.passcode', 'HR-2');
        $this->getJson('/follow-up/hrs/'.$hr->id)->assertJsonPath('data.passcode', 'HR-2');
        $this->actingAs($secondAdmin, 'follow_up_admin');
        $this->getJson('/follow-up/hrs/'.$hr->id)->assertNotFound();
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $other])->assertNotFound();
        $this->deleteJson('/follow-up/hrs/'.$hr->id)->assertNotFound();
        $this->getJson('/follow-up/hrs?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertJsonPath('recordsTotal', 0);
        $this->actingAs($firstAdmin, 'follow_up_admin');
        $this->deleteJson('/follow-up/hrs/'.$hr->id)->assertOk();
    }

    public function test_main_admin_get_in_requires_admin_guard_and_opens_selected_portal(): void
    {
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $followUpAdmin = FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'HR1001']);
        $url = '/admin/follow-up/admins/'.$followUpAdmin->id.'/enter';
        $this->post($url)->assertRedirect(route('admin.login'));
        $this->loginAdmin();
        $this->post($url)->assertRedirect(route('follow-up.hrs.index'));
        $this->assertSame($followUpAdmin->id, auth('follow_up_admin')->id());
        $this->get('/follow-up/hrs')->assertOk()->assertSee('Priya');
        $followUpAdmin->delete();
        $this->get('/follow-up/hrs')->assertRedirect(route('follow-up.login'));
    }

    public function test_hr_passcode_is_unique_across_follow_up_admins(): void
    {
        $first = DB::table('users')->insertGetId(['name' => 'First Admin', 'distributor_id' => 'A1']);
        $second = DB::table('users')->insertGetId(['name' => 'Second Admin', 'distributor_id' => 'A2']);
        $firstHr = DB::table('users')->insertGetId(['name' => 'First HR', 'distributor_id' => 'H1', 'upline_id' => $first]);
        $secondHr = DB::table('users')->insertGetId(['name' => 'Second HR', 'distributor_id' => 'H2', 'upline_id' => $second]);
        $this->actingAs(FollowUpAdmin::create(['user_id' => $first, 'passcode' => 'ADMIN-1']), 'follow_up_admin');
        $this->postJson('/follow-up/hrs', ['user_id' => $firstHr, 'passcode' => 'HR-SECRET'])->assertCreated();
        $this->actingAs(FollowUpAdmin::create(['user_id' => $second, 'passcode' => 'ADMIN-2']), 'follow_up_admin');
        $this->postJson('/follow-up/hrs', ['user_id' => $secondHr, 'passcode' => 'HR-SECRET'])
            ->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->postJson('/follow-up/hrs', ['user_id' => $secondHr, 'passcode' => 'HR-OTHER'])->assertCreated();
        $this->assertDatabaseCount('follow_up_hrs', 2);
        $this->assertTrue(Schema::hasIndex('follow_up_hrs', 'follow_up_hrs_passcode_hash_unique'));
    }

    public function test_file_upload_accepts_any_type_and_serves_private_pdf_and_downloads(): void
    {
        $this->loginAdmin();
        Storage::fake('local');
        $this->postJson('/admin/follow-up/files', ['title' => 'Missing file', 'file_date' => '2026-12-07'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->postJson('/admin/follow-up/files', ['title' => 'Too large', 'file_date' => '2026-12-07',
            'file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->postJson('/admin/follow-up/files', ['title' => 'Guidelines', 'file_date' => '2026-12-07',
            'file' => UploadedFile::fake()->create('guide.pdf', 2, 'application/pdf')])->assertCreated();
        $pdf = FollowUpFile::firstOrFail();
        Storage::disk('local')->assertExists($pdf->file_path);
        $row = $this->getJson('/admin/follow-up/files?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $row->assertJsonPath('data.0.title', 'Guidelines')->assertJsonPath('data.0.file_date', '07-12-2026');
        $this->assertStringContainsString('fa-file-pdf text-danger', $row->json('data.0.file_name'));
        $this->assertStringContainsString('guide.pdf', $row->json('data.0.file_name'));
        $this->assertStringContainsString('follow-up-file-view', $row->json('data.0.action'));
        $this->assertStringContainsString('follow-up-file-delete', $row->json('data.0.action'));
        $this->get('/admin/follow-up/files/'.$pdf->id.'/view')->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=guide.pdf');
        $this->get('/admin/follow-up/files/'.$pdf->id.'/view?download=1')->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=guide.pdf');

        $this->postJson('/admin/follow-up/files', ['title' => 'Sheet', 'file_date' => '2026-12-06',
            'file' => UploadedFile::fake()->create('sheet.xlsx', 2, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')])->assertCreated();
        $sheet = FollowUpFile::where('title', 'Sheet')->firstOrFail();
        $this->get('/admin/follow-up/files/'.$sheet->id.'/view')->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=sheet.xlsx');
        $this->postJson('/admin/follow-up/files', ['title' => 'Other type', 'file_date' => '2026-12-05',
            'file' => UploadedFile::fake()->create('archive.xyz', 2, 'application/octet-stream')])->assertCreated();
        $otherType = FollowUpFile::where('title', 'Other type')->firstOrFail();
        $this->get('/admin/follow-up/files/'.$otherType->id.'/view')->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=archive.xyz');
        $files = $this->getJson('/admin/follow-up/files?draw=2&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('data');
        $this->assertStringContainsString('fa-file-excel text-success', collect($files)->firstWhere('title', 'Sheet')['file_name']);
        $this->assertStringContainsString('fa-file text-secondary', collect($files)->firstWhere('title', 'Other type')['file_name']);
        $this->deleteJson('/admin/follow-up/files/'.$pdf->id)->assertOk();
        $this->assertDatabaseMissing('follow_up_files', ['id' => $pdf->id]);
        Storage::disk('local')->assertMissing($pdf->file_path);
        Storage::disk('local')->assertExists($sheet->file_path);
    }

    public function test_shared_passcode_is_separate_from_admin_passcodes(): void
    {
        $this->loginAdmin();
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $admin = FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'PERSONAL']);
        $this->putJson('/admin/follow-up/passcode', ['passcode' => 'SHARED-1'])->assertOk();
        $this->assertSame('SHARED-1', FollowUpPasscode::firstOrFail()->passcode);
        $this->assertNotSame('SHARED-1', DB::table('follow_up_passcodes')->value('passcode'));
        $this->putJson('/admin/follow-up/passcode', ['passcode' => 'SHARED-2'])->assertOk();
        $this->assertDatabaseCount('follow_up_passcodes', 1);
        $this->assertSame('SHARED-2', FollowUpPasscode::firstOrFail()->passcode);
        $this->assertSame('PERSONAL', $admin->fresh()->passcode);
    }

    public function test_pages_and_ajax_lists_use_admin_guard(): void
    {
        foreach (['admins', 'files', 'passcode'] as $page) {
            $this->get('/admin/follow-up/'.$page)->assertRedirect(route('admin.login'));
        }
        $this->loginAdmin();
        $this->get('/admin/follow-up/admins')->assertOk()->assertSee('Manage Admin')->assertSee('followUpUser')
            ->assertSee('href="'.route('admin.follow-up.passcode.index').'"', false);
        $this->get('/admin/follow-up/files')->assertOk()->assertSee('File Upload')->assertSee('followUpFileDate');
        $this->get('/admin/follow-up/passcode')->assertOk()->assertSee('Manage Passcode')->assertSee('sharedFollowUpPasscode');
        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->getJson('/admin/follow-up/admins?draw=1&start=0&length=10', $headers)->assertOk()->assertJsonPath('recordsFiltered', 0);
        $this->getJson('/admin/follow-up/files?draw=1&start=0&length=10', $headers)->assertOk()->assertJsonPath('recordsFiltered', 0);
    }

    public function test_migration_resumes_after_partial_table_creation(): void
    {
        Schema::drop('follow_up_passcodes');
        Schema::drop('follow_up_files');
        Schema::drop('follow_up_admins');
        Schema::create('follow_up_admins', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique(); $table->text('passcode'); $table->timestamps();
        });
        Schema::create('follow_up_files', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->date('file_date'); $table->string('file_path');
            $table->string('original_filename'); $table->string('mime_type'); $table->timestamps();
        });
        Schema::create('follow_up_passcodes', function (Blueprint $table) {
            $table->id(); $table->string('key'); $table->text('passcode'); $table->timestamps();
        });
        DB::table('follow_up_passcodes')->insert(['key' => 'shared', 'passcode' => 'existing']);

        $migration = require base_path('database/migrations/2026_12_07_000000_create_follow_up_tables.php');
        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::hasIndex('follow_up_passcodes', 'follow_up_passcodes_key_unique'));
        $this->assertDatabaseHas('follow_up_passcodes', ['key' => 'shared', 'passcode' => 'existing']);
    }
}
