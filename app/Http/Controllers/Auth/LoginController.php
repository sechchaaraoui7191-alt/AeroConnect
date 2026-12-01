<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\LoginChallengeService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function show()
{
    return view('auth.login');
}
public function login(Request $request, LoginChallengeService $challengeService)
{
    // Validation
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    $key = 'login:' . strtolower($credentials['email']) . '|' . $request->ip();

if (RateLimiter::tooManyAttempts($key, 5)) {
    return back()->withErrors([
        'email' => 'Trop de tentatives. Réessayez plus tard.',
    ])->onlyInput('email');
}
$user = User::where('email', $credentials['email'])->first();
if (!$user || !Hash::check($credentials['password'], $user->password)) {

    RateLimiter::hit($key, 60);

    return back()->withErrors([
        'email' => 'Email ou mot de passe incorrect.',
    ])->onlyInput('email');
}
RateLimiter::clear($key);

$challengeService->start($user, $request);

return redirect()->route('auth.code.show')
    ->with('status', 'Un code de vérification a été envoyé à votre adresse email.');
}
}
