<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AirportSearchService
{
    public function search(string $query, int $limit = 10): array
    {
        $apiKey = config('services.ignav.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('Ignav API key is missing.');
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'X-Api-Key' => $apiKey,
            ])
            ->timeout(15)
            ->get(
                config('services.ignav.base_url') . '/airports',
                [
                    'q' => $query,
                    'limit' => min(max($limit, 1), 20),
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Ignav airport search failed with status: ' . $response->status()
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Invalid airport response from Ignav.');
        }

        return $data;
    }
}