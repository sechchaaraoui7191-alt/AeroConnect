<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginChallengeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function show(Request $request, LoginChallengeService $challengeService): View
    {
                                                                       
        $challengeService->cancel($request);

        return view('auth.login');
    }

    public function login(Request $request, LoginChallengeService $challengeService): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.hash('sha256', strtolower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'email' => 'Trop de tentatives. Réessayez plus tard.',
            ])->onlyInput('email');
        }

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            return back()->withErrors([
                'email' => 'Email ou mot de passe incorrect.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($key);
        if ($user->email_verified_at !== null) {
            $challengeService->cancel($request);
            Auth::guard('web')->login($user);
            $request->session()->regenerate(true);

            return redirect()->route('dashboard');
        }
        $challengeService->start($user, $request);

        return redirect()->route('auth.code.show')
            ->with('status', 'Un code de vérification a été envoyé à votre adresse email.');
    }

    public function logout(Request $request, LoginChallengeService $challengeService): RedirectResponse
    {
        $challengeService->cancel($request);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
