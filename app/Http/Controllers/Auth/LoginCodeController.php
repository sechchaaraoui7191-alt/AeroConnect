<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginChallenge;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\LoginChallengeService;
use Illuminate\Validation\ValidationException;

class LoginCodeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $challenge = LoginChallenge::find(
            $request->session()->get('login.challenge_id')
        );

        if (! $this->isUsable($challenge) || ! $challenge->user()->exists()) {
            return $this->restartLogin($request);
        }

        return view('auth.login-code', [
            'expiresAt' => $challenge->expires_at->getTimestamp() * 1000,
            'resendAt' => (($challenge->last_sent_at?->getTimestamp() ?? 0) + 60) * 1000,
            'serverNow' => now()->getTimestamp() * 1000,
            'attemptsRemaining' => max(0, 5 - $challenge->attempts),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        if (! $request->session()->has('login.challenge_id')) {
            return $this->restartLogin($request);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ], [
            'code.required' => 'Saisissez le code reçu par email.',
            'code.string' => 'Le code doit contenir exactement six chiffres.',
            'code.regex' => 'Le code doit contenir exactement six chiffres.',
        ]);

                                                                 
        $result = DB::transaction(function () use ($request, $data): array {
            $challenge = LoginChallenge::query()
                ->whereKey($request->session()->get('login.challenge_id'))
                ->lockForUpdate()
                ->first();

            if (! $this->isUsable($challenge)) {
                return ['status' => 'invalid'];
            }

            $user = $challenge->user;

            if ($user === null) {
                return ['status' => 'invalid'];
            }

            if (! Hash::check($data['code'], $challenge->code_hash)) {
                $challenge->attempts++;
                $challenge->save();

                return [
                    'status' => $challenge->attempts >= 5 ? 'blocked' : 'wrong',
                ];
            }

            $challenge->consumed_at = now();
            $challenge->save();

            if ($user->email_verified_at === null) {
                $user->email_verified_at = now();
                $user->save();
            }

            return ['status' => 'success', 'user' => $user];
        });

                                                                               
        if ($result['status'] === 'wrong') {
            return redirect()->route('auth.code.show')->withErrors([
                'code' => 'Code incorrect. Vérifiez le dernier email reçu.',
            ]);
        }

        if ($result['status'] === 'blocked') {
            return $this->restartLogin(
                $request,
                'Trop de codes incorrects. Recommencez la connexion.'
            );
        }

        if ($result['status'] !== 'success') {
            return $this->restartLogin($request);
        }

                                                          
        Auth::guard('web')->login($result['user']);

        $request->session()->forget('login.challenge_id');
        $request->session()->regenerate(true);

        return redirect()->route('dashboard');
    }
    public function resend(
    Request $request,
    LoginChallengeService $service
): RedirectResponse {
    try {
        $service->resend($request);
    } catch (ValidationException $exception) {
        $message = collect($exception->errors())->flatten()->first()
            ?? 'Impossible de renvoyer le code pour le moment.';

        if (! $request->session()->has('login.challenge_id')) {
            return $this->restartLogin($request, $message);
        }

        return redirect()->route('auth.code.show')
            ->withErrors(['code' => $message]);
    }

    return redirect()->route('auth.code.show')->with(
        'status',
        'Un nouveau code a été envoyé. Le précédent n’est plus valable.'
    );
}

    private function isUsable(?LoginChallenge $challenge): bool
    {
        return $challenge !== null
            && $challenge->consumed_at === null
            && $challenge->attempts < 5
            && $challenge->expires_at->isFuture();
    }

    private function restartLogin(
        Request $request,
        string $message = 'Demande expirée ou invalide. Recommencez la connexion.'
    ): RedirectResponse {
        $request->session()->forget('login.challenge_id');

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
