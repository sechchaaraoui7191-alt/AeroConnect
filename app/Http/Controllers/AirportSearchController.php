<?php

namespace App\Http\Controllers;

use App\Services\AirportSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AirportSearchController extends Controller
{
    public function __invoke(
        Request $request,
        AirportSearchService $airportSearch
    ): JsonResponse {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'q.required' => 'Saisissez une ville ou un aéroport.',
            'q.min' => 'Saisissez au moins 2 caractères.',
        ]);

        try {
            $airports = $airportSearch->search($validated['q']);

            return response()->json([
                'airports' => $airports,
            ]);
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Impossible de rechercher les aéroports pour le moment.',
            ], 502);
        }
    }
}