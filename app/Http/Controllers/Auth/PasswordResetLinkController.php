<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Saisissez votre adresse email.',
            'email.string' => 'Saisissez une adresse email valide.',
            'email.email' => 'Saisissez une adresse email valide.',
            'email.max' => 'L’adresse email est trop longue.',
        ]);

        try {
            Password::broker('users')->sendResetLink([
                'email' => $data['email'],
            ]);
        } catch (Throwable $exception) {
            // Conserver les détails techniques dans les journaux.
            report($exception);
        }

        // Même réponse pour un compte existant ou absent.
        return redirect()->route('password.request')->with(
            'status',
            'Si un compte correspond à cette adresse, vous recevrez un lien de réinitialisation. Si vous venez de demander un lien, patientez une minute.'
        );
    }
}
