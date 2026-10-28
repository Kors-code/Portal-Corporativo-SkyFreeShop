<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'testing');
        config(['session.driver' => 'array', 'cache.default' => 'array', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('role'); $table->string('profile_photo_path')->nullable(); $table->timestamps();
        });
        Storage::fake('local');
    }

    public function test_upload_requires_authentication_and_accepts_only_a_valid_image(): void
    {
        $this->postJson('/perfil/foto')->assertUnauthorized();
        $user = User::create(['name' => 'Test', 'email' => 'test@example.test', 'role' => 'seller']);
        $this->actingAs($user)->postJson('/perfil/foto', ['photo' => UploadedFile::fake()->create('bad.svg', 5, 'image/svg+xml')])->assertUnprocessable();
        $this->postJson('/perfil/foto', ['photo' => UploadedFile::fake()->image('too-big.jpg')->size(3073)])->assertUnprocessable();
    }

    public function test_legacy_profile_links_redirect_to_the_canonical_authenticated_route(): void
    {
        $this->get('/panel/perfil')->assertRedirect('/login');
        $this->assertSame('/panel/perfil', route('perfil', [], false));
        $user = User::create(['name' => 'Test', 'email' => 'test@example.test', 'role' => 'administrativo']);
        $this->actingAs($user)->get('/perfil')->assertRedirect('/panel/perfil');
        $this->get('/users/ver_perfil')->assertRedirect('/panel/perfil');
    }

    public function test_photo_is_owned_by_current_user_and_replacement_removes_only_the_previous_photo(): void
    {
        $user = User::create(['name' => 'Test', 'email' => 'test@example.test', 'role' => 'administrativo']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'role' => 'seller']);
        $this->actingAs($user)->postJson('/perfil/foto', ['photo' => UploadedFile::fake()->image('first.png'), 'user_id' => $other->id])->assertOk()->assertJsonStructure(['photo_url']);
        $first = $user->fresh()->profile_photo_path;
        Storage::disk('local')->assertExists($first);
        $this->assertNull($other->fresh()->profile_photo_path);
        $this->get('/perfil/foto')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->postJson('/perfil/foto', ['photo' => UploadedFile::fake()->image('second.jpg')])->assertOk();
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($user->fresh()->profile_photo_path);
        $this->actingAs($other)->get('/perfil/foto?user_id='.$user->id)->assertNotFound();
    }
}
