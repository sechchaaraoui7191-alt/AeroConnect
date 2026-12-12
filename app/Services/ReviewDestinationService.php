<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReviewDestinationService
{
    public function search(array $parameters): array
    {
        $reverse = isset($parameters['lat']);
        $query = $reverse
            ? ['lat' => round((float) $parameters['lat'], 5), 'lon' => round((float) $parameters['lon'], 5), 'limit' => 5, 'lang' => 'fr']
            : ['q' => trim($parameters['q']), 'limit' => 8, 'lang' => 'fr'];
        $places = Cache::remember('review-geocode:'.hash('sha256', json_encode($query)), now()->addDay(), function () use ($reverse, $query) {
            $response = Http::acceptJson()->withUserAgent('AeroConnect/1.0 (traveler destination search)')
                ->connectTimeout(4)->timeout(8)
                ->get(rtrim(config('reviews.geocoder'), '/').($reverse ? '/reverse' : '/api/'), $query)->throw();
            $places = [];
            foreach (array_slice($response->json('features', []), 0, 8) as $feature) {
                $p = $feature['properties'] ?? [];
                $c = $feature['geometry']['coordinates'] ?? [];
                if (! isset($p['osm_id'], $p['osm_type'], $p['name'], $c[0], $c[1]) || ! is_numeric($c[0]) || ! is_numeric($c[1])) {
                    continue;
                }
                if (abs((float) $c[1]) > 90 || abs((float) $c[0]) > 180) {
                    continue;
                }
                $key = $p['osm_type'].':'.$p['osm_id'];
                $places[$key] = [
                    'external_key' => $key, 'name' => mb_substr($p['name'], 0, 255),
                    'country' => isset($p['country']) ? mb_substr($p['country'], 0, 255) : null,
                    'country_code' => isset($p['countrycode']) ? strtoupper(mb_substr($p['countrycode'], 0, 3)) : null,
                    'kind' => mb_substr($p['type'] ?? $p['osm_value'] ?? 'place', 0, 40),
                    'latitude' => (float) $c[1], 'longitude' => (float) $c[0],
                ];
            }

            return array_values($places);
        });

        return array_map(fn ($place) => $this->present($place), $places);
    }

    public function present(array $place): array
    {
        return $place + ['token' => Crypt::encryptString(json_encode(['place' => $place, 'expires' => now()->addDays(7)->timestamp]))];
    }

    public function decode(string $token): array
    {
        try {
            $data = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
            if (($data['expires'] ?? 0) < now()->timestamp || ! isset($data['place']['external_key'])) {
                throw new \RuntimeException;
            }

            return $data['place'];
        } catch (Throwable) {
            throw ValidationException::withMessages(['place' => 'Recherchez à nouveau votre destination pour la sélectionner.']);
        }
    }
}
