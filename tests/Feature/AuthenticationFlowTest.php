<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LoginChallenge;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    private const PASSWORD = 'Voyageur!2026';

    protected function setUp(): void
    {
        parent::setUp();

        // These tests must never migrate or write to a developer's database.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
            'session.driver' => 'array',
            'mail.default' => 'array',
            'app.url' => 'http://localhost',
            'auth.admin_registration_code' => '',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getConfig('database'));
        $databases = DB::connection()->select('PRAGMA database_list');
        $this->assertCount(1, $databases);
        $this->assertSame('', $databases[0]->file);

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        $this->withoutVite();
        Notification::fake();
    }

    public function test_login_sky_scene_preserves_accessible_form_and_reveals_after_an_error(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('data-sky-login', false)->assertSee('data-keep-visible="false"', false)
            ->assertSee('media/auth/clouds.mp4', false)->assertSee('media/auth/airplane-pexels-12494286.png', false)
            ->assertDontSee('data-sky-plane-under', false)
            ->assertSee('autoplay muted loop playsinline', false)
            ->assertSee('Afficher la connexion')->assertSee('name="password"', false)
            ->assertSee(route('login.submit'), false)->assertSee('name="_token"', false);
        $this->withSession(['_old_input' => ['email' => 'voyageur@example.test']])->get(route('login'))
            ->assertOk()->assertSee('data-keep-visible="true"', false)->assertSee('voyageur@example.test');
    }

    public function test_voyageur_registration_ignores_admin_fields_and_leaves_a_guest(): void
    {
        $this->get(route('register'))->assertOk();

        $this->post(route('register.store'), [
            'name' => 'Souad',
            'email' => 'souad@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => 'voyageur',
            'matricule' => 'ADMIN-123',
            'service' => 'Administration',
            'admin_code' => 'injected-value',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user = User::sole();
        $this->assertSame(UserRole::Voyageur, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->matricule);
        $this->assertNull($user->service);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertGuest('web');
        Notification::assertNothingSent();
    }

    public function test_administrator_registration_requires_accreditation_then_the_email_code(): void
    {
        config(['auth.admin_registration_code' => 'TestAccreditation!2026']);
        $this->post(route('register.store'), $this->registrationData([
            'role' => 'administrateur',
            'service' => 'Administration',
            'admin_code' => 'TestAccreditation!2026',
        ]))->assertRedirect(route('login'))
            ->assertSessionHas('success')
            ->assertSessionMissing('_old_input.admin_code');

        $user = User::sole();
        $this->assertSame(UserRole::Administrateur, $user->role);
        $this->assertSame('Administration', $user->service);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertGuest('web');
        Notification::assertNothingSent();

        [, $code] = $this->startLogin($user);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->get(route('dashboard'))->assertOk()->assertSee('Ouvrir mon profil');
        $this->get(route('profile.edit'))->assertOk()->assertSee('Administrateur');
    }

    public function test_an_incorrect_admin_code_is_rejected_and_never_flashed(): void
    {
        config(['auth.admin_registration_code' => 'TestAccreditation!2026']);
        $this->from(route('register'))->post(route('register.store'), $this->registrationData([
            'role' => 'administrateur',
            'service' => 'Administration',
            'admin_code' => 'IncorrectAccreditation!2026',
        ]))->assertRedirect(route('register'))
            ->assertSessionHasErrors('admin_code')
            ->assertSessionMissing('_old_input.admin_code');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_a_missing_admin_code_is_rejected(): void
    {
        config(['auth.admin_registration_code' => 'TestAccreditation!2026']);
        $this->from(route('register'))->post(route('register.store'), $this->registrationData([
            'role' => 'administrateur',
            'service' => 'Administration',
        ]))->assertRedirect(route('register'))
            ->assertSessionHasErrors('admin_code')
            ->assertSessionMissing('_old_input.admin_code');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_admin_registration_is_disabled_without_a_configured_code(): void
    {
        $this->from(route('register'))->post(route('register.store'), $this->registrationData([
            'role' => 'administrateur',
            'service' => 'Administration',
            'admin_code' => 'AnySubmittedAccreditation!2026',
        ]))->assertRedirect(route('register'))
            ->assertSessionHasErrors('admin_code')
            ->assertSessionMissing('_old_input.admin_code');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_an_unknown_role_cannot_be_registered_from_the_public_form(): void
    {
        $this->from(route('register'))->post(route('register.store'), $this->registrationData([
            'role' => 'superuser',
        ]))->assertRedirect(route('register'))->assertSessionHasErrors('role');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_admin_registration_rejects_unknown_services_even_with_a_valid_code(): void
    {
        config(['auth.admin_registration_code' => 'TestAccreditation!2026']);
        $this->from(route('register'))->post(route('register.store'), $this->registrationData([
            'role' => 'administrateur',
            'service' => 'Unapproved service',
            'admin_code' => 'TestAccreditation!2026',
        ]))->assertRedirect(route('register'))
            ->assertSessionHasErrors('service')
            ->assertSessionMissing('_old_input.admin_code');

        $this->assertGuest('web');
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_invalid_credentials_do_not_create_a_challenge(): void
    {
        $user = $this->user();

        $this->from(route('login'))->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'Wrong!2026',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
        $this->assertDatabaseCount('login_challenges', 0);
        Notification::assertNothingSent();
    }

    public function test_login_requires_the_email_code_then_logout_revokes_access(): void
    {
        $user = $this->user();
        [$challenge, $code] = $this->startLogin($user);
        $guestSession = session()->getId();

        $this->get(route('auth.code.show'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('auth.code.verify'), ['code' => $this->wrongCode($code)])
            ->assertRedirect(route('auth.code.show'))
            ->assertSessionHasErrors('code');
        $this->assertGuest('web');
        $this->assertSame(1, $challenge->fresh()->attempts);

        $this->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard'))
            ->assertSessionMissing('login.challenge_id');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($guestSession, session()->getId());
        $this->assertNotNull($challenge->fresh()->consumed_at);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->get(route('dashboard'))->assertOk()->assertSee('Souad');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_five_incorrect_codes_block_even_the_correct_code(): void
    {
        [$challenge, $code] = $this->startLogin($this->user());

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('auth.code.verify'), ['code' => $this->wrongCode($code)])
                ->assertRedirect(route($attempt === 5 ? 'login' : 'auth.code.show'));
        }

        $this->assertSame(5, $challenge->fresh()->attempts);
        $this->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('login'))
            ->assertSessionMissing('login.challenge_id');
        $this->assertGuest('web');
        $this->assertNull($challenge->fresh()->consumed_at);
    }

    public function test_an_expired_code_cannot_authenticate(): void
    {
        [$challenge, $code] = $this->startLogin($this->user());
        $this->travel(6)->minutes();

        $this->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('login'))
            ->assertSessionMissing('login.challenge_id');
        $this->assertGuest('web');
        $this->assertNull($challenge->fresh()->consumed_at);
    }

    public function test_a_consumed_code_cannot_be_replayed_in_a_guest_session(): void
    {
        [$challenge, $code] = $this->startLogin($this->user());
        $this->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard'));
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->withSession(['login.challenge_id' => $challenge->id])
            ->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('login'))
            ->assertSessionMissing('login.challenge_id');
        $this->assertGuest('web');
    }

    public function test_returning_to_login_cancels_the_pending_challenge(): void
    {
        [$challenge, $code] = $this->startLogin($this->user());

        $this->get(route('login'))->assertOk()->assertSessionMissing('login.challenge_id');
        $this->assertDatabaseMissing('login_challenges', ['id' => $challenge->id]);
        $this->post(route('auth.code.verify'), ['code' => $code])
            ->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_resending_replaces_the_code_without_erasing_used_attempts(): void
    {
        [$challenge, $oldCode] = $this->startLogin($this->user());
        $this->post(route('auth.code.verify'), ['code' => $this->wrongCode($oldCode)])
            ->assertRedirect(route('auth.code.show'));

        $this->post(route('auth.code.resend'))->assertRedirect(route('auth.code.show'));
        Notification::assertSentOnDemandTimes(LoginCodeNotification::class, 1);

        $this->travel(61)->seconds();
        $this->post(route('auth.code.resend'))
            ->assertRedirect(route('auth.code.show'))
            ->assertSessionHas('status');
        Notification::assertSentOnDemandTimes(LoginCodeNotification::class, 2);
        $newCode = $this->latestCode();
        $this->assertNotSame($oldCode, $newCode);
        $this->assertSame(1, $challenge->fresh()->attempts);

        $this->post(route('auth.code.verify'), ['code' => $oldCode])
            ->assertRedirect(route('auth.code.show'))
            ->assertSessionHasErrors('code');
        $this->assertGuest('web');
        $this->post(route('auth.code.verify'), ['code' => $newCode])
            ->assertRedirect(route('dashboard'));
    }

    public function test_password_reset_returns_to_login_and_still_requires_an_email_code(): void
    {
        $user = $this->user();
        [$pending] = $this->startLogin($user);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'));
        $reset = Notification::sent($user, ResetPassword::class)->sole();
        $this->assertDatabaseHas('login_challenges', ['id' => $pending->id]);
        $this->get(route('password.reset', ['token' => $reset->token, 'email' => $user->email]))
            ->assertOk();

        $newPassword = 'Nouveau!2026';
        $this->post(route('password.update'), [
            'token' => $reset->token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('login'))
            ->assertSessionMissing('login.challenge_id')
            ->assertSessionHas('status');

        $this->assertGuest('web');
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->assertSame(UserRole::Voyageur, $user->fresh()->role);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('login_challenges', ['id' => $pending->id]);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        // Resetting a password does not bypass the existing email-send cooldown.
        $this->travel(61)->seconds();
        $this->startLogin($user, $newPassword);
        $this->assertGuest('web');
    }

    public function test_role_middleware_distinguishes_the_three_supported_profiles(): void
    {
        // A restricted test-only route exercises the real registered middleware.
        Route::middleware(['web', 'auth:web', 'role:administrateur'])
            ->get('/_authentication-test/admin', fn () => response('administrateur'));

        foreach (UserRole::cases() as $role) {
            $user = $this->user($role);
            $this->actingAs($user, 'web')->get(route('dashboard'))->assertOk();
            $response = $this->get('/_authentication-test/admin');
            if ($role === UserRole::Administrateur) {
                $response->assertOk();
            } else {
                $response->assertForbidden();
            }
        }
    }

    public function test_email_code_is_required_only_until_first_successful_verification(): void
    {
        $user = $this->user();
        [$challenge, $code] = $this->startLogin($user);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->post(route('auth.code.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->post(route('logout'))->assertRedirect(route('login'));
        Notification::fake();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function user(UserRole $role = UserRole::Voyageur): User
    {
        return User::create([
            'name' => 'Souad',
            'email' => $role->value.'@example.test',
            'password' => self::PASSWORD,
            'role' => $role,
        ]);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Souad',
            'email' => 'souad@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => 'voyageur',
        ], $overrides);
    }

    /** @return array{LoginChallenge, string} */
    private function startLogin(User $user, string $password = self::PASSWORD): array
    {
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => $password])
            ->assertRedirect(route('auth.code.show'))
            ->assertSessionHas('login.challenge_id');
        $this->assertGuest('web');

        return [LoginChallenge::findOrFail(session('login.challenge_id')), $this->latestCode()];
    }

    private function latestCode(): string
    {
        $notifiable = new AnonymousNotifiable;
        $notification = Notification::sent($notifiable, LoginCodeNotification::class)->last();
        $this->assertInstanceOf(LoginCodeNotification::class, $notification);
        foreach ($notification->toMail($notifiable)->introLines as $line) {
            $text = strip_tags((string) $line);
            if (preg_match('/\A[0-9]{6}\z/', $text) === 1) {
                return $text;
            }
        }

        $this->fail('The email notification must contain a six-digit code.');
    }

    private function wrongCode(string $code): string
    {
        return $code === '000000' ? '999999' : '000000';
    }
}
