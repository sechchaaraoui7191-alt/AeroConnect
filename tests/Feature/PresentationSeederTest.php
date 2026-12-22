<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\PresentationSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PresentationSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array', 'presentation.admin_password' => 'Presentation!2026']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        Storage::fake('local');
        $this->withoutVite();
    }

    public function test_presentation_import_restores_contents_photos_and_local_admin_login_without_duplicates(): void
    {
        $this->seed(PresentationSeeder::class);
        $owner = User::sole();
        $this->assertSame(UserRole::Administrateur, $owner->role);
        $this->assertTrue(Hash::check('Presentation!2026', $owner->password));
        $this->post(route('login.submit'), ['email' => $owner->email, 'password' => 'Presentation!2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->get(route('posts.index'))->assertOk()->assertSee('Sac')->assertSee('PC portable')->assertSee('Collier en or');
        $this->get(route('admin.announcements.index'))->assertOk()->assertSee('Royal Air Maroc');
        $images = 0;
        foreach (Post::all()->concat(Announcement::all()) as $item) {
            foreach ($item->photoPaths() as $path) {
                Storage::disk('local')->assertExists($path);
                $images++;
            }
        }
        $this->assertSame(10, $images);
        $this->get(route('posts.photo', ['post' => Post::first(), 'photo' => 0]))->assertOk();
        $this->get(route('announcements.photo', ['announcement' => Announcement::first(), 'photo' => 0]))->assertOk();
        $this->seed(PresentationSeeder::class);
        $this->assertDatabaseCount('posts', 3);
        $this->assertDatabaseCount('announcements', 1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_import_keeps_existing_password_and_existing_content(): void
    {
        $owner = User::factory()->create(['email' => 'souadechchaaraoui2007@gmail.com', 'role' => UserRole::Administrateur]);
        $before = $owner->fresh()->getRawOriginal();
        $this->seed(PresentationSeeder::class);
        $post = Post::where('title', 'Sac')->firstOrFail();
        $post->update(['body' => 'Texte personnalisé conservé.']);
        config(['presentation.admin_password' => null]);
        $this->seed(PresentationSeeder::class);
        $this->assertSame($before, $owner->fresh()->getRawOriginal());
        $this->assertSame('Texte personnalisé conservé.', $post->fresh()->body);
        $this->assertDatabaseCount('posts', 3);
    }

    public function test_missing_local_password_creates_no_account_or_content(): void
    {
        config(['presentation.admin_password' => null]);
        try {
            $this->seed(PresentationSeeder::class);
            $this->fail('A local password must be required for a new account.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('announcements', 0);
    }
}
