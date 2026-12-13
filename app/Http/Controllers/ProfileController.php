<?php

namespace App\Http\Controllers;

use App\Models\LoginChallenge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user('web')]);
    }

    public function update(Request $request)
    {
        $photoOnly = $request->input('section') === 'photo';
        $data = $request->validateWithBag($photoOnly ? 'photo' : 'profile', [
            'section' => ['nullable', 'in:info,photo'],
            'name' => [$photoOnly ? 'sometimes' : 'required', 'string', 'max:255'], 'bio' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Saisissez votre nom.', 'name.max' => 'Votre nom ne peut pas dépasser 255 caractères.',
            'bio.max' => 'Votre présentation ne peut pas dépasser 500 caractères.',
            'avatar.*' => 'Choisissez une photo JPG, PNG ou WebP de 2 Mo maximum (4 096 × 4 096 pixels maximum).',
        ]);
        $newPath = null;
        $oldPath = null;
        try {
            if ($request->hasFile('avatar')) {
                $newPath = $request->file('avatar')->store('profile-avatars', 'local');
                abort_unless(is_string($newPath) && $newPath !== '', 500, 'Impossible d’enregistrer la photo.');
            }
            DB::transaction(function () use ($request, $data, $newPath, $photoOnly, &$oldPath) {
                $user = User::whereKey($request->user('web')->id)->lockForUpdate()->firstOrFail();
                $oldPath = $user->avatar_path;
                if (! $photoOnly) {
                    $user->name = $data['name'];
                    $user->bio = $data['bio'] ?? null;
                }
                if ($newPath) {
                    $user->avatar_path = $newPath;
                } elseif ($request->boolean('remove_avatar')) {
                    $user->avatar_path = null;
                }
                $user->save();
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        if ($oldPath && ($newPath || $request->boolean('remove_avatar'))) {
            Storage::disk('local')->delete($oldPath);
        }
        $request->user('web')->refresh();

        return redirect()->route('profile.edit')->with($photoOnly ? 'photo_success' : 'profile_success', $photoOnly ? 'Votre photo de profil a été mise à jour.' : 'Votre profil a été mis à jour.');
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string', 'max:1024', 'current_password:web'],
            'password' => ['required', 'string', 'max:72', 'confirmed', 'different:current_password', PasswordRule::defaults()],
        ], [
            'current_password.required' => 'Saisissez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.required' => 'Choisissez un nouveau mot de passe.',
            'password.confirmed' => 'Les deux nouveaux mots de passe ne correspondent pas.',
            'password.different' => 'Choisissez un mot de passe différent de l’actuel.',
            'password.*' => 'Utilisez de 8 à 72 caractères avec une majuscule, une minuscule, un chiffre et un symbole.',
        ]);
        if (str_contains($data['password'], "\0") || (config('hashing.driver') === 'bcrypt' && strlen($data['password']) > 72)) {
            throw ValidationException::withMessages(['password' => 'Choisissez un mot de passe plus court, sans caractère non autorisé.'])->errorBag('password');
        }
        DB::transaction(function () use ($request, $data) {
            $user = User::whereKey($request->user('web')->id)->lockForUpdate()->firstOrFail();
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Le mot de passe actuel a changé. Réessayez.'])->errorBag('password');
            }
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();
            LoginChallenge::where('user_id', $user->id)->whereNull('consumed_at')->delete();
            Password::broker('users')->deleteToken($user);
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
        });
        $request->user('web')->refresh();
        $request->session()->regenerate(true);

        return redirect()->route('profile.edit')->with('password_success', 'Votre mot de passe a été modifié.');
    }

    public function avatar(User $member)
    {
        abort_unless($member->avatar_path && Storage::disk('local')->exists($member->avatar_path), 404);

        return Storage::disk('local')->response($member->avatar_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
