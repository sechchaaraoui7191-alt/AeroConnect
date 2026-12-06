<?php

namespace Database\Seeders;

use App\Models\Announcement;
use Illuminate\Database\Seeder;

class AnnouncementDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Les annonces de démonstration sont réservées aux environnements local et de test.');
        }

        foreach ([
            ['[Démo] Informations du terminal', 'information', 'Exemple fictif : consultez les panneaux pour connaître votre porte d’embarquement.'],
            ['[Démo] Services aux voyageurs', 'services', 'Exemple fictif : un point d’information est disponible dans le terminal.'],
            ['[Démo] Aménagement des accès', 'travaux', 'Exemple fictif : suivez la signalisation temporaire pour rejoindre le terminal.'],
        ] as [$title, $category, $content]) {
            Announcement::firstOrCreate(['title' => $title], [
                'content' => $content, 'category' => $category,
                'status' => 'published', 'published_at' => now(), 'expires_at' => now()->addDays(7),
            ]);
        }
    }
}
