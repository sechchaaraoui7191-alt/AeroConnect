<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = User::where('role', UserRole::Administrateur->value)->get();

        if ($admins->count() > 1) {
            throw new RuntimeException(
                'Plusieurs administrateurs existent. Une vérification manuelle est nécessaire.'
            );
        }

        if ($admins->count() === 1) {
            $this->command?->info(
                'Un administrateur existe déjà. Son compte et son mot de passe ont été conservés.'
            );

            return;
        }

        throw new RuntimeException(
            'Aucun administrateur trouvé. Une création initiale sécurisée est nécessaire.'
        );
    }
}

