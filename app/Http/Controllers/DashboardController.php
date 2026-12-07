<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\FlightSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use RuntimeException;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        FlightSearchService $flightSearch
    ): View|JsonResponse {
        $searchApplied = $request->query('search') === '1';

        $validated = $request->validate([
            'origin' => [
                $searchApplied ? 'required' : 'nullable',
                'string',
                'regex:/^[A-Z]{3}$/',
            ],
            'destination' => [
                $searchApplied ? 'required' : 'nullable',
                'string',
                'regex:/^[A-Z]{3}$/',
            ],
            'origin_label' => [
                $searchApplied ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            'destination_label' => [
                $searchApplied ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            'date' => [
                $searchApplied ? 'required' : 'nullable',
                'date_format:Y-m-d',
            ],
        ], [
            'origin.required' => 'Choisissez un aeroport de depart.',
            'origin.regex' => 'Code aeroport de depart invalide.',
            'destination.required' => 'Choisissez un aeroport d arrivee.',
            'destination.regex' => 'Code aeroport d arrivee invalide.',
            'origin_label.required' => 'Choisissez un aeroport de depart.',
            'destination_label.required' => 'Choisissez un aeroport d arrivee.',
            'date.required' => 'Choisissez une date.',
            'date.date_format' => 'Choisissez une date valide.',
        ]);

        $origin = $validated['origin_label'] ?? '';
        $destination = $validated['destination_label'] ?? '';

        $originCode = $validated['origin'] ?? '';
        $destinationCode = $validated['destination'] ?? '';

        $date = $validated['date'] ?? now()->toDateString();

        $announcements = Announcement::active()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        // Premiere ouverture : aucune donnee de demonstration.
        if (! $searchApplied) {
            return view('dashboard', [
                'announcements' => $announcements,
                'allFlights' => [],
                'flights' => [],
                'trackedFlight' => null,
                'origin' => $origin,
                'destination' => $destination,
                'originCode' => $originCode,
                'destinationCode' => $destinationCode,
                'date' => $date,
                'dateLabel' => Carbon::parse($date)
                    ->locale('fr')
                    ->translatedFormat('d M'),
                'searchApplied' => false,
                'user' => $request->user('web'),
            ]);
        }

        try {
            // Recherche des vols reels avec Ignav.
            $result = $flightSearch->searchOneWay(
                $originCode,
                $destinationCode,
                $date
            );

            $flights = $this->normalizeFlights(
                $result['itineraries'],
                $origin,
                $destination,
                $date
            );

            if ($request->wantsJson()) {
                 return response()->json([
                    'flights' => $flights,
                    'date' => $date,
                ]);
            }

            return view('dashboard', [
                'announcements' => $announcements,
                'allFlights' => $flights,
                'flights' => $flights,
                'trackedFlight' => null,
                'origin' => $origin,
                'destination' => $destination,
                'originCode' => $originCode,
                'destinationCode' => $destinationCode,
                'date' => $date,
                'dateLabel' => Carbon::parse($date)
                    ->locale('fr')
                    ->translatedFormat('d M'),
                'searchApplied' => true,
                'user' => $request->user('web'),
            ]);
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Impossible de recuperer les vols pour le moment.',
            ], 502);
        }
    }

    private function normalizeFlights(
        array $itineraries,
        string $origin,
        string $destination,
        string $date
    ): array {
        $flights = [];

        foreach ($itineraries as $index => $itinerary) {
            $segments = $itinerary['outbound']['segments'] ?? [];

            if (empty($segments)) {
                continue;
            }

            $firstSegment = $segments[0];
            $lastSegment = $segments[count($segments) - 1];

            $departureDateTime = $firstSegment['departure_time_local'] ?? '';
            $arrivalDateTime = $lastSegment['arrival_time_local'] ?? '';

            if ($departureDateTime === '' || $arrivalDateTime === '') {
                continue;
            }

            $carrierCode = $firstSegment['marketing_carrier_code'] ?? '';
            $flightNumber = $firstSegment['flight_number'] ?? '';

            $price = $itinerary['price'] ?? [];

            $flights[] = [
                'id' => (string) ($itinerary['ignav_id'] ?? 'ignav-' . $index),
                'number' => trim($carrierCode . ' ' . $flightNumber),
                'origin' => $origin,
                'destination' => $destination,
                'date' => $date,
                'departure' => substr($departureDateTime, 11, 5),
                'arrival' => substr($arrivalDateTime, 11, 5),
                'duration_minutes' => (int) ($itinerary['outbound']['duration_minutes'] ?? 0),
                'price' => (float) ($price['amount'] ?? 0),
                'currency' => $price['currency'] ?? 'MAD',
                'gate' => '',
                'terminal' => '',
                'boarding' => '',
                'status' => 'unknown',
                'status_label' => 'Statut non communique',
                'delay_minutes' => 0,
            ];
        }

        return $flights;
    }
}