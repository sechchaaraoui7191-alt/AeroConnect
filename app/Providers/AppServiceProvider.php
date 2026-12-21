<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AppServiceProvider extends ServiceProvider
{
       
                                         
       
    public function register(): void
    {
          
    }

       
                                          
       
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer('dashboard', function ($view) {
            $user = auth('web')->user();
            $view->with('communityReviews', \App\Models\TravelerReview::with(['author', 'destination'])->latest('created_at')->latest('id')->limit(2)->get());
            if ($user?->role === \App\Enums\UserRole::Administrateur) {
                $view->with('userStatistics', app(\App\Services\UserStatistics::class)->forAdmin($user));
            }
        });
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Announcement::class, \App\Policies\AnnouncementPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\Post::class, \App\Policies\PostPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\App\Models\PostComment::class, \App\Policies\PostCommentPolicy::class);

        PasswordRule::defaults(fn () => PasswordRule::min(8)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols());

                                                                          
        $resetUrl = static function (object $user, string $token): string {
            return rtrim((string) config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false);
        };

        ResetPassword::createUrlUsing($resetUrl);

        ResetPassword::toMailUsing(
            static function (object $user, string $token) use ($resetUrl): MailMessage {
                $minutes = (int) config('auth.passwords.users.expire', 60);

                return (new MailMessage)
                    ->subject('Réinitialisation de votre mot de passe AeroConnect')
                    ->greeting('Bonjour !')
                    ->line('Nous avons reçu une demande de réinitialisation du mot de passe de votre compte AeroConnect.')
                    ->action('Choisir un nouveau mot de passe', $resetUrl($user, $token))
                    ->line("Ce lien est valable {$minutes} minutes.")
                    ->line('Si vous n’avez pas demandé ce changement, ignorez cet email.')
                    ->salutation('L’équipe AeroConnect');
            }
        );
    }
}
