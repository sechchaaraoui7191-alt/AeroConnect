<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class PresentationSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Cet import est réservé à une installation locale ou de test.');
        }

        $folder = database_path('presentation');
        $data = json_decode(file_get_contents($folder.'/contenus.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach (array_merge($data['posts'], $data['announcements']) as $row) {
            foreach ($row['photos'] as $path) {
                if (!preg_match('~^(post-images|announcement-images)/[A-Za-z0-9]+\.(jpg|jpeg|png|webp)$~', $path) || !is_file($folder.'/media/'.$path)) {
                    throw new RuntimeException('Une image de présentation est absente ou invalide.');
                }
                if (Storage::disk('local')->exists($path) && hash_file('sha256', $folder.'/media/'.$path) !== hash('sha256', Storage::disk('local')->get($path))) {
                    throw new RuntimeException('Un fichier existant différent ne peut pas être remplacé.');
                }
            }
        }

        DB::transaction(function () use ($data, $folder): void {
            $owner = User::where('email', 'souadechchaaraoui2007@gmail.com')->lockForUpdate()->first();

            if (!$owner) {
                $validated = Validator::make(['password' => config('presentation.admin_password')], [
                    'password' => ['required', 'string', Password::defaults()],
                ], ['password.required' => 'Définissez PRESENTATION_ADMIN_PASSWORD dans votre fichier .env local.'])->validate();

                $owner = new User([
                    'name' => 'Souad Echchaaraoui',
                    'email' => 'souadechchaaraoui2007@gmail.com',
                    'password' => $validated['password'],
                    'role' => UserRole::Voyageur,
                ]);
                $owner->email_verified_at = now();
                $owner->save();
            }

            foreach ([Post::class => 'posts', Announcement::class => 'announcements'] as $class => $key) {
                foreach ($data[$key] as $row) {
                    $item = $class::where('author_id', $owner->id)->where('title', $row['title'])->first();
                    if ($item) {
                        continue;
                    }
                    $photos = $row['photos'];
                    unset($row['photos']);
                    $item = new $class;
                    $item->forceFill($row);
                    $item->author()->associate($owner);
                    $item->image_paths = $photos ?: null;
                    $item->image_path = $photos[0] ?? null;
                    foreach ($photos as $path) {
                        if (!Storage::disk('local')->exists($path) && !Storage::disk('local')->put($path, file_get_contents($folder.'/media/'.$path))) {
                            throw new RuntimeException('Impossible de copier une image de présentation.');
                        }
                    }
                    $item->save();
                }
            }

            $this->call(AdminSeeder::class);
        });
    }
}
