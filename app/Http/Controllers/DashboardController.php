<?php

namespace App\Http\Controllers;

use App\Support\DemoFlightCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $airports = DemoFlightCatalog::airports();
        $cities = array_column($airports, 'city');
        $validated = $request->validate([
            'origin' => ['nullable', 'string', Rule::in($cities)],
            'destination' => ['nullable', 'string', Rule::in($cities)],
            'date' => ['nullable', 'string', 'date_format:Y-m-d'],
        ]);

        $demoDate = now()->format('Y-m-d');
        $origin = array_key_exists('origin', $validated) ? ($validated['origin'] ?? '') : 'Marrakech';
        $destination = array_key_exists('destination', $validated) ? ($validated['destination'] ?? '') : 'Paris';
        $date = $validated['date'] ?? $demoDate;
        $searchApplied = $request->query('search') === '1';
        $allFlights = DemoFlightCatalog::all();
        $flights = $allFlights;

        if ($searchApplied) {
            $flights = $date !== $demoDate ? [] : array_values(array_filter(
                $allFlights,
                static fn (array $flight): bool => ($origin === '' || $flight['origin'] === $origin)
                    && ($destination === '' || $flight['destination'] === $destination),
            ));
        }

        return view('dashboard', [
            'allFlights' => $allFlights,
            'flights' => $flights,
            'trackedFlight' => $allFlights[0],
            'airports' => $airports,
            'origin' => $origin,
            'destination' => $destination,
            'date' => $date,
            'dateLabel' => Carbon::createFromFormat('!Y-m-d', $demoDate)->locale('fr')->translatedFormat('d M'),
            'searchApplied' => $searchApplied,
            'user' => $request->user('web'),
            'demoDate' => $demoDate,
        ]);
    }
}
