<?php

namespace Tests\Feature;

use App\Models\LuckyDrawGame;
use App\Models\LuckyDrawParticipant;
use App\Models\LuckyDrawSchedule;
use App\Models\Admin;
use App\Models\User;
use App\Services\LuckyDrawFinalizer;
use App\Services\LuckyDrawWheel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LuckyDrawFinalizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('distributor_id')->nullable(); $table->timestamps();
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('password'); $table->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id(); $table->string('logo')->nullable(); $table->string('favicon')->nullable(); $table->timestamps();
        });
        \DB::table('site_settings')->insert(['logo' => '', 'favicon' => '']);
        Schema::create('notifications', function (Blueprint $table) {
            $table->id(); $table->boolean('is_read')->default(false); $table->timestamps();
        });
        Schema::create('lucky_draw_games', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->boolean('is_enabled')->default(true); $table->timestamps();
        });
        Schema::create('lucky_draw_schedules', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('game_id'); $table->date('draw_date'); $table->time('draw_time');
            $table->decimal('spin_speed_degrees_per_second', 6, 2)->default(73);
            $table->string('status')->default('pending'); $table->unsignedBigInteger('winner_participant_id')->nullable();
            $table->json('wheel_segments')->nullable(); $table->unsignedInteger('winning_segment_index')->nullable();
            $table->decimal('stop_angle_degrees', 8, 4)->nullable(); $table->timestamp('finalized_at')->nullable(); $table->timestamps();
        });
        Schema::create('lucky_draw_participants', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('schedule_id'); $table->unsignedBigInteger('user_id');
            $table->string('file_path'); $table->string('original_filename'); $table->string('status');
            $table->foreignId('reviewed_by')->nullable()->constrained('admins'); $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
            $table->unique(['schedule_id', 'user_id']);
        });
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Schema::dropIfExists('lucky_draw_participants'); Schema::dropIfExists('lucky_draw_schedules');
        Schema::dropIfExists('lucky_draw_games'); Schema::dropIfExists('notifications'); Schema::dropIfExists('site_settings');
        Schema::dropIfExists('admins'); Schema::dropIfExists('users');
        parent::tearDown();
    }

    public function test_due_draw_uses_only_approved_entries_and_keeps_its_result(): void
    {
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        foreach (['approved', 'rejected', 'approved'] as $index => $status) {
            $userId = \DB::table('users')->insertGetId(['name' => 'User '.$index, 'distributor_id' => 'D'.$index]);
            LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId, 'file_path' => 'proof.png', 'original_filename' => 'proof.png', 'status' => $status]);
        }
        $finalizer = app(LuckyDrawFinalizer::class);
        $drawTime = CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata');
        $at = $drawTime->addMinute();
        $result = $finalizer->finalize($draw->id, $at);
        $this->assertSame('completed', $result->status);
        $this->assertSame([1, 3], array_column($result->wheel_segments, 'participant_id'));
        $expectedAngle = app(LuckyDrawWheel::class)->angleAt($draw, $drawTime);
        $expectedIndex = app(LuckyDrawWheel::class)->indexAtArrow($expectedAngle, 2);
        $this->assertSame($expectedIndex, $result->winning_segment_index);
        $this->assertSame($result->wheel_segments[$result->winning_segment_index]['participant_id'], $result->winner_participant_id);
        $this->assertEqualsWithDelta($expectedAngle, $result->stop_angle_degrees, 0.001);
        $again = $finalizer->finalize($draw->id, $at->addMinute());
        $this->assertSame($result->winner_participant_id, $again->winner_participant_id);
        $this->assertSame($result->wheel_segments, $again->wheel_segments);
    }

    public function test_due_draw_without_approved_entries_closes_without_winner(): void
    {
        $game = LuckyDrawGame::create(['name' => '300 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $result = app(LuckyDrawFinalizer::class)->finalize($draw->id, CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata'));
        $this->assertSame('closed_no_winner', $result->status);
        $this->assertSame([], $result->wheel_segments);
        $this->assertNull($result->winner_participant_id);
        $this->assertNull($result->winning_segment_index);
    }

    public function test_draw_before_scheduled_time_does_not_finalize(): void
    {
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $result = app(LuckyDrawFinalizer::class)->finalize($draw->id, CarbonImmutable::parse('2026-12-10 09:59:59', 'Asia/Kolkata'));
        $this->assertSame('pending', $result->status);
        $this->assertNull($result->finalized_at);
    }

    public function test_date_lookup_returns_404_when_no_draws_exist(): void
    {
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant', 'distributor_id' => 'D100']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $this->getJson('/api/lucky-draws?date=2026-12-10')
            ->assertNotFound()->assertJsonPath('status', false)->assertJsonPath('message', 'No lucky draws')
            ->assertJsonPath('date', '2026-12-10')->assertJsonCount(0, 'data');
    }

    public function test_next_date_returns_today_then_next_future_date_after_todays_draw_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 09:59:59', 'Asia/Kolkata'));
        $userId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-04', 'draw_time' => '10:00']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-05', 'draw_time' => '10:00']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-08', 'draw_time' => '10:00']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-07', 'draw_time' => '10:00']);

        $this->getJson('/api/lucky-draws/next-date?game_id='.$game->id)
            ->assertOk()->assertJsonPath('status', true)->assertJsonPath('data.date', '2026-12-05');
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 10:00:00', 'Asia/Kolkata'));
        $this->getJson('/api/lucky-draws/next-date?game_id='.$game->id)
            ->assertOk()->assertJsonPath('data.date', '2026-12-07');
    }

    public function test_next_date_returns_404_for_no_upcoming_draw_or_disabled_game(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 09:00:00', 'Asia/Kolkata'));
        $userId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-04', 'draw_time' => '10:00']);

        $this->getJson('/api/lucky-draws/next-date?game_id='.$game->id)
            ->assertNotFound()->assertJsonPath('status', false)->assertJsonPath('message', 'No upcoming lucky draws');
        $this->getJson('/api/lucky-draws/next-date?game_id=999')->assertNotFound();
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-07', 'draw_time' => '10:00']);
        $game->update(['is_enabled' => false]);
        $this->getJson('/api/lucky-draws/next-date?game_id='.$game->id)->assertNotFound();
    }

    public function test_next_date_validates_game_id_and_ignores_completed_future_draws(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 09:00:00', 'Asia/Kolkata'));
        $userId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $completed = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-06', 'draw_time' => '10:00']);
        $completed->status = 'completed';
        $completed->save();
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-07', 'draw_time' => '10:00']);

        $this->getJson('/api/lucky-draws/next-date')->assertUnprocessable()->assertJsonValidationErrors('game_id');
        $this->getJson('/api/lucky-draws/next-date?game_id=abc')->assertUnprocessable()->assertJsonValidationErrors('game_id');
        $this->getJson('/api/lucky-draws/next-date?game_id='.$game->id)
            ->assertOk()->assertJsonPath('data.date', '2026-12-07');
    }

    public function test_winners_history_api_returns_all_games_newest_first_with_month_and_date_filters(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 09:00:00', 'Asia/Kolkata'));
        $viewerId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($viewerId));
        $game200 = LuckyDrawGame::create(['name' => '200 PV Club']);
        $game300 = LuckyDrawGame::create(['name' => '300 PV Club']);
        $drawIds = [];
        foreach ([
            [$game200->id, '2026-12-03', '10:00', 'First Winner', 'D100'],
            [$game300->id, '2026-12-05', '14:00', 'Second Winner', 'D300'],
            [$game200->id, '2026-11-20', '11:00', 'November Winner', 'D200'],
        ] as [$gameId, $date, $time, $name, $distributorId]) {
            $draw = LuckyDrawSchedule::create(['game_id' => $gameId, 'draw_date' => $date, 'draw_time' => $time]);
            $winnerId = \DB::table('users')->insertGetId(['name' => $name, 'distributor_id' => $distributorId]);
            $winner = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $winnerId,
                'file_path' => 'private-proof.png', 'original_filename' => 'proof.png', 'status' => 'approved']);
            $draw->status = 'completed';
            $draw->winner_participant_id = $winner->id;
            $draw->save();
            $drawIds[$name] = $draw->id;
        }
        LuckyDrawSchedule::create(['game_id' => $game200->id, 'draw_date' => '2026-12-06', 'draw_time' => '10:00']);
        $noWinner = LuckyDrawSchedule::create(['game_id' => $game300->id, 'draw_date' => '2026-12-04', 'draw_time' => '10:00']);
        $noWinner->status = 'closed_no_winner';
        $noWinner->save();

        $this->getJson('/api/lucky-draws/winners-history')->assertOk()
            ->assertJsonPath('status', true)->assertJsonPath('month', '2026-12')
            ->assertJsonPath('timezone', 'Asia/Kolkata')->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $drawIds['Second Winner'])
            ->assertJsonPath('data.0.game_name', '300 PV Club')
            ->assertJsonPath('data.0.display_draw_at', '05 Dec 2026 02:00 pm')
            ->assertJsonPath('data.0.winner.name', 'Second Winner')
            ->assertJsonPath('data.0.winner.distributor_id', 'D300')
            ->assertJsonPath('data.1.id', $drawIds['First Winner'])
            ->assertJsonMissingPath('data.0.winner.file_path');
        $this->getJson('/api/lucky-draws/winners-history?month=2026-12&date=2026-12-03')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.winner.name', 'First Winner');
        $this->getJson('/api/lucky-draws/winners-history?month=2026-12&game_id='.$game200->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.winner.name', 'First Winner');
        $this->getJson('/api/lucky-draws/winners-history?month=2026-12&date=2026-12-03&game_id='.$game300->id)
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/lucky-draws/winners-history?month=2026-11')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.winner.name', 'November Winner');
    }

    public function test_winners_history_api_handles_empty_and_invalid_filters(): void
    {
        $viewerId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($viewerId));
        $this->getJson('/api/lucky-draws/winners-history?month=2026-10')
            ->assertOk()->assertJsonPath('status', true)->assertJsonCount(0, 'data');
        $this->getJson('/api/lucky-draws/winners-history?month=bad')
            ->assertUnprocessable()->assertJsonValidationErrors('month');
        $this->getJson('/api/lucky-draws/winners-history?game_id=bad')
            ->assertUnprocessable()->assertJsonValidationErrors('game_id');
        $this->getJson('/api/lucky-draws/winners-history?month=2026-12&date=2026-11-20')
            ->assertUnprocessable()->assertJsonValidationErrors('date');
    }

    public function test_winners_history_api_requires_authentication(): void
    {
        $this->getJson('/api/lucky-draws/winners-history')->assertUnauthorized()->assertJsonPath('message', 'Token missing');
    }

    public function test_date_lookup_returns_404_when_selected_game_has_no_draw(): void
    {
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant', 'distributor_id' => 'D100']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);

        $this->getJson('/api/lucky-draws?date=2026-12-10&game_id=999')
            ->assertNotFound()->assertJsonPath('message', 'No lucky draws')->assertJsonCount(0, 'data');
    }

    public function test_date_lookup_displays_completed_status_only_in_list_response(): void
    {
        $userId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $completed = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $completed->status = 'completed';
        $completed->save();
        $pending = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-11', 'draw_time' => '10:00']);

        $this->getJson('/api/lucky-draws?date=2026-12-10&game_id='.$game->id)
            ->assertOk()->assertJsonPath('status', true)
            ->assertJsonPath('data.0.id', $completed->id)
            ->assertJsonPath('data.0.status', 'Lucky Draw Completed');
        $this->getJson('/api/lucky-draws?date=2026-12-11&game_id='.$game->id)
            ->assertOk()->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.status', 'Lucky Draw Not started');
        $this->getJson('/api/lucky-draws/'.$completed->id)
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->getJson('/api/lucky-draws/'.$pending->id)
            ->assertOk()->assertJsonPath('data.status', 'pending');
    }

    public function test_entry_uses_authenticated_user_and_rejects_second_entry(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Kolkata'));
        Storage::fake('local');
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant', 'distributor_id' => 'D100']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);

        $this->postJson('/api/lucky-draws/'.$draw->id.'/entries', ['file' => UploadedFile::fake()->image('proof.png'), 'user_id' => 999])
            ->assertCreated()->assertJsonPath('data.user_id', $userId)->assertJsonPath('data.approval_status', 'pending');
        $entry = LuckyDrawParticipant::firstOrFail();
        Storage::disk('local')->assertExists($entry->file_path);
        $this->postJson('/api/lucky-draws/'.$draw->id.'/entries', ['file' => UploadedFile::fake()->image('again.png')])
            ->assertUnprocessable()->assertJsonValidationErrors('draw');
        $this->assertSame(1, LuckyDrawParticipant::count());
    }

    public function test_entry_at_draw_time_is_rejected(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata'));
        Storage::fake('local');
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant', 'distributor_id' => 'D100']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);

        $this->postJson('/api/lucky-draws/'.$draw->id.'/entries', ['file' => UploadedFile::fake()->image('proof.png')])
            ->assertUnprocessable()->assertJsonValidationErrors('draw');
        $this->assertSame(0, LuckyDrawParticipant::count());
    }

    public function test_admin_can_approve_pending_entry_before_draw_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:59:59', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        $entry = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId, 'file_path' => 'proof.png', 'original_filename' => 'proof.png', 'status' => 'pending']);

        $this->patchJson('/admin/lucky-draw/'.$draw->id.'/participants/'.$entry->id, ['status' => 'approved'])
            ->assertOk();
        $this->assertSame('approved', $entry->fresh()->status);
        $this->assertSame($adminId, $entry->fresh()->reviewed_by);
        $this->assertNotNull($entry->fresh()->reviewed_at);
    }

    public function test_admin_cannot_approve_entry_at_draw_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        $entry = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId, 'file_path' => 'proof.png', 'original_filename' => 'proof.png', 'status' => 'pending']);

        $this->patchJson('/admin/lucky-draw/'.$draw->id.'/participants/'.$entry->id, ['status' => 'approved'])
            ->assertUnprocessable();
        $this->assertSame('pending', $entry->fresh()->status);
    }

    public function test_wheel_api_returns_saved_winner_and_stop_angle(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata'));
        $userId = \DB::table('users')->insertGetId(['name' => 'Winner', 'distributor_id' => 'D100']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId, 'file_path' => 'proof.png', 'original_filename' => 'proof.png', 'status' => 'approved']);

        $expectedAngle = app(LuckyDrawWheel::class)->angleAt($draw, $draw->scheduledAt());
        $this->getJson('/api/lucky-draws/'.$draw->id.'/wheel')->assertOk()
            ->assertJsonPath('data.status', 'Lucky Draw Completed')->assertJsonPath('data.winner.user_id', $userId)
            ->assertJsonPath('data.winning_segment_index', 0)->assertJsonPath('data.stop_angle_degrees', $expectedAngle)
            ->assertJsonCount(1, 'data.segments');
    }

    public function test_wheel_api_keeps_no_winner_status_when_draw_has_no_approved_users(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Kolkata'));
        $userId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);

        $this->getJson('/api/lucky-draws/'.$draw->id.'/wheel')->assertOk()
            ->assertJsonPath('data.status', 'closed_no_winner')
            ->assertJsonPath('data.winner', null);
    }

    public function test_pending_wheel_returns_current_angle_and_only_approved_users(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Kolkata'));
        $viewerId = \DB::table('users')->insertGetId(['name' => 'Viewer']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($viewerId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        foreach (['approved', 'pending', 'rejected'] as $index => $status) {
            $userId = \DB::table('users')->insertGetId(['name' => 'User '.$index]);
            LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId, 'file_path' => 'proof.png', 'original_filename' => 'proof.png', 'status' => $status]);
        }

        $expectedAngle = app(LuckyDrawWheel::class)->angleAt($draw, CarbonImmutable::now('Asia/Kolkata'));
        $this->getJson('/api/lucky-draws/'.$draw->id.'/wheel')->assertOk()
            ->assertJsonPath('data.status', 'Lucky Draw Not started')->assertJsonPath('data.current_angle_degrees', $expectedAngle)
            ->assertJsonPath('data.rotation_speed_degrees_per_second', 73)
            ->assertJsonPath('data.server_now', '2026-12-10T09:00:00.000+05:30')
            ->assertJsonPath('data.segments.0.participant_id', 1)->assertJsonCount(1, 'data.segments')
            ->assertJsonPath('data.winner', null);

        LuckyDrawParticipant::findOrFail(2)->update(['status' => 'approved']);
        $this->getJson('/api/lucky-draws/'.$draw->id.'/wheel')->assertOk()
            ->assertJsonPath('data.segments.1.participant_id', 2)->assertJsonCount(2, 'data.segments');
    }

    public function test_wheel_angle_advances_consistently_and_arrow_mapping_handles_sector_edges(): void
    {
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $wheel = app(LuckyDrawWheel::class);
        $start = CarbonImmutable::instance($draw->created_at);
        $first = $wheel->angleAt($draw, $start);
        $second = $wheel->angleAt($draw, $start->addSecond());
        $this->assertEqualsWithDelta(fmod($first + 73, 360), $second, 0.001);
        $this->assertSame(0, $wheel->indexAtArrow(44.9, 4));
        $this->assertSame(3, $wheel->indexAtArrow(45.1, 4));
        $this->assertSame(null, $wheel->indexAtArrow(0, 0));
    }

    public function test_admin_cannot_create_second_draw_for_same_game_and_date(): void
    {
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);

        $this->postJson('/admin/lucky-draw', ['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '14:00', 'spin_speed_degrees_per_second' => 73])
            ->assertUnprocessable()->assertJsonValidationErrors('draw_date');
        $this->assertSame(1, LuckyDrawSchedule::count());
        $this->postJson('/admin/lucky-draw', ['game_id' => $game->id, 'draw_date' => '2026-12-11', 'draw_time' => '14:00', 'spin_speed_degrees_per_second' => 73])
            ->assertCreated();
        $this->assertSame(2, LuckyDrawSchedule::count());
        $otherGame = LuckyDrawGame::create(['name' => '300 PV Club']);
        $this->postJson('/admin/lucky-draw', ['game_id' => $otherGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '14:00', 'spin_speed_degrees_per_second' => 73])
            ->assertCreated();
        $this->assertSame(3, LuckyDrawSchedule::count());
    }

    public function test_admin_can_edit_time_of_legacy_duplicate_without_changing_game_or_date(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $second = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '14:00']);

        $this->putJson('/admin/lucky-draw/'.$second->id, ['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '16:00', 'spin_speed_degrees_per_second' => 73])
            ->assertOk();
        $this->assertSame('16:00', substr($second->fresh()->draw_time, 0, 5));
    }

    public function test_admin_deletes_completed_draw_and_participants_without_removing_shared_file(): void
    {
        Storage::fake('local');
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $completed = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $other = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '14:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        Storage::disk('local')->put('lucky-draw/shared.png', 'shared');
        Storage::disk('local')->put('lucky-draw/unique.png', 'unique');
        $winner = LuckyDrawParticipant::create(['schedule_id' => $completed->id, 'user_id' => $userId, 'file_path' => 'lucky-draw/shared.png', 'original_filename' => 'shared.png', 'status' => 'approved']);
        $otherUserId = \DB::table('users')->insertGetId(['name' => 'Other']);
        LuckyDrawParticipant::create(['schedule_id' => $completed->id, 'user_id' => $otherUserId, 'file_path' => 'lucky-draw/unique.png', 'original_filename' => 'unique.png', 'status' => 'pending']);
        LuckyDrawParticipant::create(['schedule_id' => $other->id, 'user_id' => $userId, 'file_path' => 'lucky-draw/shared.png', 'original_filename' => 'shared.png', 'status' => 'pending']);
        $completed->winner_participant_id = $winner->id;
        $completed->status = 'completed';
        $completed->save();

        $this->deleteJson('/admin/lucky-draw/'.$completed->id)->assertOk();
        $this->assertDatabaseMissing('lucky_draw_schedules', ['id' => $completed->id]);
        $this->assertDatabaseMissing('lucky_draw_participants', ['schedule_id' => $completed->id]);
        $this->assertDatabaseHas('lucky_draw_participants', ['schedule_id' => $other->id, 'user_id' => $userId]);
        Storage::disk('local')->assertExists('lucky-draw/shared.png');
        Storage::disk('local')->assertMissing('lucky-draw/unique.png');
    }

    public function test_admin_list_shows_delete_button_for_every_draw_status(): void
    {
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $pending = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2034-12-10', 'draw_time' => '10:00']);
        $completed = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $completed->status = 'completed';
        $completed->save();
        $withoutWinner = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-11', 'draw_time' => '10:00']);
        $withoutWinner->status = 'closed_no_winner';
        $withoutWinner->save();

        $response = $this->getJson('/admin/lucky-draw?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        foreach ([$pending->id, $completed->id, $withoutWinner->id] as $id) {
            $this->assertStringContainsString('class="btn-delete lucky-schedule-delete" type="button" data-id="'.$id.'"',
                collect($response->json('data'))->firstWhere('id', $id)['action']);
        }
    }

    public function test_admin_deletes_pending_draw_with_participant(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId, 'file_path' => 'missing.png', 'original_filename' => 'missing.png', 'status' => 'pending']);

        $this->deleteJson('/admin/lucky-draw/'.$draw->id)->assertOk();
        $this->assertDatabaseMissing('lucky_draw_schedules', ['id' => $draw->id]);
        $this->assertDatabaseMissing('lucky_draw_participants', ['schedule_id' => $draw->id]);
    }

    public function test_admin_deletes_participant_and_preserves_shared_upload(): void
    {
        Storage::fake('local');
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $other = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-11', 'draw_time' => '10:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        Storage::disk('local')->put('lucky-draw/shared.png', 'shared');
        Storage::disk('local')->put('lucky-draw/unique.png', 'unique');
        $shared = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId,
            'file_path' => 'lucky-draw/shared.png', 'original_filename' => 'shared.png', 'status' => 'approved']);
        $otherUserId = \DB::table('users')->insertGetId(['name' => 'Other']);
        $unique = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $otherUserId,
            'file_path' => 'lucky-draw/unique.png', 'original_filename' => 'unique.png', 'status' => 'pending']);
        LuckyDrawParticipant::create(['schedule_id' => $other->id, 'user_id' => $userId,
            'file_path' => 'lucky-draw/shared.png', 'original_filename' => 'shared.png', 'status' => 'pending']);

        $this->deleteJson('/admin/lucky-draw/'.$draw->id.'/participants/'.$shared->id)->assertOk();
        $this->assertDatabaseMissing('lucky_draw_participants', ['id' => $shared->id]);
        Storage::disk('local')->assertExists('lucky-draw/shared.png');
        $this->deleteJson('/admin/lucky-draw/'.$draw->id.'/participants/'.$unique->id)->assertOk();
        $this->assertDatabaseMissing('lucky_draw_participants', ['id' => $unique->id]);
        Storage::disk('local')->assertMissing('lucky-draw/unique.png');
        $this->assertDatabaseHas('lucky_draw_participants', ['schedule_id' => $other->id, 'user_id' => $userId]);
    }

    public function test_completed_draw_shows_winner_details_and_blocks_winner_deletion(): void
    {
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Winner', 'distributor_id' => 'D100']);
        $winner = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId,
            'file_path' => 'lucky-draw/winner.png', 'original_filename' => 'winner.png', 'status' => 'approved']);
        $draw->status = 'completed';
        $draw->winner_participant_id = $winner->id;
        $draw->save();

        $this->get('/admin/lucky-draw/'.$draw->id.'/participants')->assertOk()
            ->assertSee('Winner Details')->assertSee('D100')->assertSee('View uploaded file')->assertSee('Download uploaded file');
        $rows = $this->getJson('/admin/lucky-draw/'.$draw->id.'/participants?draw=1&start=0&length=10',
            ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertStringNotContainsString('participant-delete', $rows->json('data.0.action'));
        $this->deleteJson('/admin/lucky-draw/'.$draw->id.'/participants/'.$winner->id)
            ->assertUnprocessable()->assertJsonValidationErrors('participant');
        $this->assertDatabaseHas('lucky_draw_participants', ['id' => $winner->id]);
        $this->assertSame($winner->id, $draw->fresh()->winner_participant_id);
    }

    public function test_participant_list_shows_delete_action_and_no_winner_result(): void
    {
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        $participant = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId,
            'file_path' => 'lucky-draw/proof.png', 'original_filename' => 'proof.png', 'status' => 'rejected']);
        $draw->status = 'closed_no_winner';
        $draw->save();

        $this->get('/admin/lucky-draw/'.$draw->id.'/participants')->assertOk()->assertSee('No winner');
        $response = $this->getJson('/admin/lucky-draw/'.$draw->id.'/participants?draw=1&start=0&length=10',
            ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertStringContainsString('participant-delete', $response->json('data.0.action'));
        $this->deleteJson('/admin/lucky-draw/999/participants/'.$participant->id)->assertNotFound();
        $this->assertDatabaseHas('lucky_draw_participants', ['id' => $participant->id]);
    }

    public function test_winners_history_filters_by_month_and_exact_draw_date(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 09:00:00', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game200 = LuckyDrawGame::create(['name' => '200 PV Club']);
        $game300 = LuckyDrawGame::create(['name' => '300 PV Club']);

        foreach ([
            [$game200->id, '2026-12-03', '10:00', 'First Winner', 'D100'],
            [$game300->id, '2026-12-05', '14:00', 'Second Winner', 'D300'],
            [$game200->id, '2026-11-20', '11:00', 'November Winner', 'D200'],
        ] as [$gameId, $date, $time, $name, $distributorId]) {
            $draw = LuckyDrawSchedule::create(['game_id' => $gameId, 'draw_date' => $date, 'draw_time' => $time]);
            $userId = \DB::table('users')->insertGetId(['name' => $name, 'distributor_id' => $distributorId]);
            $winner = LuckyDrawParticipant::create(['schedule_id' => $draw->id, 'user_id' => $userId,
                'file_path' => 'lucky-draw/'.$draw->id.'/proof.png', 'original_filename' => 'proof.png', 'status' => 'approved']);
            $draw->status = 'completed';
            $draw->winner_participant_id = $winner->id;
            $draw->save();
        }
        $pending = LuckyDrawSchedule::create(['game_id' => $game200->id, 'draw_date' => '2026-12-06', 'draw_time' => '10:00']);
        $noWinner = LuckyDrawSchedule::create(['game_id' => $game300->id, 'draw_date' => '2026-12-04', 'draw_time' => '10:00']);
        $noWinner->status = 'closed_no_winner';
        $noWinner->save();
        $completedWithoutWinner = LuckyDrawSchedule::create(['game_id' => $game200->id, 'draw_date' => '2026-12-02', 'draw_time' => '10:00']);
        $completedWithoutWinner->status = 'completed';
        $completedWithoutWinner->save();

        $this->get('/admin/lucky-draw/winners-history')->assertOk()
            ->assertSee('Winners History')->assertSee('winnerMonth')->assertSee('winnerDate')
            ->assertSee('winnerGame')->assertSee('200 PV Club')->assertSee('300 PV Club');
        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $december = $this->getJson('/admin/lucky-draw/winners-history?draw=1&start=0&length=10&month=2026-12', $headers)->assertOk();
        $december->assertJsonPath('recordsFiltered', 2)
            ->assertJsonPath('data.0.winner_name', 'Second Winner')
            ->assertJsonPath('data.0.game_name', '300 PV Club')
            ->assertJsonPath('data.0.distributor_id', 'D300')
            ->assertJsonPath('data.1.winner_name', 'First Winner');
        $this->getJson('/admin/lucky-draw/winners-history?draw=5&start=0&length=10', $headers)
            ->assertOk()->assertJsonPath('recordsFiltered', 2);
        $this->assertStringContainsString('/participants/', $december->json('data.0.uploaded_file'));
        $this->assertStringContainsString('/participants', $december->json('data.0.action'));
        $this->getJson('/admin/lucky-draw/winners-history?draw=2&start=0&length=10&month=2026-12&date=2026-12-03', $headers)
            ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.winner_name', 'First Winner');
        $this->getJson('/admin/lucky-draw/winners-history?draw=6&start=0&length=10&month=2026-12&game_id='.$game300->id, $headers)
            ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.winner_name', 'Second Winner');
        $this->getJson('/admin/lucky-draw/winners-history?draw=7&start=0&length=10&month=2026-12&date=2026-12-03&game_id='.$game300->id, $headers)
            ->assertOk()->assertJsonPath('recordsFiltered', 0);
        $this->getJson('/admin/lucky-draw/winners-history?draw=8&start=0&length=10&game_id=bad', $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('game_id');
        $this->getJson('/admin/lucky-draw/winners-history?draw=3&start=0&length=10&month=2026-11', $headers)
            ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.winner_name', 'November Winner');
        $this->getJson('/admin/lucky-draw/winners-history?draw=4&start=0&length=10&month=2026-12&date=2026-11-20', $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_draw_detail_returns_display_date_and_time_left(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2034-12-27 00:00:00', 'Asia/Kolkata'));
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $draw = LuckyDrawSchedule::create(['game_id' => $game->id, 'draw_date' => '2034-12-27', 'draw_time' => '00:30']);

        $this->getJson('/api/lucky-draws/'.$draw->id)->assertOk()
            ->assertJsonPath('data.display_draw_at', '27 Dec 2034 12:30 am')
            ->assertJsonPath('data.time_left_seconds', 1800)
            ->assertJsonPath('data.time_left', '00h 30m 00s')
            ->assertJsonPath('data.draw_at', '2034-12-27T00:30:00+05:30');
    }

    public function test_admin_configured_speed_controls_wheel_rotation_and_api(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $this->postJson('/admin/lucky-draw', ['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00', 'spin_speed_degrees_per_second' => 120])
            ->assertCreated();
        $draw = LuckyDrawSchedule::firstOrFail();
        $wheel = app(LuckyDrawWheel::class);
        $start = CarbonImmutable::instance($draw->created_at);
        $this->assertEqualsWithDelta(fmod($wheel->angleAt($draw, $start) + 120, 360), $wheel->angleAt($draw, $start->addSecond()), 0.001);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail(\DB::table('users')->insertGetId(['name' => 'Viewer'])));
        $this->getJson('/api/lucky-draws/'.$draw->id.'/wheel')->assertOk()
            ->assertJsonPath('data.rotation_speed_degrees_per_second', 120)
            ->assertJsonPath('data.draw_at', '10 Dec 2026 10:00 am');

        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $this->putJson('/admin/lucky-draw/'.$draw->id, ['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00', 'spin_speed_degrees_per_second' => 180])
            ->assertOk();
        $this->assertSame('180.00', $draw->fresh()->spin_speed_degrees_per_second);
        $this->getJson('/api/lucky-draws/'.$draw->id.'/wheel')->assertOk()
            ->assertJsonPath('data.rotation_speed_degrees_per_second', 180);
    }

    public function test_admin_rejects_invalid_wheel_speed(): void
    {
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $game = LuckyDrawGame::create(['name' => '200 PV Club']);
        $this->postJson('/admin/lucky-draw', ['game_id' => $game->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00', 'spin_speed_degrees_per_second' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('spin_speed_degrees_per_second');
        $this->assertSame(0, LuckyDrawSchedule::count());
    }

    public function test_upload_joins_only_selected_draw(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Kolkata'));
        Storage::fake('local');
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant', 'distributor_id' => 'D100']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $firstGame = LuckyDrawGame::create(['name' => '200 PV Club']);
        $secondGame = LuckyDrawGame::create(['name' => '300 PV Club']);
        $target = LuckyDrawSchedule::create(['game_id' => $firstGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $other = LuckyDrawSchedule::create(['game_id' => $secondGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '11:00']);
        $ended = LuckyDrawSchedule::create(['game_id' => $secondGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '08:00']);
        $nextDay = LuckyDrawSchedule::create(['game_id' => $firstGame->id, 'draw_date' => '2026-12-11', 'draw_time' => '10:00']);

        $this->postJson('/api/lucky-draws/'.$target->id.'/entries', ['file' => UploadedFile::fake()->image('proof.png')])
            ->assertCreated()->assertJsonPath('data.schedule_id', $target->id);
        $entries = LuckyDrawParticipant::orderBy('schedule_id')->get();
        $this->assertSame([$target->id], $entries->pluck('schedule_id')->all());
        $this->assertSame('pending', $entries[0]->status);
        Storage::disk('local')->assertExists($entries[0]->file_path);
        $this->assertFalse($entries->contains('schedule_id', $other->id));
        $this->assertFalse($entries->contains('schedule_id', $ended->id));
        $this->assertFalse($entries->contains('schedule_id', $nextDay->id));
    }

    public function test_upload_preserves_separate_entry_in_other_draw(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Kolkata'));
        Storage::fake('local');
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        $this->withoutMiddleware(\App\Http\Middleware\ApiAuth::class)->actingAs(User::findOrFail($userId));
        $firstGame = LuckyDrawGame::create(['name' => '200 PV Club']);
        $secondGame = LuckyDrawGame::create(['name' => '300 PV Club']);
        $target = LuckyDrawSchedule::create(['game_id' => $firstGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $other = LuckyDrawSchedule::create(['game_id' => $secondGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '11:00']);
        $existing = LuckyDrawParticipant::create(['schedule_id' => $other->id, 'user_id' => $userId,
            'file_path' => 'old-proof.png', 'original_filename' => 'old-proof.png', 'status' => 'approved']);

        $this->postJson('/api/lucky-draws/'.$target->id.'/entries', ['file' => UploadedFile::fake()->image('new-proof.png')])->assertCreated();
        $this->assertSame(2, LuckyDrawParticipant::count());
        $this->assertSame('approved', $existing->fresh()->status);
        $this->assertSame('old-proof.png', $existing->fresh()->file_path);
        $this->assertNotSame($existing->file_path, $target->participants()->firstOrFail()->file_path);
    }

    public function test_new_admin_draw_does_not_inherit_same_date_submission(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Kolkata'));
        $adminId = \DB::table('admins')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
        $this->actingAs(Admin::findOrFail($adminId), 'admin');
        $firstGame = LuckyDrawGame::create(['name' => '200 PV Club']);
        $secondGame = LuckyDrawGame::create(['name' => '300 PV Club']);
        $old = LuckyDrawSchedule::create(['game_id' => $firstGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '08:00']);
        $old->status = 'completed'; $old->save();
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        LuckyDrawParticipant::create(['schedule_id' => $old->id, 'user_id' => $userId,
            'file_path' => 'original-proof.png', 'original_filename' => 'original-proof.png', 'status' => 'approved']);

        $this->postJson('/admin/lucky-draw', ['game_id' => $secondGame->id, 'draw_date' => '2026-12-10',
            'draw_time' => '11:00', 'spin_speed_degrees_per_second' => 73])->assertCreated();
        $new = LuckyDrawSchedule::where('game_id', $secondGame->id)->firstOrFail();
        $this->assertSame(0, $new->participants()->count());
        $this->assertSame('approved', $old->participants()->firstOrFail()->status);
    }

    public function test_cleanup_migration_removes_copied_pending_entries_only(): void
    {
        $firstGame = LuckyDrawGame::create(['name' => '200 PV Club']);
        $secondGame = LuckyDrawGame::create(['name' => '300 PV Club']);
        $source = LuckyDrawSchedule::create(['game_id' => $firstGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '10:00']);
        $open = LuckyDrawSchedule::create(['game_id' => $secondGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '11:00']);
        $ended = LuckyDrawSchedule::create(['game_id' => $secondGame->id, 'draw_date' => '2026-12-10', 'draw_time' => '08:00']);
        $ended->status = 'completed';
        $ended->save();
        $userId = \DB::table('users')->insertGetId(['name' => 'Applicant']);
        $otherUserId = \DB::table('users')->insertGetId(['name' => 'Other']);
        $sourcePath = 'lucky-draw/'.$source->id.'/proof.png';
        LuckyDrawParticipant::create(['schedule_id' => $source->id, 'user_id' => $userId,
            'file_path' => $sourcePath, 'original_filename' => 'proof.png', 'status' => 'approved']);
        LuckyDrawParticipant::create(['schedule_id' => $open->id, 'user_id' => $userId,
            'file_path' => $sourcePath, 'original_filename' => 'proof.png', 'status' => 'approved']);
        LuckyDrawParticipant::create(['schedule_id' => $open->id, 'user_id' => $otherUserId,
            'file_path' => 'lucky-draw/'.$open->id.'/own.png', 'original_filename' => 'own.png', 'status' => 'pending']);
        LuckyDrawParticipant::create(['schedule_id' => $ended->id, 'user_id' => $userId,
            'file_path' => $sourcePath, 'original_filename' => 'proof.png', 'status' => 'approved']);

        $migration = require base_path('database/migrations/2026_12_05_000000_remove_copied_lucky_draw_entries.php');
        $migration->up();
        $migration->up();

        $this->assertSame(1, $source->participants()->count());
        $this->assertSame([$otherUserId], $open->participants()->pluck('user_id')->all());
        $this->assertSame(1, $ended->participants()->count());
        $this->assertSame(3, LuckyDrawParticipant::count());
    }
}
