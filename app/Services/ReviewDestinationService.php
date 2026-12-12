<?php

namespace App\Services;

use App\Models\ReviewDestination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReviewDestinationService
{
    public function search(array $parameters): array
    {
        $reverse = isset($parameters['lat']);
        $query = $reverse
            ? ['lat' => round((float) $parameters['lat'], 5), 'lon' => round((float) $parameters['lon'], 5), 'limit' => 1, 'radius' => 100, 'lang' => 'fr']
            : ['q' => trim($parameters['q']), 'limit' => 8, 'lang' => 'fr'];
        $places = Cache::remember('review-geocode:cities-v2:'.hash('sha256', json_encode($query)), now()->addDay(), function () use ($reverse, $query) {
            $url = rtrim(config('reviews.geocoder'), '/').($reverse ? '/reverse' : '/api/');
            $url .= '?'.http_build_query($query).'&layer=city'.($reverse ? '' : '&layer=country');
            $response = Http::acceptJson()->withUserAgent('AeroConnect/1.0 (traveler destination search)')
                ->connectTimeout(4)->timeout(8)
                ->get($url)->throw();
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
                $kind = $p['type'] ?? $p['osm_value'] ?? 'place';
                if (! in_array($kind, ['city', 'town', 'village', 'hamlet', 'locality', 'country'], true)) {
                    continue;
                }
                $key = $p['osm_type'].':'.$p['osm_id'];
                $places[$key] = [
                    'external_key' => $key, 'name' => mb_substr($p['name'], 0, 255),
                    'country' => isset($p['country']) ? mb_substr($p['country'], 0, 255) : null,
                    'country_code' => isset($p['countrycode']) ? strtoupper(mb_substr($p['countrycode'], 0, 3)) : null,
                    'kind' => $kind,
                    'latitude' => (float) $c[1], 'longitude' => (float) $c[0],
                ];
            }

            return array_values($places);
        });

        return array_map(fn ($place) => $this->present($place), $places);
    }

    public function present(array $place): array
    {
        $place = $this->canonical($place);

        return $place + ['token' => Crypt::encryptString(json_encode(['place' => $place, 'expires' => now()->addDays(7)->timestamp]))];
    }

    public function decode(string $token): array
    {
        try {
            $data = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
            if (($data['expires'] ?? 0) < now()->timestamp || ! isset($data['place']['external_key'])) {
                throw new \RuntimeException;
            }

            return $this->canonical($data['place']);
        } catch (Throwable) {
            throw ValidationException::withMessages(['place' => 'Recherchez à nouveau votre destination pour la sélectionner.']);
        }
    }

    private function canonical(array $place): array
    {
        // OSM may describe one city by both a node and an administrative relation.
        // Reuse the city's existing review record so map clicks find its experiences.
        $existing = ReviewDestination::where('external_key', $place['external_key'])->first();
        if (! $existing && ! empty($place['country_code'])) {
            $isCountry = $place['kind'] === 'country';
            $existing = ReviewDestination::where('country_code', $place['country_code'])
                ->where('kind', $isCountry ? '=' : '!=', 'country')->get()
                ->first(fn ($candidate) => Str::lower(Str::ascii($candidate->name)) === Str::lower(Str::ascii($place['name']))
                    && ($isCountry || (abs($candidate->latitude - $place['latitude']) < .25 && abs($candidate->longitude - $place['longitude']) < .25)));
        }

        return $existing ? $existing->only(['external_key', 'name', 'country', 'country_code', 'kind', 'latitude', 'longitude']) : $place;
    }
}
