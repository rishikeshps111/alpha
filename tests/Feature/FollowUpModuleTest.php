<?php

namespace Tests\Feature;

use Carbon\Carbon;
use App\Models\Admin;
use App\Models\FollowUpAdmin;
use App\Models\FollowUpFile;
use App\Models\FollowUpHr;
use App\Models\FollowUpHrAssignment;
use App\Models\FollowUpHrLine;
use App\Models\FollowUpHrTeamPv;
use App\Models\FollowUpPasscode;
use App\Models\FollowUpProgramEnrollment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FollowUpModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('phone')->nullable(); $table->string('whatsapp_no')->nullable(); $table->string('distributor_id')->nullable(); $table->string('status')->default('Active'); $table->unsignedBigInteger('upline_id')->nullable(); $table->unsignedBigInteger('skill_level_id')->default(3); $table->timestamps();
        });
        Schema::create('skill_levels', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('code'); $table->timestamps();
        });
        DB::table('skill_levels')->insert([
            ['id' => 1, 'name' => 'Learning Mode', 'code' => 'LM'],
            ['id' => 2, 'name' => 'Teaching Mode', 'code' => 'TM'],
            ['id' => 3, 'name' => 'Duplication Mode', 'code' => 'DM'],
        ]);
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
        (require base_path('database/migrations/2026_12_09_000000_create_follow_up_hr_assignments_table.php'))->up();
        (require base_path('database/migrations/2026_12_09_000001_add_group_links_to_follow_up_hrs.php'))->up();
        (require base_path('database/migrations/2026_12_11_000000_add_prime_meeting_link_to_follow_up_hrs.php'))->up();
        (require base_path('database/migrations/2026_12_11_000001_create_follow_up_hr_lines_table.php'))->up();
        (require base_path('database/migrations/2026_12_11_000002_create_follow_up_hr_team_pvs.php'))->up();
        (require base_path('database/migrations/2026_12_11_000003_add_days_to_follow_up_hr_team_pv_members.php'))->up();
        (require base_path('database/migrations/2026_12_11_000004_create_follow_up_program_tables.php'))->up();
        (require base_path('database/migrations/2026_12_11_000005_add_passcode_to_follow_up_hr_assignments.php'))->up();
        (require base_path('database/migrations/2026_12_15_000000_add_is_active_to_follow_up_hr_assignments.php'))->up();
        (require base_path('database/migrations/2026_12_16_000000_add_is_reviewed_to_follow_up_hr_assignments.php'))->up();
        (require base_path('database/migrations/2026_12_12_000000_add_mark_to_follow_up_program_completions.php'))->up();
        (require base_path('database/migrations/2026_12_17_000000_add_mark_to_follow_up_hr_assignments.php'))->up();
        (require base_path('database/migrations/2026_04_07_084429_create_lines_table.php'))->up();
    }

    protected function tearDown(): void
    {
        (require base_path('database/migrations/2026_12_17_000000_add_mark_to_follow_up_hr_assignments.php'))->down();
        (require base_path('database/migrations/2026_12_12_000000_add_mark_to_follow_up_program_completions.php'))->down();
        (require base_path('database/migrations/2026_12_16_000000_add_is_reviewed_to_follow_up_hr_assignments.php'))->down();
        (require base_path('database/migrations/2026_12_15_000000_add_is_active_to_follow_up_hr_assignments.php'))->down();
        (require base_path('database/migrations/2026_12_11_000005_add_passcode_to_follow_up_hr_assignments.php'))->down();
        (require base_path('database/migrations/2026_12_11_000004_create_follow_up_program_tables.php'))->down();
        (require base_path('database/migrations/2026_04_07_084429_create_lines_table.php'))->down();
        (require base_path('database/migrations/2026_12_11_000003_add_days_to_follow_up_hr_team_pv_members.php'))->down();
        (require base_path('database/migrations/2026_12_11_000002_create_follow_up_hr_team_pvs.php'))->down();
        (require base_path('database/migrations/2026_12_11_000001_create_follow_up_hr_lines_table.php'))->down();
        (require base_path('database/migrations/2026_12_11_000000_add_prime_meeting_link_to_follow_up_hrs.php'))->down();
        (require base_path('database/migrations/2026_12_09_000001_add_group_links_to_follow_up_hrs.php'))->down();
        (require base_path('database/migrations/2026_12_09_000000_create_follow_up_hr_assignments_table.php'))->down();
        (require base_path('database/migrations/2026_12_07_000003_add_follow_up_hr_passcodes.php'))->down();
        (require base_path('database/migrations/2026_12_07_000002_create_follow_up_hrs_table.php'))->down();
        $migration = require base_path('database/migrations/2026_12_07_000000_create_follow_up_tables.php');
        $migration->down();
        Schema::dropIfExists('notifications'); Schema::dropIfExists('site_settings');
        Schema::dropIfExists('admins'); Schema::dropIfExists('roles'); Schema::dropIfExists('users'); Schema::dropIfExists('skill_levels');
        parent::tearDown();
    }

    private function loginAdmin(): void
    {
        $id = DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret', 'role_id' => 1]);
        $this->actingAs(Admin::findOrFail($id), 'admin');
    }

    private function teamPvFixture(): array
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR One', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $otherHrUser = DB::table('users')->insertGetId(['name' => 'HR Two', 'distributor_id' => 'H2', 'upline_id' => $adminUser]);
        $firstUser = DB::table('users')->insertGetId(['name' => 'Priya', 'phone' => '9876543210', 'whatsapp_no' => '9123456789', 'distributor_id' => 'D1', 'upline_id' => $hrUser]);
        $secondUser = DB::table('users')->insertGetId(['name' => 'Anita', 'phone' => '9000000000', 'distributor_id' => 'D2', 'upline_id' => $hrUser]);
        $outsideUser = DB::table('users')->insertGetId(['name' => 'Outside', 'distributor_id' => 'D3', 'upline_id' => $otherHrUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $hr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);
        $otherHr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $otherHrUser, 'passcode' => 'HR-2']);
        $line = FollowUpHrLine::create(['follow_up_hr_id' => $hr->id, 'name' => 'Line 1', 'name_key' => FollowUpHrLine::nameKey('Line 1'), 'status' => 'Active']);
        FollowUpHrAssignment::create(['follow_up_hr_id' => $hr->id, 'user_id' => $firstUser, 'passcode' => 'PROGRAM-1']);
        FollowUpHrAssignment::create(['follow_up_hr_id' => $hr->id, 'user_id' => $secondUser, 'passcode' => 'PROGRAM-2']);

        return compact('hr', 'otherHr', 'line', 'firstUser', 'secondUser', 'outsideUser');
    }

    public function test_hr_check_now_lists_each_person_once_with_latest_day_gap_and_mark(): void
    {
        ['hr' => $hr, 'otherHr' => $otherHr, 'firstUser' => $firstUser, 'outsideUser' => $outsideUser] = $this->teamPvFixture();
        $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => FollowUpHrAssignment::where('user_id', $firstUser)->value('id')]);
        foreach ([1 => '2026-12-01 10:00:00', 2 => '2026-12-02 11:00:00', 3 => '2026-12-05 09:00:00'] as $day => $date) {
            DB::table('follow_up_program_completions')->insert(['follow_up_program_enrollment_id' => $enrollment->id,
                'day' => $day, 'mark' => $day * 25, 'share_token' => str_repeat((string) $day, 48), 'created_at' => $date, 'updated_at' => $date]);
        }
        $outsideAssignment = FollowUpHrAssignment::create(['follow_up_hr_id' => $otherHr->id, 'user_id' => $outsideUser, 'passcode' => 'OUTSIDE']);
        $outsideEnrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $outsideAssignment->id]);
        $outsideEnrollment->completions()->create(['day' => 1, 'share_token' => str_repeat('x', 48)]);
        FollowUpHrAssignment::where('user_id', $firstUser)->update(['mark' => 75]);

        $this->actingAs($hr, 'follow_up_hr');
        $this->get('/follow-up/hr/check-now')->assertOk()->assertSee('Priya')->assertDontSee('Outside')
            ->assertSee('value="Day 3"', false)->assertDontSee('value="Day 1"', false)->assertDontSee('value="Day 2"', false)
            ->assertSee('value="75"', false)
            ->assertSee('tel:+919876543210')->assertSee('https://wa.me/919123456789')
            ->assertDontSee('Filter by Day')
            ->assertViewHas('rows', function ($rows): bool {
                $priya = $rows->first(fn ($row) => $row['user']?->name === 'Priya');
                $anita = $rows->first(fn ($row) => $row['user']?->name === 'Anita');
                return $rows->count() === 2 && $priya['gap'] === 3
                    && $priya['completion']->day === 3 && $priya['assignment']->mark === 75
                    && $anita['completion'] === null && $anita['gap'] === null;
            });
        $this->actingAs($otherHr, 'follow_up_hr');
        $this->get('/follow-up/hr/check-now')->assertOk()->assertSee('Outside')->assertDontSee('Priya');
    }

    public function test_hr_check_now_loads_more_completed_days_in_newest_first_order(): void
    {
        ['hr' => $hr] = $this->teamPvFixture();
        for ($i = 1; $i <= 21; $i++) {
            $userId = DB::table('users')->insertGetId(['name' => 'Participant '.$i,
                'distributor_id' => 'P'.$i, 'upline_id' => $hr->user_id]);
            $assignment = FollowUpHrAssignment::create(['follow_up_hr_id' => $hr->id,
                'user_id' => $userId, 'passcode' => 'CODE-'.$i]);
            $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $assignment->id]);
            $completion = $enrollment->completions()->create(['day' => 1,
                'share_token' => sprintf('%048d', $i)]);
            DB::table('follow_up_program_completions')->where('id', $completion->id)->update([
                'created_at' => sprintf('2026-12-01 00:%02d:00', $i),
            ]);
            if ($i === 21) {
                $latest = $enrollment->completions()->create(['day' => 2, 'share_token' => str_repeat('z', 48)]);
                DB::table('follow_up_program_completions')->where('id', $latest->id)->update([
                    'created_at' => '2026-12-01 00:22:00',
                ]);
            }
        }
        $this->actingAs($hr, 'follow_up_hr');
        $first = $this->get('/follow-up/hr/check-now')->assertOk()
            ->assertSee('Participant 21')->assertSee('value="Day 2"', false)->assertDontSee('Participant 1</td>', false);
        $cursor = $first->viewData('nextCursor');
        $this->assertNotNull($cursor);
        $this->assertCount(20, $first->viewData('rows'));
        $next = $this->getJson('/follow-up/hr/check-now?cursor='.urlencode($cursor),
            ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('next_cursor', null);
        $this->assertSame(3, substr_count($next->json('html'), 'data-assignment-id='));
        $this->assertStringContainsString('Participant 1', $next->json('html'));
        $this->assertStringNotContainsString('Participant 21', $next->json('html'));
    }

    public function test_hr_check_now_mark_autosave_validates_range_and_ownership(): void
    {
        ['hr' => $hr, 'otherHr' => $otherHr, 'firstUser' => $firstUser] = $this->teamPvFixture();
        $assignment = FollowUpHrAssignment::where('user_id', $firstUser)->firstOrFail();
        $url = '/follow-up/hr/check-now/'.$assignment->id.'/mark';

        $this->patchJson($url, ['mark' => 88])->assertRedirect(route('follow-up.hr.login'));
        $this->actingAs($hr, 'follow_up_hr');
        $this->patchJson($url, ['mark' => 0])->assertOk()->assertJsonPath('mark', 0);
        $this->patchJson($url, ['mark' => 100])->assertOk()->assertJsonPath('mark', 100);
        foreach ([-1, 101, 1.5] as $invalid) {
            $this->patchJson($url, ['mark' => $invalid])->assertUnprocessable()->assertJsonValidationErrors('mark');
        }
        $this->get('/follow-up/hr/check-now')->assertOk()->assertSee('value="100"', false);
        $this->assertSame(100, $assignment->fresh()->mark);
        $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $assignment->id]);
        $enrollment->completions()->create(['day' => 1, 'share_token' => str_repeat('m', 48)]);
        $this->get('/follow-up/hr/check-now')->assertOk()->assertSee('value="100"', false);
        $this->patchJson($url, ['mark' => null])->assertOk()->assertJsonPath('mark', null);
        $this->assertNull($assignment->fresh()->mark);
        $this->actingAs($otherHr, 'follow_up_hr');
        $this->patchJson($url, ['mark' => 75])->assertNotFound();
        $this->assertNull($assignment->fresh()->mark);
    }

    public function test_hr_is_reviewed_checkbox_is_owned_by_hr_and_persists_across_days(): void
    {
        ['hr' => $hr, 'otherHr' => $otherHr, 'firstUser' => $firstUser] = $this->teamPvFixture();
        $assignment = FollowUpHrAssignment::where('user_id', $firstUser)->firstOrFail();
        $url = '/follow-up/hr/check-now/'.$assignment->id.'/reviewed';
        $this->actingAs($hr, 'follow_up_hr');
        $this->get('/follow-up/hr/check-now')->assertSee('aria-label="IS reviewed for Priya"', false)
            ->assertViewHas('rows', fn ($rows) => $rows->first(fn ($row) => $row['user']?->name === 'Priya')['completion'] === null);
        $this->patchJson($url, ['is_reviewed' => true])->assertOk()->assertJsonPath('is_reviewed', true);
        $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $assignment->id]);
        $enrollment->completions()->create(['day' => 1, 'share_token' => str_repeat('r', 48)]);
        $this->assertTrue($assignment->fresh()->is_reviewed);
        $this->get('/follow-up/hr/check-now')->assertSee('value="Day 1"', false)
            ->assertViewHas('rows', fn ($rows) => $rows->first(fn ($row) => $row['user']?->name === 'Priya')['assignment']->is_reviewed);
        $this->actingAs($otherHr, 'follow_up_hr');
        $this->patchJson($url, ['is_reviewed' => false])->assertNotFound();
        $this->actingAs($hr, 'follow_up_hr');
        $this->patchJson($url, ['is_reviewed' => false])->assertOk()->assertJsonPath('is_reviewed', false);
    }

    public function test_latest_saved_mark_appears_on_completion_and_public_share_pages(): void
    {
        ['firstUser' => $firstUser] = $this->teamPvFixture();
        $assignment = FollowUpHrAssignment::where('user_id', $firstUser)->firstOrFail();
        $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $assignment->id]);
        $first = $enrollment->completions()->create(['day' => 1, 'share_token' => str_repeat('a', 48)]);
        $second = $enrollment->completions()->create(['day' => 2, 'share_token' => str_repeat('b', 48)]);
        $assignment->update(['mark' => 72]);
        $this->withSession(['follow_up_program_assignment_id' => $assignment->id, 'follow_up_program_user_id' => $firstUser]);
        $this->get('/follow-up/program/day/1/completed')->assertSee('Latest Mark: 72/100');
        $this->get('/follow-up/program/share/'.$second->share_token)->assertSee('Latest Mark: 72/100');
        $assignment->update(['mark' => 0]);
        $this->get('/follow-up/program/day/1/completed')->assertSee('Latest Mark: 0/100');
        $this->get('/follow-up/program/share/'.$first->share_token)->assertSee('Latest Mark: 0/100');
        $assignment->update(['mark' => null]);
        $this->get('/follow-up/program/day/1/completed')->assertDontSee('Latest Mark:');
        $this->get('/follow-up/program/share/'.$first->share_token)->assertDontSee('Latest Mark:');
    }

    public function test_assignment_mark_migration_uses_newest_marked_completed_day(): void
    {
        ['firstUser' => $firstUser, 'secondUser' => $secondUser] = $this->teamPvFixture();
        $assignment = FollowUpHrAssignment::where('user_id', $firstUser)->firstOrFail();
        $other = FollowUpHrAssignment::where('user_id', $secondUser)->firstOrFail();
        $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $assignment->id]);
        $enrollment->completions()->create(['day' => 1, 'mark' => 40, 'share_token' => str_repeat('c', 48)]);
        $enrollment->completions()->create(['day' => 2, 'mark' => 80, 'share_token' => str_repeat('d', 48)]);
        $enrollment->completions()->create(['day' => 3, 'share_token' => str_repeat('e', 48)]);

        $migration = require base_path('database/migrations/2026_12_17_000000_add_mark_to_follow_up_hr_assignments.php');
        $migration->down();
        $migration->up();

        $this->assertSame(80, $assignment->fresh()->mark);
        $this->assertNull($other->fresh()->mark);
        $this->assertSame(40, $enrollment->completions()->where('day', 1)->value('mark'));
    }

    public function test_assigned_user_joins_and_completes_nine_days_in_order_without_duplicate_progress(): void
    {
        ['hr' => $hr, 'firstUser' => $firstUser] = $this->teamPvFixture();
        DB::table('users')->where('id', $firstUser)->update(['status' => 'Inactive']);
        $this->get('/follow-up/program')->assertOk()->assertSee('Enter Your Dist ID Number');
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D3'])->assertSessionHasErrors('distributor_id');
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D1'])->assertRedirect(route('follow-up.program.index'));
        $this->get('/follow-up/program')->assertOk()->assertSee('Before You Start');
        $this->post('/follow-up/program/join')->assertRedirect(route('follow-up.program.index'));
        $this->post('/follow-up/program/join')->assertRedirect(route('follow-up.program.index'));
        $this->assertDatabaseCount('follow_up_program_enrollments', 1);
        $this->get('/follow-up/program')->assertOk()->assertSee('DAY 1');
        $this->get('/follow-up/program/day/1/completed')->assertNotFound();
        $this->post('/follow-up/program/complete', ['day' => 2, 'passcode' => 'PROGRAM-1'])->assertSessionHasErrors('passcode');
        $this->post('/follow-up/program/complete', ['day' => 1, 'passcode' => 'WRONG'])->assertSessionHasErrors('passcode');
        $this->post('/follow-up/program/complete', ['day' => 1, 'passcode' => 'PROGRAM-2'])->assertSessionHasErrors('passcode');
        for ($day = 1; $day <= 9; $day++) {
            $this->post('/follow-up/program/complete', ['day' => (string) $day, 'passcode' => 'PROGRAM-1'])
                ->assertRedirect(route('follow-up.program.completion', $day));
            $this->get('/follow-up/program/day/'.$day.'/completed')->assertOk()->assertSee('DAY '.$day);
            $this->post('/follow-up/program/complete', ['day' => $day, 'passcode' => 'PROGRAM-1'])
                ->assertRedirect(route('follow-up.program.completion', $day));
            $this->assertDatabaseCount('follow_up_program_completions', $day);
            $this->assertDatabaseHas('users', ['id' => $firstUser, 'status' => $day === 9 ? 'Active' : 'Inactive']);
            if ($day < 9) $this->get('/follow-up/program')->assertOk()->assertSee('DAY '.($day + 1));
        }
        DB::table('users')->where('id', $firstUser)->update(['status' => 'Inactive']);
        $this->post('/follow-up/program/complete', ['day' => 9, 'passcode' => 'PROGRAM-1'])
            ->assertRedirect(route('follow-up.program.completion', 9));
        $this->assertDatabaseHas('users', ['id' => $firstUser, 'status' => 'Inactive']);
        $this->get('/follow-up/program')->assertRedirect(route('follow-up.program.finished'));
        $hr->update(['prime_meeting_link' => 'https://example.test/prime', 'super_group_link' => 'https://example.test/super']);
        $this->get('/follow-up/program/finished')->assertOk()->assertSee('DAY 9 COMPLETED!')
            ->assertSee('https://example.test/prime')->assertSee('https://example.test/super')
            ->assertSee('Coming soon');
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D2'])->assertRedirect(route('follow-up.program.index'));
        $this->get('/follow-up/program/day/1/completed')->assertNotFound();
        $this->get('/follow-up/program/finished')->assertForbidden();
    }

    public function test_hr_can_toggle_own_assignment_and_inactive_blocks_program_sessions(): void
    {
        ['hr' => $hr, 'otherHr' => $otherHr] = $this->teamPvFixture();
        $assignment = FollowUpHrAssignment::where('follow_up_hr_id', $hr->id)->firstOrFail();
        $this->assertTrue($assignment->is_active);
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D1'])->assertRedirect();
        $this->post('/follow-up/program/join')->assertRedirect();

        $this->actingAs($otherHr, 'follow_up_hr');
        $this->patchJson('/follow-up/hr/create-new-id/'.$assignment->id.'/status', ['is_active' => false])->assertNotFound();
        $this->actingAs($hr, 'follow_up_hr');
        $this->patchJson('/follow-up/hr/create-new-id/'.$assignment->id.'/status', ['is_active' => false])
            ->assertOk()->assertJsonPath('is_active', false);
        $this->get('/follow-up/program/verify')->assertRedirect(route('follow-up.program.index'));
        $this->get('/follow-up/program')->assertOk()->assertSee('Enter Your Dist ID Number');
        $this->get('/follow-up/program/verify')->assertNotFound();
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D1'])->assertSessionHasErrors('distributor_id');
        $this->assertDatabaseCount('follow_up_program_enrollments', 1);

        $this->patchJson('/follow-up/hr/create-new-id/'.$assignment->id.'/status', ['is_active' => true])
            ->assertOk()->assertJsonPath('is_active', true);
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D1'])->assertRedirect();
        $this->get('/follow-up/program')->assertSee('DAY 1');
        $this->assertDatabaseCount('follow_up_program_enrollments', 1);
    }

    public function test_shared_manage_passcode_can_complete_current_program_day(): void
    {
        $this->teamPvFixture();
        FollowUpPasscode::create(['key' => 'shared', 'passcode' => 'SHARED-1']);
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D1'])->assertRedirect();
        $this->post('/follow-up/program/join')->assertRedirect();
        $this->post('/follow-up/program/complete', ['day' => 2, 'passcode' => 'SHARED-1'])->assertSessionHasErrors('passcode');
        $this->post('/follow-up/program/complete', ['day' => 1, 'passcode' => 'SHARED-1'])
            ->assertRedirect(route('follow-up.program.completion', 1));
        $this->post('/follow-up/program/complete', ['day' => 2, 'passcode' => 'PROGRAM-1'])
            ->assertRedirect(route('follow-up.program.completion', 2));
        $this->assertDatabaseCount('follow_up_program_completions', 2);
    }

    public function test_day_nine_does_not_activate_blacklisted_user(): void
    {
        ['secondUser' => $userId] = $this->teamPvFixture();
        DB::table('users')->where('id', $userId)->update(['status' => 'BlackList']);
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D2'])->assertRedirect();
        $this->post('/follow-up/program/join')->assertRedirect();
        $enrollment = FollowUpProgramEnrollment::firstOrFail();
        foreach (range(1, 8) as $day) {
            $enrollment->completions()->create(['day' => $day, 'share_token' => str_repeat((string) $day, 48)]);
        }

        $this->post('/follow-up/program/complete', ['day' => 9, 'passcode' => 'WRONG'])
            ->assertSessionHasErrors('passcode');
        $this->assertDatabaseHas('users', ['id' => $userId, 'status' => 'BlackList']);
        $this->post('/follow-up/program/complete', ['day' => 9, 'passcode' => 'PROGRAM-2'])
            ->assertRedirect(route('follow-up.program.completion', 9));
        $this->assertDatabaseHas('users', ['id' => $userId, 'status' => 'BlackList']);
    }

    public function test_program_download_uses_newest_upload_and_share_hides_private_details(): void
    {
        $this->teamPvFixture();
        $this->get('/follow-up/program/share')->assertRedirect(route('follow-up.program.index'));
        Storage::fake('local');
        Storage::disk('local')->put('follow-up/files/first.pdf', 'first');
        Storage::disk('local')->put('follow-up/files/latest.pdf', 'latest');
        FollowUpFile::create(['title' => 'First', 'file_date' => '2026-12-20', 'file_path' => 'follow-up/files/first.pdf', 'original_filename' => 'first.pdf', 'mime_type' => 'application/pdf']);
        FollowUpFile::create(['title' => 'Latest', 'file_date' => '2026-12-01', 'file_path' => 'follow-up/files/latest.pdf', 'original_filename' => 'latest.pdf', 'mime_type' => 'application/pdf']);
        $this->post('/follow-up/program/lookup', ['distributor_id' => 'D1']);
        $this->get('/follow-up/program/download')->assertForbidden();
        $this->post('/follow-up/program/join');
        $this->post('/follow-up/program/complete', ['day' => 1, 'passcode' => 'PROGRAM-1']);
        $this->get('/follow-up/program/day/1/completed')->assertOk()->assertSee('Download File');
        $this->get('/follow-up/program/download')->assertOk()->assertHeader('content-disposition', 'attachment; filename=latest.pdf');
        $token = DB::table('follow_up_program_completions')->value('share_token');
        $this->get('/follow-up/program/share')->assertRedirect(route('follow-up.program.share', $token));
        $this->get('/follow-up/program/share/'.$token)->assertOk()->assertSee('DAY 1 OF 9')
            ->assertDontSee('Dist ID')->assertDontSee('Download File')->assertDontSee('Priya');
        $this->get('/follow-up/program/share/invalid')->assertNotFound();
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

    public function test_manage_admin_only_selects_and_accepts_duplication_mode_users(): void
    {
        $this->loginAdmin();
        $dm = DB::table('users')->insertGetId(['name' => 'Eligible', 'distributor_id' => 'DM1']);
        $lm = DB::table('users')->insertGetId(['name' => 'Ineligible', 'distributor_id' => 'LM1', 'skill_level_id' => 1]);

        $results = $this->getJson('/admin/follow-up/admins/users')->assertOk()->json('results');
        $this->assertContains($dm, array_column($results, 'id'));
        $this->assertNotContains($lm, array_column($results, 'id'));
        $this->postJson('/admin/follow-up/admins', ['user_id' => $lm, 'passcode' => 'CODE-1'])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/admin/follow-up/admins', ['user_id' => $dm, 'passcode' => 'CODE-1'])->assertCreated();
        $admin = FollowUpAdmin::firstOrFail();
        $this->putJson('/admin/follow-up/admins/'.$admin->id, ['user_id' => $lm, 'passcode' => 'CODE-2'])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->assertSame($dm, $admin->fresh()->user_id);
    }

    public function test_follow_up_admin_login_requires_matching_distributor_id_and_passcode_and_logout(): void
    {
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'HR1001']);
        $this->get('/follow-up/hrs')->assertRedirect(route('follow-up.login'));
        $this->get('/follow-up/login')->assertOk()->assertSee('name="distributor_id"', false);
        $this->post('/follow-up/login', ['passcode' => 'HR1001'])->assertSessionHasErrors('distributor_id');
        $this->post('/follow-up/login', ['distributor_id' => 'D300', 'passcode' => 'WRONG'])->assertSessionHasErrors('distributor_id');
        $this->post('/follow-up/login', ['distributor_id' => 'OTHER', 'passcode' => 'HR1001'])->assertSessionHasErrors('distributor_id');
        $this->get('/follow-up/hrs')->assertRedirect(route('follow-up.login'));
        $this->post('/follow-up/login', ['distributor_id' => 'D300', 'passcode' => 'HR1001'])->assertRedirect(route('follow-up.hrs.index'));
        $this->get('/follow-up/hrs')->assertOk()->assertSee('Manage HR')->assertDontSee('File Upload');
        $this->post('/follow-up/logout')->assertRedirect(route('follow-up.login'));
        $this->get('/follow-up/hrs')->assertRedirect(route('follow-up.login'));
    }

    public function test_follow_up_admin_manages_downline_hrs_and_own_records(): void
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
        $this->getJson('/follow-up/hrs/users?q=D302')->assertJsonPath('results.0.id', $grandchild)
            ->assertJsonPath('results.0.text', 'Grandchild');
        $this->postJson('/follow-up/hrs', ['user_id' => $grandchild, 'passcode' => 'HR-3'])->assertCreated();
        $this->postJson('/follow-up/hrs', ['user_id' => $other, 'passcode' => 'HR-4'])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/follow-up/hrs', ['user_id' => $direct])->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->postJson('/follow-up/hrs', ['user_id' => $direct, 'passcode' => 'HR-1'])->assertCreated();
        $hr = FollowUpHr::where('user_id', $direct)->firstOrFail();
        $this->assertNotSame('HR-1', DB::table('follow_up_hrs')->where('id', $hr->id)->value('passcode'));
        $this->assertSame(FollowUpHr::passcodeHash('HR-1'), $hr->passcode_hash);
        $this->postJson('/follow-up/hrs', ['user_id' => $direct, 'passcode' => 'HR-2'])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->postJson('/follow-up/hrs', ['user_id' => $alternate, 'passcode' => 'HR-1'])->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $direct, 'passcode' => 'HR-1'])->assertOk();
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $alternate, 'passcode' => 'HR-2'])->assertOk();
        $this->assertSame($alternate, $hr->fresh()->user_id);
        $this->assertSame('HR-2', $hr->fresh()->passcode);
        $this->get('/follow-up/hrs')->assertSee('id="followUpHrPasscode"', false)->assertDontSee('value="SHARED-1"', false);
        $this->getJson('/follow-up/hrs?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertJsonPath('recordsTotal', 2);
        $this->getJson('/follow-up/hrs/'.$hr->id)->assertJsonPath('data.passcode', 'HR-2');
        $this->actingAs($secondAdmin, 'follow_up_admin');
        $this->getJson('/follow-up/hrs/'.$hr->id)->assertNotFound();
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $other])->assertNotFound();
        $this->deleteJson('/follow-up/hrs/'.$hr->id)->assertNotFound();
        $this->getJson('/follow-up/hrs?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertJsonPath('recordsTotal', 0);
        $this->actingAs($firstAdmin, 'follow_up_admin');
        $this->deleteJson('/follow-up/hrs/'.$hr->id)->assertOk();
    }

    public function test_follow_up_hr_picker_and_save_accept_only_tm_dm_descendants(): void
    {
        $self = DB::table('users')->insertGetId(['name' => 'Admin Self', 'distributor_id' => 'SELF', 'skill_level_id' => 1]);
        $tm = DB::table('users')->insertGetId(['name' => 'Direct TM', 'distributor_id' => 'TM1', 'upline_id' => $self, 'skill_level_id' => 2]);
        $dm = DB::table('users')->insertGetId(['name' => 'Direct DM', 'distributor_id' => 'DM1', 'upline_id' => $self]);
        $lm = DB::table('users')->insertGetId(['name' => 'Direct LM', 'distributor_id' => 'LM1', 'upline_id' => $self, 'skill_level_id' => 1]);
        $grandchild = DB::table('users')->insertGetId(['name' => 'Grandchild DM', 'distributor_id' => 'DM2', 'upline_id' => $tm]);
        $deep = DB::table('users')->insertGetId(['name' => 'Deep TM', 'distributor_id' => 'TM3', 'upline_id' => $lm, 'skill_level_id' => 2]);
        $outside = DB::table('users')->insertGetId(['name' => 'Outside TM', 'distributor_id' => 'TM2', 'skill_level_id' => 2]);
        $admin = FollowUpAdmin::create(['user_id' => $self, 'passcode' => 'ADMIN-SELF']);
        $this->actingAs($admin, 'follow_up_admin');

        $ids = array_column($this->getJson('/follow-up/hrs/users')->assertOk()->json('results'), 'id');
        foreach ([$tm, $dm, $grandchild, $deep] as $id) $this->assertContains($id, $ids);
        foreach ([$self, $lm, $outside] as $id) $this->assertNotContains($id, $ids);
        foreach ([$self, $lm, $outside] as $id) {
            $this->postJson('/follow-up/hrs', ['user_id' => $id, 'passcode' => 'REJECT-'.$id])
                ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        }
        $this->getJson('/follow-up/hrs/users?q=TM3')->assertJsonPath('results.0.text', 'Deep TM');
        $this->postJson('/follow-up/hrs', ['user_id' => $deep, 'passcode' => 'DEEP-HR'])->assertCreated();
        $this->postJson('/follow-up/hrs', ['user_id' => $tm, 'passcode' => 'TM-HR'])->assertCreated();
        $hr = FollowUpHr::where('user_id', $tm)->firstOrFail();
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $dm, 'passcode' => 'DM-HR'])->assertOk();
        $this->putJson('/follow-up/hrs/'.$hr->id, ['user_id' => $lm, 'passcode' => 'LM-HR'])
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
    }

    public function test_follow_up_admin_get_in_and_back_preserve_admin_session(): void
    {
        $owner = DB::table('users')->insertGetId(['name' => 'Owner', 'distributor_id' => 'A1']);
        $otherOwner = DB::table('users')->insertGetId(['name' => 'Other Owner', 'distributor_id' => 'A2']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR', 'distributor_id' => 'H1', 'upline_id' => $owner]);
        $otherHrUser = DB::table('users')->insertGetId(['name' => 'Other HR', 'distributor_id' => 'H2', 'upline_id' => $otherOwner]);
        $admin = FollowUpAdmin::create(['user_id' => $owner, 'passcode' => 'ADMIN-1']);
        $otherAdmin = FollowUpAdmin::create(['user_id' => $otherOwner, 'passcode' => 'ADMIN-2']);
        $hr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);
        $otherHr = FollowUpHr::create(['follow_up_admin_id' => $otherAdmin->id, 'user_id' => $otherHrUser, 'passcode' => 'HR-2']);
        $this->actingAs($admin, 'follow_up_admin');

        $this->post('/follow-up/hrs/'.$otherHr->id.'/enter')->assertNotFound();
        $row = $this->getJson('/follow-up/hrs?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertStringContainsString('Get In', $row->json('data.0.action'));
        $this->post('/follow-up/hrs/'.$hr->id.'/enter')->assertRedirect(route('follow-up.hr.check-now'));
        $this->assertSame($hr->id, auth('follow_up_hr')->id());
        $this->get('/follow-up/hr/check-now')->assertOk()->assertSee('Back to Admin');
        $this->post('/follow-up/hr/back-to-admin')->assertRedirect(route('follow-up.hrs.index'));
        $this->assertFalse(auth('follow_up_hr')->check());
        $this->assertSame($admin->id, auth('follow_up_admin')->id());
        $this->get('/follow-up/hrs')->assertOk();
    }

    public function test_normal_hr_login_has_no_back_to_admin_access(): void
    {
        $owner = DB::table('users')->insertGetId(['name' => 'Owner', 'distributor_id' => 'A1']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR', 'distributor_id' => 'H1', 'upline_id' => $owner]);
        $admin = FollowUpAdmin::create(['user_id' => $owner, 'passcode' => 'ADMIN-1']);
        FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);

        $this->post('/follow-up/hr/login', ['distributor_id' => 'H1', 'passcode' => 'HR-1'])
            ->assertRedirect(route('follow-up.hr.check-now'));
        $this->get('/follow-up/hr/check-now')->assertOk()->assertDontSee('Back to Admin');
        $this->post('/follow-up/hr/back-to-admin')->assertForbidden();
        $this->assertTrue(auth('follow_up_hr')->check());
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

    public function test_get_in_can_return_to_super_admin_without_ending_admin_session(): void
    {
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $followUpAdmin = FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'HR1001']);
        $this->loginAdmin();

        $this->post('/admin/follow-up/admins/'.$followUpAdmin->id.'/enter')
            ->assertRedirect(route('follow-up.hrs.index'));
        $this->get('/follow-up/hrs')->assertOk()->assertSee('Back to Super Admin');
        $this->post('/follow-up/back-to-admin')->assertRedirect(route('admin.follow-up.admins.index'));

        $this->assertFalse(auth('follow_up_admin')->check());
        $this->assertTrue(auth('admin')->check());
        $this->get('/admin/follow-up/admins')->assertOk();
        $this->post('/follow-up/back-to-admin')->assertRedirect(route('follow-up.login'));
    }

    public function test_follow_up_login_cannot_use_back_to_admin(): void
    {
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $followUpAdmin = FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'HR1001']);
        $this->actingAs($followUpAdmin, 'follow_up_admin');

        $this->get('/follow-up/hrs')->assertOk()->assertDontSee('Back to Super Admin');
        $this->post('/follow-up/back-to-admin')->assertForbidden();
        $this->assertTrue(auth('follow_up_admin')->check());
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

    public function test_hr_login_requires_matching_distributor_and_passcode_and_logout_ends_access(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR One', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);

        $this->get('/follow-up/hr/check-now')->assertRedirect(route('follow-up.hr.login'));
        $this->get('/follow-up/hr/create-new-id')->assertRedirect(route('follow-up.hr.login'));
        $this->post('/follow-up/hr/login', ['distributor_id' => 'WRONG', 'passcode' => 'HR-1'])->assertSessionHasErrors('distributor_id');
        $this->post('/follow-up/hr/login', ['distributor_id' => 'H1', 'passcode' => 'WRONG'])->assertSessionHasErrors('distributor_id');
        $this->post('/follow-up/hr/login', ['distributor_id' => 'H1', 'passcode' => 'HR-1'])->assertRedirect(route('follow-up.hr.check-now'));
        $this->get('/follow-up/hr/check-now')->assertOk()->assertSee('Check Now')->assertDontSee('Filter by Day')->assertDontSee('Harani sree')->assertSee('HR One');
        $this->get('/follow-up/hr/create-new-id')->assertOk()->assertSee('Create New ID');
        $this->post('/follow-up/hr/logout')->assertRedirect(route('follow-up.hr.login'));
        $this->get('/follow-up/hr/create-new-id')->assertRedirect(route('follow-up.hr.login'));
    }

    public function test_hr_create_new_id_search_assignments_and_ownership(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR One', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $otherHrUser = DB::table('users')->insertGetId(['name' => 'HR Two', 'distributor_id' => 'H2', 'upline_id' => $adminUser]);
        $direct = DB::table('users')->insertGetId(['name' => 'Priya', 'phone' => '9876543210', 'distributor_id' => 'D1', 'upline_id' => $hrUser, 'skill_level_id' => 1]);
        $alternate = DB::table('users')->insertGetId(['name' => 'Anita', 'phone' => '9000000000', 'distributor_id' => 'D2', 'upline_id' => $hrUser]);
        $grandchild = DB::table('users')->insertGetId(['name' => 'Grandchild', 'distributor_id' => 'G1', 'upline_id' => $direct, 'skill_level_id' => 2]);
        $deep = DB::table('users')->insertGetId(['name' => 'Deep DM', 'distributor_id' => 'G2', 'upline_id' => $grandchild]);
        $outside = DB::table('users')->insertGetId(['name' => 'Outside', 'distributor_id' => 'O1', 'upline_id' => $otherHrUser]);
        $ineligible = DB::table('users')->insertGetId(['name' => 'Ineligible', 'distributor_id' => 'X1', 'upline_id' => $hrUser, 'skill_level_id' => 4]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $hr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);
        $otherHr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $otherHrUser, 'passcode' => 'HR-2']);

        $this->actingAs($hr, 'follow_up_hr');
        $this->getJson('/follow-up/hr/create-new-id/users?q=Pri')->assertOk()->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.text', 'Priya')->assertJsonPath('results.0.phone', '9876543210')->assertJsonPath('results.0.distributor_id', 'D1');
        $ids = array_column($this->getJson('/follow-up/hr/create-new-id/users')->assertOk()->json('results'), 'id');
        foreach ([$direct, $alternate, $grandchild, $deep] as $id) $this->assertContains($id, $ids);
        foreach ([$hrUser, $outside, $ineligible] as $id) {
            $this->assertNotContains($id, $ids);
            $this->postJson('/follow-up/hr/create-new-id', ['user_id' => $id, 'passcode' => 'REJECT-'.$id])
                ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        }
        $this->getJson('/follow-up/hr/create-new-id/users?q=Grandchild')->assertJsonPath('results.0.text', 'Grandchild');
        $this->postJson('/follow-up/hr/create-new-id', ['user_id' => $grandchild, 'passcode' => 'GRANDCHILD'])->assertRedirect();
        $this->postJson('/follow-up/hr/create-new-id', ['user_id' => $deep, 'passcode' => 'DEEP'])->assertRedirect();
        $this->postJson('/follow-up/hr/create-new-id', ['user_id' => $direct])->assertUnprocessable()->assertJsonValidationErrors('passcode');
        $this->post('/follow-up/hr/create-new-id', ['user_id' => $direct, 'passcode' => 'DIRECT-1', 'phone' => 'spoof', 'distributor_id' => 'spoof'])
            ->assertRedirect(route('follow-up.hr.create-new-id.index'));
        $assignment = FollowUpHrAssignment::where('user_id', $direct)->firstOrFail();
        $this->assertSame($direct, $assignment->user_id);
        $this->assertSame('DIRECT-1', $assignment->passcode);
        $this->assertNotSame('DIRECT-1', DB::table('follow_up_hr_assignments')->where('id', $assignment->id)->value('passcode'));
        $this->get('/follow-up/hr/create-new-id')->assertSee('Priya')->assertSee('9876543210')->assertSee('D1')->assertDontSee('spoof')
            ->assertSee('id="userPhone" type="text" class="form-control shadow-none" placeholder="Enter Mobile Number" disabled', false)
            ->assertSee('id="userDistributor" type="text" class="form-control shadow-none" placeholder="Enter Distributor ID" disabled', false);
        $this->postJson('/follow-up/hr/create-new-id', ['user_id' => $direct, 'passcode' => 'OTHER'])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->getJson('/follow-up/hr/create-new-id/'.$assignment->id)->assertJsonPath('data.phone', '9876543210')->assertJsonPath('data.passcode', 'DIRECT-1');
        $enrollment = FollowUpProgramEnrollment::create(['follow_up_hr_assignment_id' => $assignment->id]);
        $enrollment->completions()->create(['day' => 1, 'share_token' => str_repeat('a', 48)]);
        $this->put('/follow-up/hr/create-new-id/'.$assignment->id, ['user_id' => $alternate, 'passcode' => 'ALT-1'])->assertRedirect();
        $this->assertSame($alternate, $assignment->fresh()->user_id);
        $this->assertSame('ALT-1', $assignment->fresh()->passcode);
        $this->assertDatabaseCount('follow_up_program_enrollments', 0);
        $this->assertDatabaseCount('follow_up_program_completions', 0);
        $this->withSession(['follow_up_program_assignment_id' => $assignment->id, 'follow_up_program_user_id' => $direct])
            ->get('/follow-up/program')->assertOk()->assertSee('Enter Your Dist ID Number');

        $this->actingAs($otherHr, 'follow_up_hr');
        $this->get('/follow-up/hr/create-new-id')->assertDontSee('Anita');
        $this->getJson('/follow-up/hr/create-new-id/'.$assignment->id)->assertNotFound();
        $this->putJson('/follow-up/hr/create-new-id/'.$assignment->id, ['user_id' => $direct])->assertNotFound();
        $this->deleteJson('/follow-up/hr/create-new-id/'.$assignment->id)->assertNotFound();
        $this->actingAs($hr, 'follow_up_hr');
        $this->delete('/follow-up/hr/create-new-id/'.$assignment->id)->assertRedirect();
        $this->assertDatabaseCount('follow_up_hr_assignments', 2);
    }

    public function test_hr_edit_links_can_save_partial_values_reload_update_and_clear(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR One', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $hr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);

        $this->get('/follow-up/hr/edit')->assertRedirect(route('follow-up.hr.login'));
        $this->put('/follow-up/hr/edit', ['super_group_link' => 'https://example.test/group'])
            ->assertRedirect(route('follow-up.hr.login'));
        $this->actingAs($hr, 'follow_up_hr');
        $this->get('/follow-up/hr/edit')->assertOk()->assertSee('Super Group link')
            ->assertSee('Grade | Group Link')->assertSee('PR Group Link');
        $this->put('/follow-up/hr/edit', ['super_group_link' => 'https://example.test/group'])
            ->assertRedirect(route('follow-up.hr.edit'))->assertSessionHas('success', 'Group links saved.');
        $this->assertDatabaseHas('follow_up_hrs', ['id' => $hr->id, 'super_group_link' => 'https://example.test/group', 'grade_group_link' => null, 'pr_group_link' => null]);
        $this->get('/follow-up/hr/edit')->assertSee('value="https://example.test/group"', false);

        $this->put('/follow-up/hr/edit', ['super_group_link' => '', 'grade_group_link' => 'https://example.test/grade', 'pr_group_link' => 'https://example.test/pr'])
            ->assertRedirect(route('follow-up.hr.edit'));
        $this->assertDatabaseHas('follow_up_hrs', ['id' => $hr->id, 'super_group_link' => null, 'grade_group_link' => 'https://example.test/grade', 'pr_group_link' => 'https://example.test/pr']);
        $this->get('/follow-up/hr/edit')->assertSee('value="https://example.test/grade"', false)->assertSee('value="https://example.test/pr"', false);
        $this->put('/follow-up/hr/edit', ['pr_group_link' => 'not a link'])->assertSessionHasErrors('pr_group_link');
        $this->assertSame('https://example.test/pr', $hr->fresh()->pr_group_link);
    }

    public function test_hr_edit_links_are_private_to_each_hr(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $firstUser = DB::table('users')->insertGetId(['name' => 'First HR', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $secondUser = DB::table('users')->insertGetId(['name' => 'Second HR', 'distributor_id' => 'H2', 'upline_id' => $adminUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $first = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $firstUser, 'passcode' => 'HR-1']);
        $second = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $secondUser, 'passcode' => 'HR-2']);

        $this->actingAs($first, 'follow_up_hr');
        $this->put('/follow-up/hr/edit', ['super_group_link' => 'https://example.test/private'])->assertRedirect();
        $this->actingAs($second, 'follow_up_hr');
        $this->get('/follow-up/hr/edit')->assertOk()->assertDontSee('https://example.test/private');
        $this->put('/follow-up/hr/edit', ['pr_group_link' => 'https://example.test/second'])->assertRedirect();
        $this->assertSame('https://example.test/private', $first->fresh()->super_group_link);
        $this->assertNull($first->fresh()->pr_group_link);
        $this->assertNull($second->fresh()->super_group_link);
    }

    public function test_hr_prime_meeting_link_can_be_saved_reloaded_and_cleared(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $firstUser = DB::table('users')->insertGetId(['name' => 'First HR', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $secondUser = DB::table('users')->insertGetId(['name' => 'Second HR', 'distributor_id' => 'H2', 'upline_id' => $adminUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $first = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $firstUser, 'passcode' => 'HR-1']);
        $second = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $secondUser, 'passcode' => 'HR-2']);

        $this->actingAs($first, 'follow_up_hr');
        $this->get('/follow-up/hr/edit')->assertOk()->assertSee('Prime Meeting Link');
        $this->put('/follow-up/hr/edit', ['prime_meeting_link' => 'https://example.test/prime'])
            ->assertRedirect(route('follow-up.hr.edit'));
        $this->assertSame('https://example.test/prime', $first->fresh()->prime_meeting_link);
        $this->get('/follow-up/hr/edit')->assertSee('value="https://example.test/prime"', false);
        $this->put('/follow-up/hr/edit', ['prime_meeting_link' => 'invalid-link'])->assertSessionHasErrors('prime_meeting_link');
        $this->assertSame('https://example.test/prime', $first->fresh()->prime_meeting_link);

        $this->actingAs($second, 'follow_up_hr');
        $this->get('/follow-up/hr/edit')->assertDontSee('https://example.test/prime');
        $this->actingAs($first, 'follow_up_hr');
        $this->put('/follow-up/hr/edit', ['prime_meeting_link' => ''])->assertRedirect();
        $this->assertNull($first->fresh()->prime_meeting_link);
    }

    public function test_hr_line_settings_create_edit_status_and_delete_are_separate_from_admin_lines(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $hrUser = DB::table('users')->insertGetId(['name' => 'HR One', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $hr = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $hrUser, 'passcode' => 'HR-1']);
        DB::table('lines')->insert(['line_name' => 'Line 1']);

        $this->get('/follow-up/hr/line-settings')->assertRedirect(route('follow-up.hr.login'));
        $this->post('/follow-up/hr/line-settings', ['name' => 'Line 1'])->assertRedirect(route('follow-up.hr.login'));
        $this->actingAs($hr, 'follow_up_hr');
        $this->get('/follow-up/hr/line-settings')->assertOk()->assertSee('Line Settings')->assertSee('No lines added yet.');
        $this->post('/follow-up/hr/line-settings', ['name' => '  Line 1  '])
            ->assertRedirect(route('follow-up.hr.lines.index'));
        $line = FollowUpHrLine::firstOrFail();
        $this->assertSame('Line 1', $line->name);
        $this->assertSame(FollowUpHrLine::nameKey('Line 1'), $line->name_key);
        $this->assertSame('Active', $line->status);
        $this->assertDatabaseCount('lines', 1);
        $this->get('/follow-up/hr/line-settings')->assertSee('Line 1')->assertSee('Active');
        $this->postJson('/follow-up/hr/line-settings', ['name' => 'line 1', 'status' => 'Inactive'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/follow-up/hr/line-settings', ['name' => 'Line 2', 'status' => 'Unknown'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->put('/follow-up/hr/line-settings/'.$line->id, ['name' => 'Line A', 'status' => 'Inactive'])
            ->assertRedirect(route('follow-up.hr.lines.index'));
        $this->assertDatabaseHas('follow_up_hr_lines', ['id' => $line->id, 'name' => 'Line A', 'name_key' => FollowUpHrLine::nameKey('Line A'), 'status' => 'Inactive']);
        $this->get('/follow-up/hr/line-settings')->assertSee('Line A')->assertSee('Inactive');
        $this->delete('/follow-up/hr/line-settings/'.$line->id)->assertRedirect(route('follow-up.hr.lines.index'));
        $this->assertDatabaseCount('follow_up_hr_lines', 0);
        $this->assertDatabaseHas('lines', ['line_name' => 'Line 1']);
    }

    public function test_hr_line_names_are_unique_per_hr_and_other_hr_cannot_change_them(): void
    {
        $adminUser = DB::table('users')->insertGetId(['name' => 'Admin', 'distributor_id' => 'A1']);
        $firstUser = DB::table('users')->insertGetId(['name' => 'First HR', 'distributor_id' => 'H1', 'upline_id' => $adminUser]);
        $secondUser = DB::table('users')->insertGetId(['name' => 'Second HR', 'distributor_id' => 'H2', 'upline_id' => $adminUser]);
        $admin = FollowUpAdmin::create(['user_id' => $adminUser, 'passcode' => 'ADMIN-1']);
        $first = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $firstUser, 'passcode' => 'HR-1']);
        $second = FollowUpHr::create(['follow_up_admin_id' => $admin->id, 'user_id' => $secondUser, 'passcode' => 'HR-2']);

        $this->actingAs($first, 'follow_up_hr');
        $this->post('/follow-up/hr/line-settings', ['name' => 'Line 1'])->assertRedirect();
        $line = FollowUpHrLine::where('follow_up_hr_id', $first->id)->firstOrFail();
        $this->post('/follow-up/hr/line-settings', ['name' => 'Line 2'])->assertRedirect();
        $otherLine = FollowUpHrLine::where('name', 'Line 2')->firstOrFail();
        $this->putJson('/follow-up/hr/line-settings/'.$otherLine->id, ['name' => ' LINE 1 ', 'status' => 'Active'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->actingAs($second, 'follow_up_hr');
        $this->post('/follow-up/hr/line-settings', ['name' => 'line 1'])->assertRedirect();
        $this->get('/follow-up/hr/line-settings')->assertSee('line 1')->assertDontSee('Line 2');
        $this->putJson('/follow-up/hr/line-settings/'.$line->id, ['name' => 'Changed'])->assertNotFound();
        $this->deleteJson('/follow-up/hr/line-settings/'.$line->id)->assertNotFound();
        $this->assertSame('Line 1', $line->fresh()->name);
        $this->assertDatabaseCount('follow_up_hr_lines', 3);
    }

    public function test_hr_team_pv_creates_one_line_record_with_member_sum_and_start_date_filters(): void
    {
        ['hr' => $hr, 'line' => $line, 'firstUser' => $first, 'secondUser' => $second] = $this->teamPvFixture();
        $payload = ['line_id' => $line->id, 'rows' => [
            ['user_id' => $first, 'pv' => '100.50', 'start_date' => '2026-12-01', 'end_date' => '2026-12-12'],
            ['user_id' => $second, 'pv' => '25.25', 'start_date' => '2026-11-28', 'end_date' => '2026-12-02'],
        ]];
        $this->get('/follow-up/hr/team-pv-list')->assertRedirect(route('follow-up.hr.login'));
        $this->actingAs($hr, 'follow_up_hr');
        $this->get('/follow-up/hr/team-pv-list')->assertOk()->assertSee('Create New Line')->assertSee('Team PV List');
        $this->post('/follow-up/hr/team-pv-list', $payload)
            ->assertRedirect(route('follow-up.hr.team-pv.index'))->assertSessionHas('success', 'Team PV saved.');
        $record = FollowUpHrTeamPv::firstOrFail();
        $this->assertSame($line->id, $record->follow_up_hr_line_id);
        $this->assertSame(2, $record->members()->count());
        $this->assertSame('125.75', number_format((float) $record->members()->sum('pv'), 2, '.', ''));
        $this->get('/follow-up/hr/team-pv-list?year=2026&month=12')->assertOk()->assertSee('Line 1')->assertSee('125.75');
        $this->get('/follow-up/hr/team-pv-list?year=2026&month=11')->assertOk()->assertSee('Line 1')->assertSee('125.75');
        $this->get('/follow-up/hr/team-pv-list?year=2026&month=10')->assertOk()->assertSee('No Team PV records found.');
        $this->get('/follow-up/hr/team-pv-list?year=2025')->assertOk()->assertSee('No Team PV records found.')->assertDontSee('125.75');
        $filteredCards = $this->getJson('/follow-up/hr/team-pv-list?year=2026&month=11', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->json('html');
        $this->assertStringContainsString('Line 1', $filteredCards);
        $this->assertStringContainsString('125.75', $filteredCards);
        $emptyCards = $this->getJson('/follow-up/hr/team-pv-list?year=2026&month=10', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->json('html');
        $this->assertStringContainsString('No Team PV records found.', $emptyCards);
        $this->assertStringNotContainsString('Line 1', $emptyCards);
        $this->getJson('/follow-up/hr/team-pv-list/'.$record->id)->assertOk()
            ->assertJsonPath('data.rows.0.distributor_id', 'D1')
            ->assertJsonPath('data.rows.0.phone', '9876543210')
            ->assertJsonPath('data.rows.0.whatsapp_no', '9123456789')
            ->assertJsonPath('data.rows.0.start_date', '2026-12-01')
            ->assertJsonPath('data.rows.1.start_date', '2026-11-28');
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('line_id');
        $this->assertDatabaseCount('follow_up_hr_team_pvs', 1);
    }

    public function test_hr_team_pv_cards_sum_ranges_overlapping_actual_current_and_previous_months(): void
    {
        ['hr' => $hr, 'line' => $line, 'firstUser' => $first, 'secondUser' => $second] = $this->teamPvFixture();
        $third = DB::table('users')->insertGetId(['name' => 'Third', 'distributor_id' => 'D4', 'upline_id' => $hr->user_id]);
        FollowUpHrAssignment::create(['follow_up_hr_id' => $hr->id, 'user_id' => $third, 'passcode' => 'THIRD']);
        $this->actingAs($hr, 'follow_up_hr');
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00', 'Asia/Kolkata'));

        try {
            $this->post('/follow-up/hr/team-pv-list', ['line_id' => $line->id, 'rows' => [
                ['user_id' => $first, 'pv' => '100.00', 'start_date' => '2026-11-28', 'end_date' => '2026-12-02'],
                ['user_id' => $second, 'pv' => '25.00', 'start_date' => '2026-12-02', 'end_date' => '2027-01-01'],
                ['user_id' => $third, 'pv' => '10.00', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31'],
            ]])->assertRedirect();

            $this->get('/follow-up/hr/team-pv-list')->assertOk()
                ->assertSee('PV <strong>135.00</strong>', false)
                ->assertSee('Dec 2026 PV <strong>125.00</strong>', false)
                ->assertSee('Nov 2026 PV <strong>100.00</strong>', false);
            $filtered = $this->getJson('/follow-up/hr/team-pv-list?year=2026&month=10', [
                'X-Requested-With' => 'XMLHttpRequest',
            ])->assertOk()->json('html');
            $this->assertStringContainsString('Dec 2026 PV <strong>125.00</strong>', $filtered);
            $this->assertStringContainsString('Nov 2026 PV <strong>100.00</strong>', $filtered);

            $this->travelTo(Carbon::parse('2027-03-14 12:00:00', 'Asia/Kolkata'));
            $this->get('/follow-up/hr/team-pv-list')->assertOk()
                ->assertSee('Mar 2027 PV <strong>0.00</strong>', false)
                ->assertSee('Feb 2027 PV <strong>0.00</strong>', false);
        } finally {
            $this->travelBack();
        }
    }

    public function test_hr_team_pv_validates_dates_pv_members_and_active_line(): void
    {
        ['hr' => $hr, 'line' => $line, 'firstUser' => $first, 'outsideUser' => $outside] = $this->teamPvFixture();
        $this->actingAs($hr, 'follow_up_hr');
        $payload = ['line_id' => $line->id, 'rows' => [
            ['user_id' => $first, 'pv' => '100', 'start_date' => '2026-12-12', 'end_date' => '2026-12-01'],
        ]];
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('rows.0.end_date');
        $payload['rows'][0]['end_date'] = '2026-12-12';
        $payload['rows'][0]['pv'] = '-1';
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('rows.0.pv');
        $payload['rows'][0]['pv'] = '1.234';
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('rows.0.pv');
        $payload['rows'] = [
            ['user_id' => $first, 'pv' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-12'],
            ['user_id' => $first, 'pv' => 2, 'start_date' => '2026-12-02', 'end_date' => '2026-12-12'],
        ];
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('rows.0.user_id');
        $payload['rows'] = [['user_id' => $outside, 'pv' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-12']];
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('rows.0.user_id');
        $payload['rows'] = [];
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('rows');
        $line->update(['status' => 'Inactive']);
        $payload['rows'] = [['user_id' => $first, 'pv' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-12']];
        $this->postJson('/follow-up/hr/team-pv-list', $payload)->assertUnprocessable()->assertJsonValidationErrors('line_id');
        $this->assertDatabaseCount('follow_up_hr_team_pvs', 0);
    }

    public function test_hr_team_pv_updates_own_record_and_deleting_line_removes_its_pv(): void
    {
        ['hr' => $hr, 'otherHr' => $otherHr, 'line' => $line, 'firstUser' => $first, 'secondUser' => $second] = $this->teamPvFixture();
        $this->actingAs($hr, 'follow_up_hr');
        $this->post('/follow-up/hr/team-pv-list', ['line_id' => $line->id,
            'rows' => [['user_id' => $first, 'pv' => 100, 'start_date' => '2026-12-01', 'end_date' => '2026-12-12']]])->assertRedirect();
        $record = FollowUpHrTeamPv::firstOrFail();
        $this->put('/follow-up/hr/team-pv-list/'.$record->id,
            ['rows' => [['user_id' => $second, 'pv' => '40.25', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30']]])->assertRedirect();
        $this->assertSame('2026-11-01', $record->fresh()->members()->first()->start_date->format('Y-m-d'));
        $this->assertDatabaseCount('follow_up_hr_team_pv_members', 1);
        $this->assertDatabaseHas('follow_up_hr_team_pv_members', ['follow_up_hr_team_pv_id' => $record->id, 'user_id' => $second, 'pv' => '40.25']);
        $this->get('/follow-up/hr/team-pv-list?year=2026&month=11')->assertSee('40.25');
        $this->get('/follow-up/hr/team-pv-list?year=2026&month=12')->assertSee('No Team PV records found.');
        $this->actingAs($otherHr, 'follow_up_hr');
        $this->get('/follow-up/hr/team-pv-list')->assertDontSee('40.25');
        $this->getJson('/follow-up/hr/team-pv-list/'.$record->id)->assertNotFound();
        $this->putJson('/follow-up/hr/team-pv-list/'.$record->id,
            ['rows' => [['user_id' => $first, 'pv' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-12']]])->assertNotFound();
        $this->actingAs($hr, 'follow_up_hr');
        $this->delete('/follow-up/hr/line-settings/'.$line->id)->assertRedirect();
        $this->assertDatabaseCount('follow_up_hr_team_pvs', 0);
        $this->assertDatabaseCount('follow_up_hr_team_pv_members', 0);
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

    public function test_daily_generation_replaces_shared_passcode_and_manual_edit_still_works(): void
    {
        $this->loginAdmin();
        $userId = DB::table('users')->insertGetId(['name' => 'Priya', 'distributor_id' => 'D300']);
        $admin = FollowUpAdmin::create(['user_id' => $userId, 'passcode' => 'PERSONAL']);
        $this->putJson('/admin/follow-up/passcode', ['passcode' => 'MANUAL'])->assertOk();

        $this->assertSame(0, Artisan::call('follow-up:rotate-passcode'));
        $generated = FollowUpPasscode::where('key', 'shared')->firstOrFail()->passcode;
        $this->assertMatchesRegularExpression('/^[1-9][0-9]{5}$/', $generated);
        $this->assertSame('PERSONAL', $admin->fresh()->passcode);
        $this->get('/admin/follow-up/passcode')->assertOk()->assertSee($generated)->assertSee('4:00 AM IST');

        $this->putJson('/admin/follow-up/passcode', ['passcode' => 'OVERRIDE'])->assertOk();
        $this->assertSame('OVERRIDE', FollowUpPasscode::where('key', 'shared')->firstOrFail()->passcode);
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
