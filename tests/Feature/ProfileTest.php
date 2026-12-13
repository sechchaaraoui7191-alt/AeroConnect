<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LoginChallenge;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    private const OLD_PASSWORD = 'Ancien!Voyage2026';

    private const NEW_PASSWORD = 'Nouveau!Voyage2026';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true], 'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array']);
        DB::purge('sqlite');
        $this->assertSame('', DB::connection()->select('PRAGMA database_list')[0]->file);
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        Storage::fake('local');
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => UserRole::Voyageur, 'password' => self::OLD_PASSWORD]);
    }

    private function image()
    {
        return UploadedFile::fake()->createWithContent('portrait.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7XQAAAAASUVORK5CYII='));
    }

    public function test_profile_actions_and_avatars_require_authentication(): void
    {
        $user = $this->user();
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), ['name' => 'Intrusion'])->assertRedirect(route('login'));
        $this->put(route('profile.password'), [])->assertRedirect(route('login'));
        $this->get(route('profile.avatar', $user))->assertRedirect(route('login'));
    }

    public function test_profile_form_is_available_to_travelers_and_administrators(): void
    {
        foreach ([UserRole::Voyageur, UserRole::Administrateur] as $role) {
            $user = $this->user(['role' => $role]);
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('Mon profil')->assertSee('Ouvrir mon profil')
                ->assertDontSee('id="profile-menu"', false)->assertSee('data-eye-open', false)->assertSee('data-eye-closed', false)
                ->assertSee('name="avatar"', false)->assertSee('name="current_password"', false)->assertSee('name="_token"', false)
                ->assertDontSee('value="'.self::OLD_PASSWORD.'"', false);
        }
    }

    public function test_profile_updates_only_current_users_name_and_bio(): void
    {
        $user = $this->user();
        $other = $this->user();
        $email = $user->email;
        $password = $user->password;
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Nouveau nom', 'bio' => 'Passionnée de voyages.', 'id' => $other->id, 'role' => 'administrateur', 'email' => $other->email, 'password' => 'Intrusion'])
            ->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('Nouveau nom', $user->name);
        $this->assertSame('Passionnée de voyages.', $user->bio);
        $this->assertSame($email, $user->email);
        $this->assertSame($password, $user->password);
        $this->assertSame(UserRole::Voyageur, $user->role);
        $this->assertNotSame('Nouveau nom', $other->fresh()->name);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Nouveau nom')->assertSee('Passionnée de voyages.');
    }

    public function test_photo_form_does_not_overwrite_name_or_bio_and_reports_its_own_errors(): void
    {
        $user = $this->user();
        $user->bio = 'Ma présentation';
        $user->save();
        $name = $user->name;
        $this->actingAs($user)->patch(route('profile.update'), ['section' => 'photo', 'avatar' => $this->image()])
            ->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors()->assertSessionHas('photo_success');
        $this->assertSame($name, $user->fresh()->name);
        $this->assertSame('Ma présentation', $user->bio);
        $this->patch(route('profile.update'), ['section' => 'photo', 'avatar' => UploadedFile::fake()->create('script.svg', 1, 'image/svg+xml')])
            ->assertSessionHasErrors('avatar', null, 'photo');
    }

    public function test_avatar_upload_replacement_and_removal_are_persisted_and_private(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->patch(route('profile.update'), ['name' => $user->name, 'avatar' => $this->image()])->assertRedirect()->assertSessionHasNoErrors();
        $first = $user->fresh()->avatar_path;
        Storage::disk('local')->assertExists($first);
        $this->get(route('profile.edit'))->assertOk()->assertSee($user->avatarUrl(), false);
        $this->get(route('profile.avatar', $user))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertArrayNotHasKey('avatar_path', $user->toArray());
        $this->patch(route('profile.update'), ['name' => $user->name, 'avatar' => $this->image()])->assertSessionHasNoErrors();
        $second = $user->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        $this->patch(route('profile.update'), ['name' => $user->name, 'remove_avatar' => 1])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($second);
        $this->get(route('profile.avatar', $user))->assertNotFound();
    }

    public function test_invalid_profile_and_non_image_uploads_are_rejected(): void
    {
        $user = $this->user();
        $name = $user->name;
        $this->actingAs($user);
        $this->patch(route('profile.update'), ['name' => '', 'bio' => str_repeat('x', 501)])->assertSessionHasErrors(['name', 'bio'], null, 'profile');
        $this->patch(route('profile.update'), ['name' => ['invalid'], 'bio' => ['invalid']])->assertSessionHasErrors(['name', 'bio'], null, 'profile');
        $this->get(route('profile.edit'))->assertOk();
        $this->patch(route('profile.update'), ['name' => $name, 'avatar' => UploadedFile::fake()->create('script.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('avatar', null, 'profile');
        $this->patch(route('profile.update'), ['name' => $name, 'avatar' => $this->image()->size(2049)])->assertSessionHasErrors('avatar', null, 'profile');
        $this->assertSame($name, $user->fresh()->name);
        $this->assertNull($user->fresh()->avatar_path);
        $this->assertCount(0, Storage::disk('local')->allFiles('profile-avatars'));
    }

    public function test_wrong_current_password_and_invalid_confirmation_do_not_change_password(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->put(route('profile.password'), ['current_password' => 'Incorrect!', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])
            ->assertSessionHasErrors('current_password', null, 'password')->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password');
        $this->put(route('profile.password'), ['current_password' => self::OLD_PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => 'Different!'])
            ->assertSessionHasErrors('password', null, 'password');
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_password_change_invalidates_pending_codes_and_reset_links_but_keeps_current_user_signed_in(): void
    {
        $user = $this->user();
        $other = $this->user();
        $token = Password::broker('users')->createToken($user);
        LoginChallenge::create(['user_id' => $user->id, 'code_hash' => Hash::make('123456'), 'expires_at' => now()->addMinutes(5), 'last_sent_at' => now()]);
        LoginChallenge::create(['user_id' => $other->id, 'code_hash' => Hash::make('654321'), 'expires_at' => now()->addMinutes(5), 'last_sent_at' => now()]);
        $this->actingAs($user)->put(route('profile.password'), ['current_password' => self::OLD_PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])
            ->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertFalse(Hash::check(self::OLD_PASSWORD, $user->password));
        $this->assertFalse(Password::broker('users')->tokenExists($user, $token));
        $this->assertDatabaseMissing('login_challenges', ['user_id' => $user->id]);
        $this->assertDatabaseHas('login_challenges', ['user_id' => $other->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_multibyte_and_null_passwords_are_rejected_without_hashing_errors(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        foreach ([str_repeat('é', 40).'Aa1!', "Voyage!2026\0test"] as $password) {
            $this->put(route('profile.password'), ['current_password' => self::OLD_PASSWORD, 'password' => $password, 'password_confirmation' => $password])
                ->assertSessionHasErrors('password', null, 'password');
        }
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_password_change_removes_only_other_database_sessions_for_the_same_user(): void
    {
        $user = $this->user();
        $other = $this->user();
        DB::table('sessions')->insert([
            ['id' => 'old-user-device', 'user_id' => $user->id, 'payload' => base64_encode(serialize([])), 'last_activity' => time()],
            ['id' => 'other-user-device', 'user_id' => $other->id, 'payload' => base64_encode(serialize([])), 'last_activity' => time()],
        ]);
        config(['session.driver' => 'database']);
        $this->actingAs($user)->put(route('profile.password'), ['current_password' => self::OLD_PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'old-user-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-user-device']);
        $this->assertAuthenticatedAs($user);
    }
}
