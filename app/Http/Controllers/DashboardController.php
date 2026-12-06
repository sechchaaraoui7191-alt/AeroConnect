<?php

namespace App\Http\Controllers;

use App\Support\DemoFlightCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        $airports = DemoFlightCatalog::airports();
        $cities = array_column($airports, 'city');
        $validated = $request->validate([
            'origin' => ['nullable', 'string', Rule::in($cities)],
            'destination' => ['nullable', 'string', Rule::in($cities)],
            'date' => ['nullable', 'string', 'date_format:Y-m-d'],
        ], [
            'origin.string' => 'Choisissez une ville de départ valide.',
            'origin.in' => 'Choisissez une ville de départ proposée dans la liste.',
            'destination.string' => 'Choisissez une ville d’arrivée valide.',
            'destination.in' => 'Choisissez une ville d’arrivée proposée dans la liste.',
            'date.string' => 'Choisissez une date valide.',
            'date.date_format' => 'Choisissez une date valide au format AAAA-MM-JJ.',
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

        if ($request->wantsJson()) {
            return response()->json([
                'flights' => $flights,
                'date' => $date,
                'demo' => true,
            ]);
        }

        return view('dashboard', [
            'announcements' => \App\Models\Announcement::active()->orderByDesc('published_at')->orderByDesc('id')->limit(3)->get(),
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
