<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\MuxVideo;
use App\Services\MuxService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationVideoDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email');
            $table->string('password'); $table->unsignedBigInteger('role_id'); $table->timestamps();
        });
        Schema::create('mux_videos', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('status');
            $table->boolean('registration_only')->default(false);
            $table->string('mux_playback_id')->nullable(); $table->string('mux_asset_id')->nullable();
            $table->timestamps();
        });
        Schema::create('registration_video_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mux_video_id')->constrained('mux_videos')->restrictOnDelete();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('registration_video_settings');
        Schema::dropIfExists('mux_videos');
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

    private function video(array $attributes = []): MuxVideo
    {
        return MuxVideo::create(array_merge([
            'title' => 'Ready video', 'status' => 'ready',
            'registration_only' => true, 'mux_playback_id' => 'playback-1',
        ], $attributes));
    }

    public function test_primary_admin_can_delete_published_video_and_publish_another(): void
    {
        $this->signIn(1);
        $published = $this->video(['mux_asset_id' => 'asset-1']);
        $replacement = $this->video(['title' => 'Replacement']);
        DB::table('registration_video_settings')->insert(['id' => 1, 'mux_video_id' => $published->id]);
        $this->mock(MuxService::class)->shouldReceive('deleteAsset')->once()->with('asset-1');

        $this->delete("/admin/registration-app/video/{$published->id}")
            ->assertRedirect(route('admin.registration-app.index'));

        $this->assertDatabaseMissing('mux_videos', ['id' => $published->id]);
        $this->assertDatabaseMissing('registration_video_settings', ['id' => 1]);

        $this->post('/admin/registration-app/video/activate', ['video_id' => $replacement->id])
            ->assertRedirect();
        $this->assertDatabaseHas('registration_video_settings', ['id' => 1, 'mux_video_id' => $replacement->id]);
    }

    public function test_primary_admin_can_delete_unpublished_ready_video(): void
    {
        $this->signIn(1);
        $published = $this->video();
        $other = $this->video(['title' => 'Other']);
        DB::table('registration_video_settings')->insert(['id' => 1, 'mux_video_id' => $published->id]);

        $this->delete("/admin/registration-app/video/{$other->id}")->assertRedirect();

        $this->assertDatabaseMissing('mux_videos', ['id' => $other->id]);
        $this->assertDatabaseHas('registration_video_settings', ['id' => 1, 'mux_video_id' => $published->id]);
    }

    public function test_other_admin_cannot_delete_video_and_does_not_see_button(): void
    {
        $this->signIn(2);
        $video = $this->video();

        $this->delete("/admin/registration-app/video/{$video->id}")->assertForbidden();
        $this->assertDatabaseHas('mux_videos', ['id' => $video->id]);
        $this->assertStringNotContainsString('id="registration-video-delete"', view('admin.registration-app.video', [
            'registrationVideos' => collect([$video]), 'activeVideo' => null,
        ])->render());
    }

    public function test_only_ready_registration_videos_can_be_deleted(): void
    {
        $this->signIn(1);
        $regular = $this->video(['registration_only' => false]);
        $pending = $this->video(['status' => 'pending']);

        $this->delete("/admin/registration-app/video/{$regular->id}")->assertNotFound();
        $this->delete("/admin/registration-app/video/{$pending->id}")->assertNotFound();
        $this->assertDatabaseHas('mux_videos', ['id' => $regular->id]);
        $this->assertDatabaseHas('mux_videos', ['id' => $pending->id]);
    }
}
