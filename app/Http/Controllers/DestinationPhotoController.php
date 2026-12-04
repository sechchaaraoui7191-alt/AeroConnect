<?php

namespace App\Http\Controllers;

use App\Services\DestinationPhotoService;
use App\Support\DemoFlightCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DestinationPhotoController extends Controller
{
    public function __invoke(Request $request, DestinationPhotoService $photos): JsonResponse
    {
        $validated = $request->validate([
            'destination' => ['required', 'string', Rule::in(array_column(DemoFlightCatalog::airports(), 'city'))],
        ], [
            'destination.required' => 'Choisissez une destination.',
            'destination.string' => 'Choisissez une destination valide.',
            'destination.in' => 'Choisissez une destination proposée dans la liste.',
        ]);

        return response()->json([
            'city' => $validated['destination'],
            'photo' => $photos->forCity($validated['destination']),
        ]);
    }
}
