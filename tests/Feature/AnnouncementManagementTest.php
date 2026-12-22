<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\AnnouncementDemoSeeder;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_invalid_announcement_returns_to_its_form_after_notification_polling(): void
    {
        $this->actingAs($this->user(UserRole::Administrateur));
        $this->get(route('admin.announcements.create'))->assertOk();
        $this->getJson(route('notifications.feed'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertSame(route('admin.announcements.create'), session()->previousUrl());

        $this->withSession(['_previous' => ['url' => route('notifications.feed')]])
            ->post(route('admin.announcements.store'), array_replace($this->payload(), ['title' => '']))
            ->assertRedirect(route('admin.announcements.create'))
            ->assertSessionHasErrors('title');

        $announcement = Announcement::create($this->payload());
        $this->withSession(['_previous' => ['url' => route('notifications.feed')]])
            ->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['title' => '']))
            ->assertRedirect(route('admin.announcements.edit', $announcement))
            ->assertSessionHasErrors('title');
    }

    public function test_guests_and_travelers_cannot_manage_announcements(): void
    {
        $this->get(route('admin.announcements.index'))->assertRedirect(route('login'));
        $announcement = Announcement::create($this->payload());
        foreach ([UserRole::Voyageur] as $role) {
            $this->actingAs($this->user($role));
            $this->get(route('admin.announcements.index'))->assertForbidden();
            $this->get(route('admin.announcements.create'))->assertForbidden();
            $this->post(route('admin.announcements.store'), $this->payload())->assertForbidden();
            $this->get(route('admin.announcements.edit', $announcement))->assertForbidden();
            $this->put(route('admin.announcements.update', $announcement), $this->payload())->assertForbidden();
            $this->get(route('admin.announcements.confirm-delete', $announcement))->assertForbidden();
            $this->delete(route('admin.announcements.destroy', $announcement))->assertForbidden();
            $this->get(route('dashboard'))->assertOk()->assertDontSee('Espace administrateur')->assertDontSee('Gérer les annonces');
        }
        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_admin_can_create_publish_edit_and_delete_with_confirmation(): void
    {
        $admin = $this->user(UserRole::Administrateur);
        $other = $this->user(UserRole::Voyageur);
        $this->actingAs($admin);
        $this->get(route('dashboard'))->assertOk()->assertSee('Gérer les annonces')->assertSee('Annonces')->assertDontSee('Espace administrateur');
        $this->get(route('admin.announcements.create'))->assertOk()->assertSee('Créer une annonce');
        $this->post(route('admin.announcements.store'), $this->payload() + ['author_id' => $other->id])->assertRedirect(route('admin.announcements.index'));
        $announcement = Announcement::firstOrFail();
        $this->assertSame($admin->id, $announcement->author_id);
        $this->assertSame('draft', $announcement->status);
        $this->get(route('admin.announcements.index'))->assertOk()->assertSee('Brouillon');
        $this->get(route('admin.announcements.edit', $announcement))->assertOk()->assertSee('Modifier l’annonce');
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['status' => 'published', 'published_at' => '', 'author_id' => $other->id]))->assertRedirect(route('admin.announcements.index'));
        $announcement->refresh();
        $this->assertNotNull($announcement->published_at);
        $this->assertSame($admin->id, $announcement->author_id);
        $this->get(route('admin.announcements.confirm-delete', $announcement))->assertOk()->assertSee('Confirmer la suppression');
        $this->assertDatabaseCount('announcements', 1);
        $this->delete(route('admin.announcements.destroy', $announcement))->assertRedirect(route('admin.announcements.index'));
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_public_dashboard_shows_only_latest_three_active_announcements_as_escaped_text(): void
    {
        $this->travelTo(now()->startOfSecond());
        foreach (['draft', 'future', 'expired'] as $state) {
            Announcement::create(array_replace($this->payload(), [
                'title' => 'Invisible '.$state, 'status' => $state === 'draft' ? 'draft' : 'published',
                'published_at' => $state === 'future' ? now()->addDay() : now()->subDay(),
                'expires_at' => $state === 'expired' ? now() : null,
            ]));
        }
        for ($i = 4; $i >= 1; $i--) {
            Announcement::create(array_replace($this->payload(), [
                'title' => 'Annonce active '.$i, 'content' => '<script>alert("annonce")</script>',
                'status' => 'published', 'published_at' => now()->subMinutes($i),
            ]));
        }
        $this->actingAs($this->user(UserRole::Voyageur))->get(route('dashboard'))->assertOk()
            ->assertSee('Annonce active 1')->assertSee('Annonce active 3')->assertDontSee('Annonce active 4')
            ->assertDontSee('Invisible')->assertDontSee('<script>alert("annonce")</script>', false)
            ->assertSee('&lt;script&gt;', false);
        config(['services.ignav.api_key' => 'IgnavTestFixture', 'services.ignav.base_url' => 'https://ignav.com/api']);
        Http::fake([
            'https://ignav.com/api/fares/one-way' => Http::response([
                'itineraries' => [],
            ]),
        ]);

        $date = now()->format('Y-m-d');

        $this->getJson(route('dashboard', [
            'search' => 1,
            'origin' => 'CMN',
            'destination' => 'MAD',
            'origin_label' => 'Casablanca Mohammed V',
            'destination_label' => 'Madrid Barajas',
            'date' => $date,
        ]))
            ->assertOk()
            ->assertJsonStructure(['flights', 'date'])
            ->assertJsonMissingPath('announcements')
            ->assertJsonMissingPath('demo');
    }

    public function test_invalid_fields_and_dates_are_rejected(): void
    {
        $this->actingAs($this->user(UserRole::Administrateur));
        $this->post(route('admin.announcements.store'), [
            'title' => str_repeat('x', 151), 'content' => '', 'status' => 'injected', 'category' => 'injected',
            'published_at' => 'invalid', 'expires_at' => 'invalid',
        ])->assertSessionHasErrors(['title', 'content', 'status', 'category', 'expires_at']);
        $this->post(route('admin.announcements.store'), array_replace($this->payload(), [
            'status' => 'published', 'published_at' => '2026-12-06T12:00', 'expires_at' => '2026-12-06T11:00',
        ]))->assertSessionHasErrors('expires_at');
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_automatic_publication_unpublishing_and_author_deletion(): void
    {
        $this->freezeTime();
        $admin = $this->user(UserRole::Administrateur);
        $this->actingAs($admin);
        $this->get(route('admin.announcements.create'))->assertOk()->assertDontSee('name="published_at"', false);
        $this->post(route('admin.announcements.store'), array_replace($this->payload(), [
            'status' => 'published', 'published_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]))->assertRedirect();
        $announcement = Announcement::firstOrFail();
        $this->assertSame(1, Announcement::active()->count());
        $this->assertTrue($announcement->published_at->equalTo(now()->startOfSecond()));
        $originalDate = $announcement->published_at->toDateTimeString();
        $this->travel(2)->days();
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['status' => 'published', 'published_at' => now()->addWeek()->toDateTimeString()]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($originalDate, $announcement->fresh()->published_at->toDateTimeString());
        $this->assertSame(1, Announcement::active()->count());
        $this->put(route('admin.announcements.update', $announcement), $this->payload())->assertRedirect();
        $this->assertSame(0, Announcement::active()->count());
        $admin->delete();
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'author_id' => null]);
    }

    private function payload(): array
    {
        return ['title' => 'Accès au terminal', 'content' => 'Le passage piéton reste ouvert.', 'category' => 'travaux', 'status' => 'draft', 'published_at' => null, 'expires_at' => null];
    }

    public function test_admin_can_upload_replace_and_delete_an_image_only_announcement(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user(UserRole::Administrateur));
        $this->post(route('admin.announcements.store'), array_replace($this->payload(), [
            'content' => '', 'image' => $this->imageFile(),
        ]))->assertRedirect(route('admin.announcements.index'));
        $announcement = Announcement::firstOrFail();
        $oldPath = $announcement->image_path;
        $this->assertNotEmpty($oldPath);
        Storage::disk('local')->assertExists($oldPath);
        $this->get(route('announcements.image', $announcement))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['content' => null]))->assertRedirect();
        $this->assertSame($oldPath, $announcement->fresh()->image_path);
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['content' => null, 'remove_image' => 1]))->assertSessionHasErrors('content');
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['content' => null, 'image' => $this->imageFile()]))->assertRedirect();
        $newPath = $announcement->fresh()->image_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        $this->delete(route('admin.announcements.destroy', $announcement))->assertRedirect();
        Storage::disk('local')->assertMissing($newPath);
    }

    public function test_images_are_private_until_publication_and_can_be_removed_with_text(): void
    {
        Storage::fake('local');
        $admin = $this->user(UserRole::Administrateur);
        $traveler = $this->user(UserRole::Voyageur);
        $this->actingAs($admin)->post(route('admin.announcements.store'), $this->payload() + ['image' => $this->imageFile()])->assertRedirect();
        $announcement = Announcement::firstOrFail();
        $path = $announcement->image_path;
        $this->actingAs($traveler)->get(route('announcements.image', $announcement))->assertNotFound();
        $announcement->update(['status' => 'published', 'published_at' => now()->subMinute()]);
        $this->get(route('announcements.image', $announcement))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee(route('announcements.image', $announcement), false);
        $announcement->update(['expires_at' => now()->subSecond()]);
        $this->get(route('announcements.image', $announcement))->assertNotFound();
        $this->actingAs($admin)->put(route('admin.announcements.update', $announcement), $this->payload() + ['remove_image' => 1])->assertRedirect();
        $this->assertNull($announcement->fresh()->image_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_invalid_uploads_and_non_admin_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user(UserRole::Administrateur));
        $this->post(route('admin.announcements.store'), $this->payload() + [
            'image' => UploadedFile::fake()->createWithContent('fake.png', '<?php echo "not an image";'),
        ])->assertSessionHasErrors('image');
        $this->actingAs($this->user(UserRole::Voyageur))->post(route('admin.announcements.store'), $this->payload() + ['image' => $this->imageFile()])->assertForbidden();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_large_images_have_no_application_size_limit(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user(UserRole::Administrateur))->post(route('admin.announcements.store'),
            array_replace($this->payload(), ['content' => null, 'image' => $this->imageFile()->size(102400)])
        )->assertRedirect(route('admin.announcements.index'));
        $this->assertNotEmpty(Announcement::firstOrFail()->image_path);
        $this->get(route('admin.announcements.create'))->assertOk()->assertDontSee('2 Mo maximum')->assertDontSee('Dates dans le fuseau')->assertDontSee('db-admin-errors');
    }

    public function test_admin_can_manage_announcements_created_by_another_admin(): void
    {
        Storage::fake('local');
        $author = $this->user(UserRole::Administrateur);
        $this->actingAs($author)->post(route('admin.announcements.store'), $this->payload() + ['image' => $this->imageFile()])->assertRedirect();
        $announcement = Announcement::firstOrFail();
        $otherAdmin = $this->user(UserRole::Administrateur);
        $this->actingAs($otherAdmin)->get(route('admin.announcements.index'))->assertOk()->assertSee('Accès au terminal');
        $this->get(route('admin.announcements.edit', $announcement))->assertOk();
        $this->get(route('announcements.image', $announcement))->assertOk();
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['status' => 'published']))->assertRedirect();
        $this->assertSame($author->id, $announcement->fresh()->author_id);
        $this->delete(route('admin.announcements.destroy', $announcement))->assertRedirect();
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_only_two_roles_exist_and_legacy_accounts_are_migrated_without_promotion(): void
    {
        $this->assertSame(['voyageur', 'administrateur'], array_column(UserRole::cases(), 'value'));
        $user = $this->user(UserRole::Voyageur);
        DB::table('users')->where('id', $user->id)->update(['role' => 'personnel']);
        $migration = require database_path('migrations/2026_12_06_190000_retire_legacy_account_role.php');
        $migration->up();
        $this->assertSame(UserRole::Voyageur, $user->fresh()->role);
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
        $this->get(route('admin.announcements.index'))->assertForbidden();
    }

    public function test_optional_demo_seeder_is_idempotent_and_does_not_replace_existing_content(): void
    {
        Announcement::create($this->payload());
        $this->seed(AnnouncementDemoSeeder::class);
        $this->seed(AnnouncementDemoSeeder::class);
        $this->assertDatabaseCount('announcements', 4);
        $this->assertSame(3, Announcement::active()->where('title', 'like', '[Démo]%')->count());
        $this->assertDatabaseHas('announcements', ['title' => 'Accès au terminal', 'status' => 'draft']);
    }

    public function test_five_announcement_photos_can_be_managed_individually(): void
    {
        Storage::fake('local');
        $admin = $this->user(UserRole::Administrateur);
        $this->actingAs($admin)->post(route('admin.announcements.store'), array_replace($this->payload(), [
            'content' => null, 'images' => array_map(fn () => $this->imageFile(), range(1, 5)),
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $announcement = Announcement::firstOrFail();
        $paths = $announcement->photoPaths();
        $this->assertCount(5, $paths);
        foreach ($paths as $index => $path) {
            Storage::disk('local')->assertExists($path);
            $this->get(route('announcements.photo', [$announcement, $index]))->assertOk();
        }
        $this->get(route('announcements.photo', [$announcement, 5]))->assertNotFound();
        $this->put(route('admin.announcements.update', $announcement), $this->payload() + ['images' => [$this->imageFile()]])->assertSessionHasErrors('images');
        $this->assertSame($paths, $announcement->fresh()->photoPaths());
        $this->put(route('admin.announcements.update', $announcement), $this->payload() + ['remove_photos' => [0], 'images' => [$this->imageFile()]])->assertSessionHasNoErrors()->assertRedirect();
        Storage::disk('local')->assertMissing($paths[0]);
        $this->assertCount(5, $announcement->fresh()->photoPaths());
        $newPaths = $announcement->fresh()->photoPaths();
        $this->put(route('admin.announcements.update', $announcement), array_replace($this->payload(), ['content' => null, 'remove_photos' => range(0, 4)]))->assertSessionHasErrors('content');
        $this->put(route('admin.announcements.update', $announcement), $this->payload() + ['remove_photos' => [99]])->assertSessionHasErrors('remove_photos.0');
        $traveler = $this->user(UserRole::Voyageur);
        $this->actingAs($traveler)->get(route('announcements.photo', [$announcement, 1]))->assertNotFound();
        $announcement->update(['status' => 'published', 'published_at' => now()->subMinute()]);
        $this->get(route('announcements.photo', [$announcement, 1]))->assertOk();
        $this->put(route('admin.announcements.update', $announcement), $this->payload() + ['remove_photos' => [0]])->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.announcements.destroy', $announcement))->assertRedirect();
        foreach ($newPaths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
    }

    public function test_six_photos_and_invalid_gallery_files_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user(UserRole::Administrateur));
        $this->post(route('admin.announcements.store'), $this->payload() + ['images' => array_map(fn () => $this->imageFile(), range(1, 6))])->assertSessionHasErrors('images');
        $this->post(route('admin.announcements.store'), $this->payload() + ['images' => ['invalid']])->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('announcements', 0);
    }

    private function imageFile(): File
    {
        return UploadedFile::fake()->createWithContent('annonce.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7XQAAAAASUVORK5CYII='));
    }

    private function user(UserRole $role): User
    {
        return User::create(['name' => 'Compte '.$role->value, 'email' => uniqid().'@example.test', 'password' => 'Test!2026X', 'role' => $role]);
    }
}
