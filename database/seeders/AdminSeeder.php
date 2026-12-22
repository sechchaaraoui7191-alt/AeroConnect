<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminSeeder extends Seeder
{
    private const OWNER_EMAIL = 'souadechchaaraoui2007@gmail.com';

    public function run(): void
    {
        DB::transaction(function (): void {
            $accounts = DB::table('users')
                ->where(function ($query): void {
                    $query->where('email', self::OWNER_EMAIL)
                        ->orWhere('role', UserRole::Administrateur->value);
                })
                ->orderBy('id')->lockForUpdate()->get();

            $owners = $accounts->filter(fn ($account) => strcasecmp($account->email, self::OWNER_EMAIL) === 0);

            if ($owners->count() !== 1) {
                throw new RuntimeException('Le compte propriétaire existant doit être identifié de manière unique. Aucun compte ni mot de passe ne sera créé.');
            }

            $owner = $owners->sole();

            if ($owner->role !== UserRole::Administrateur->value) {
                DB::table('users')->where('id', $owner->id)
                    ->update(['role' => UserRole::Administrateur->value]);
            }

            DB::table('users')->where('role', UserRole::Administrateur->value)
                ->where('id', '!=', $owner->id)
                ->update(['role' => UserRole::Voyageur->value]);

            $admins = DB::table('users')->where('role', UserRole::Administrateur->value)->pluck('id');

            if ($admins->count() !== 1 || (int) $admins->sole() !== (int) $owner->id) {
                throw new RuntimeException('La vérification de l’administratrice unique a échoué.');
            }
        }, 3);
    }
}

