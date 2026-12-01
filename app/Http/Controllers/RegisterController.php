<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $isAdmin = $request->input('role') === UserRole::Administrateur->value;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in([
                UserRole::Voyageur->value,
                UserRole::Administrateur->value,
            ])],
            'service' => [
                Rule::excludeIf(! $isAdmin),
                'required',
                'string',
                Rule::in(['Sûreté & Sécurité', 'Exploitation', 'Informatique (IT)', 'Administration']),
            ],
            'admin_code' => [
                Rule::excludeIf(! $isAdmin),
                'bail',
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $expected = config('auth.admin_registration_code');

                    if (! is_string($expected) || trim($expected) === '' || ! hash_equals($expected, $value)) {
                        $fail('Le code d’accréditation est invalide.');
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ], [
            'name.required' => 'Le nom complet est obligatoire.',
            'email.required' => "L'adresse e-mail est obligatoire.",
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'role.*' => 'Veuillez choisir Voyageur ou Administrateur.',
            'service.*' => 'Veuillez sélectionner un service de la liste.',
            'admin_code.required' => 'Le code d’accréditation est obligatoire.',
            'admin_code.string' => 'Le code d’accréditation est invalide.',
            'admin_code.max' => 'Le code d’accréditation est invalide.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères, avec majuscule, minuscule, chiffre et caractère spécial.',
            'password.mixed' => 'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
            'password.letters' => 'Le mot de passe doit contenir des lettres.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
            'password.symbols' => 'Le mot de passe doit contenir au moins un caractère spécial (!@#$...).',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => UserRole::from($validated['role']),
            'service' => $isAdmin ? $validated['service'] : null,
        ]);

        return redirect()->route('login')
            ->with('success', 'Compte créé avec succès. Connectez-vous pour recevoir votre code de sécurité par e-mail.');
    }
}
