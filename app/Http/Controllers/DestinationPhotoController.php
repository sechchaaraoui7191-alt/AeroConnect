<?php

namespace App\Http\Controllers;

use App\Services\DestinationPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DestinationPhotoController extends Controller
{
    public function __invoke(Request $request, DestinationPhotoService $photos): JsonResponse
    {
        $validated = $request->validate([
            'destination' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'destination.required' => 'Choisissez une destination.',
            'destination.string' => 'Choisissez une destination valide.',
            'destination.min' => 'Choisissez une destination valide.',
            'destination.max' => 'Cette destination est trop longue.',
        ]);

        return response()->json([
            'city' => $validated['destination'],
            'photo' => $photos->forCity($validated['destination']),
        ]);
    }
}