<?php

namespace App\Services;

use App\Models\LoginChallenge;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class LoginChallengeService
{
    public function start(
        User $user,
        Request $request
    ): LoginChallenge {
                                                                       
$this->reserveSend($user, $request);

                                   
$this->cancel($request);

                                                        
$request->session()->regenerate(true);

                                                                       
        $code = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        $challenge = LoginChallenge::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        try {
            Notification::route('mail', $user->email)
                ->notify(new LoginCodeNotification($code));
        } catch (Throwable $exception) {
                                                                            
            $challenge->delete();
            $request->session()->forget('login.challenge_id');

            report($exception);

            throw ValidationException::withMessages([
                'email' => 'Impossible d’envoyer le code. Réessayez plus tard.',
            ]);
        }

                                                                    
        $request->session()->put(
            'login.challenge_id',
            $challenge->id
        );

        return $challenge;
    }
    public function resend(Request $request): void
{
    $challenge = LoginChallenge::with('user')->find(
        $request->session()->get('login.challenge_id')
    );

    if ($challenge === null
        || $challenge->consumed_at !== null
        || $challenge->attempts >= 5
        || ! $challenge->expires_at->isFuture()
        || $challenge->user === null) {
        $request->session()->forget('login.challenge_id');

        throw ValidationException::withMessages([
            'code' => 'Demande expirée ou invalide. Recommencez la connexion.',
        ]);
    }

                                                              
    $this->reserveSend($challenge->user, $request);

                                                 
    do {
        $code = str_pad(
            (string) random_int(0, 999999), 6, '0', STR_PAD_LEFT
        );
    } while (Hash::check($code, $challenge->code_hash));

    $hash = Hash::make($code);

                                                         
                                    
    $updated = LoginChallenge::query()
        ->whereKey($challenge->id)
        ->whereNull('consumed_at')
        ->where('attempts', '<', 5)
        ->where('expires_at', '>', now())
        ->update([
            'code_hash' => $hash,
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

    if ($updated !== 1) {
        $request->session()->forget('login.challenge_id');

        throw ValidationException::withMessages([
            'code' => 'Cette demande n’est plus valable. Reconnectez-vous.',
        ]);
    }

    try {
        Notification::route('mail', $challenge->user->email)
            ->notify(new LoginCodeNotification($code));
    } catch (Throwable $exception) {
        LoginChallenge::query()
            ->whereKey($challenge->id)
            ->where('code_hash', $hash)
            ->whereNull('consumed_at')
            ->delete();

        $request->session()->forget('login.challenge_id');
        report($exception);

        throw ValidationException::withMessages([
            'code' => 'Impossible d’envoyer le code. Recommencez la connexion.',
        ]);
    }
}

    public function cancel(Request $request): void
    {
                                                                
        $challengeId = $request->session()->pull(
            'login.challenge_id'
        );

        if ($challengeId !== null) {
            LoginChallenge::query()
                ->whereKey($challengeId)
                ->whereNull('consumed_at')
                ->delete();
        }
    } 

    private function reserveSend(
        User $user,
        Request $request
    ): void {
        $ipKey = hash('sha256', $request->ip() ?? 'unknown');

        $limits = [
                                                               
            ["login-code:cooldown:{$user->id}", 1, 60],

                                                       
            ["login-code:hour:{$user->id}", 10, 3600],

                                                                
            ["login-code:ip:{$ipKey}", 5, 60],
        ];

                                                            
                                                           
        $reserved = Cache::lock('login-code:send-limits', 10)
            ->get(function () use ($limits) {
                foreach ($limits as [$key, $maximum, $seconds]) {
                    if (RateLimiter::tooManyAttempts($key, $maximum)) {
                        $wait = RateLimiter::availableIn($key);

                        throw ValidationException::withMessages([
                            'email' => "Veuillez patienter {$wait} secondes avant de demander un code.",
                        ]);
                    }
                }

                foreach ($limits as [$key, $maximum, $seconds]) {
                    RateLimiter::hit($key, $seconds);
                }

                return true;
            });

        if ($reserved !== true) {
            throw ValidationException::withMessages([
                'email' => 'Une demande est déjà en cours. Réessayez dans quelques secondes.',
            ]);
        }
    }
}