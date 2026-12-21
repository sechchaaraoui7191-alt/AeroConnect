<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginChallenge;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        $email = $request->query('email', '');

        return view('auth.reset-password', [
            'token' => $token,
            'email' => is_string($email) ? $email : '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'confirmed',
                PasswordRule::defaults(),
            ],
            'password_confirmation' => ['required', 'string'],
        ], [
            'token.*' => 'Le lien de réinitialisation est invalide.',
            'email.*' => 'Saisissez une adresse email valide.',
            'password.required' => 'Saisissez votre nouveau mot de passe.',
            'password.string' => 'Saisissez un mot de passe valide.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
            'password.mixed' => 'Le mot de passe doit contenir une majuscule et une minuscule.',
            'password.letters' => 'Le mot de passe doit contenir des lettres.',
            'password.numbers' => 'Le mot de passe doit contenir un chiffre.',
            'password.symbols' => 'Le mot de passe doit contenir un caractère spécial.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
            'password_confirmation.*' => 'Confirmez votre nouveau mot de passe.',
        ]);

        $resetUser = null;

        $status = DB::transaction(function () use ($data, &$resetUser): string {
                                                                             
            User::query()
                ->where('email', $data['email'])
                ->lockForUpdate()
                ->first();

            return Password::broker('users')->reset(
                $data,
                function (User $user, string $password) use (&$resetUser): void {
                    $user->forceFill([
                        'password' => Hash::make($password),
                    ]);

                    $user->setRememberToken(Str::random(60));
                    $user->save();

                                                                        
                    LoginChallenge::query()
                        ->where('user_id', $user->id)
                        ->whereNull('consumed_at')
                        ->delete();

                    $resetUser = $user;
                }
            );
        });

        if ($status !== Password::PasswordReset || $resetUser === null) {
            throw ValidationException::withMessages([
                'email' => 'Ce lien est invalide ou expiré. Demandez un nouveau lien.',
            ]);
        }

        event(new PasswordReset($resetUser));

                                                                             
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with(
            'status',
            'Votre mot de passe a été modifié. Connectez-vous avec le nouveau.'
        );
    }
}
