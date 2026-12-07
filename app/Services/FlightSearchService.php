<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FlightSearchService
{
    public function searchOneWay(
        string $origin,
        string $destination,
        string $departureDate,
        int $adults = 1
    ): array {
        $apiKey = config('services.ignav.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('Ignav API key is missing.');
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'X-Api-Key' => $apiKey,
            ])
            ->timeout(30)
            ->post(
                config('services.ignav.base_url') . '/fares/one-way',
                [
                    'origin' => $origin,
                    'destination' => $destination,
                    'departure_date' => $departureDate,
                    'adults' => $adults,
                    'market' => 'MA',
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Ignav API request failed with status: ' . $response->status()
            );
        }

        $data = $response->json();

        if (! is_array($data) || ! isset($data['itineraries'])) {
            throw new RuntimeException('Invalid response received from Ignav.');
        }

        return $data;
    }
}