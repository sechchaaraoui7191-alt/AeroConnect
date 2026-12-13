<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ReviewDestination;
use App\Models\TravelerReview;
use App\Services\ReviewDestinationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TravelerReviewController extends Controller
{
    private function authorizeManagement(Request $request, TravelerReview $review): void
    {
        abort_unless($request->user()->id === $review->author_id || $request->user()->role === UserRole::Administrateur, 403);
    }

    public function update(Request $request, TravelerReview $review)
    {
        $this->authorizeManagement($request, $review);
        $input = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|min:10|max:5000',
            'remove_images' => 'nullable|array|max:5',
            'remove_images.*' => 'required|integer|min:0|distinct',
            'images' => 'nullable|array|max:5',
            'images.*' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $original = $review->image_paths ?? [];
        $remove = array_map('intval', $input['remove_images'] ?? []);
        foreach ($remove as $index) {
            abort_unless(array_key_exists($index, $original), 422);
        }
        $kept = array_values(array_diff_key($original, array_flip($remove)));
        $files = $request->file('images', []);
        if (count($kept) + count($files) > 5) {
            throw ValidationException::withMessages(['images' => 'Vous pouvez conserver 5 photos au maximum.']);
        }
        $added = [];
        try {
            foreach ($files as $file) {
                $path = $file->store('review-images', 'local');
                abort_unless(is_string($path) && $path !== '', 500);
                $added[] = $path;
            }
            $review->fill(['rating' => $input['rating'], 'body' => $input['body']]);
            $review->image_paths = array_merge($kept, $added);
            $review->save();
        } catch (Throwable $e) {
            Storage::disk('local')->delete($added);
            throw $e;
        }
        Storage::disk('local')->delete(array_values(array_intersect_key($original, array_flip($remove))));

        return redirect()->route('reviews.index', ['destination' => $review->review_destination_id]);
    }

    public function destroy(Request $request, TravelerReview $review)
    {
        $this->authorizeManagement($request, $review);
        $destination = $review->review_destination_id;
        $paths = $review->image_paths ?? [];
        $review->delete();
        Storage::disk('local')->delete($paths);

        return redirect()->route('reviews.index', ['destination' => $destination])->with('success', 'L’avis a été supprimé.');
    }

    public function index(Request $request, ReviewDestinationService $places)
    {
        $input = $request->validate(['place' => 'nullable|string|max:5000', 'destination' => 'nullable|integer|exists:review_destinations,id', 'q' => 'nullable|string|min:2|max:120', 'city' => 'nullable|string|min:2|max:120']);
        $city = trim($input['city'] ?? '');
        $place = null;
        if (! empty($input['destination'])) {
            $destination = ReviewDestination::findOrFail($input['destination']);
            $place = $places->present($destination->only(['external_key', 'name', 'country', 'country_code', 'kind', 'latitude', 'longitude']));
        } elseif (! empty($input['place'])) {
            $place = $places->present($places->decode($input['place']));
        }
        $results = [];
        $searchError = null;
        if ($city !== '') {
            $matches = ReviewDestination::whereRaw('LOWER(name) = ?', [mb_strtolower($city)])->where('kind', '!=', 'country')->orderBy('id')->get();
            if ($matches->isNotEmpty()) {
                $place = $places->present($matches->first()->only(['external_key', 'name', 'country', 'country_code', 'kind', 'latitude', 'longitude']));
            } else {
                try {
                    $results = $places->search(['q' => $city]);
                    $place = collect($results)->first(fn ($result) => $result['kind'] !== 'country' && mb_strtolower($result['name']) === mb_strtolower($city));
                } catch (Throwable) {
                    $searchError = 'La recherche de cette ville est momentanément indisponible.';
                }
                if (! $place && ! $searchError) {
                    $searchError = 'Aucun avis disponible pour cette ville. Recherchez-la sur la carte pour partager votre expérience.';
                }
            }
        } elseif (! empty($input['q'])) {
            try {
                $results = $places->search(['q' => $input['q']]);
            } catch (Throwable) {
                $searchError = 'La recherche est momentanément indisponible. Vous pouvez sélectionner une destination déjà présente sur la carte.';
            }
            if (! $place && $results) {
                $place = $results[0];
            }
        }
        $query = TravelerReview::query()->with(['author', 'destination']);
        if ($city !== '') {
            $query->whereHas('destination', fn ($query) => $query->whereRaw('LOWER(name) = ?', [mb_strtolower($city)])->where('kind', '!=', 'country'));
        } elseif ($place) {
            $query->whereHas('destination', function ($query) use ($place) {
                if ($place['kind'] === 'country' && $place['country_code']) {
                    $query->where('country_code', $place['country_code']);
                } else {
                    $query->where('external_key', $place['external_key']);
                }
            });
        }
        $count = (clone $query)->count();
        $average = round((float) (clone $query)->avg('rating'), 1);
        $reviews = $query->latest('id')->simplePaginate(9)->withQueryString();
        $data = ['user' => $request->user(), 'place' => $place, 'reviews' => $reviews, 'count' => $count, 'average' => $average, 'results' => $results, 'searchError' => $searchError];
        if ($request->expectsJson()) {
            return response()->json(['html' => view('reviews.list', $data)->render(), 'place' => $place]);
        }
        $data['markers'] = ReviewDestination::has('reviews')->withCount('reviews')->withAvg('reviews', 'rating')->get()
            ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'country' => $d->country, 'lat' => $d->latitude, 'lon' => $d->longitude, 'count' => $d->reviews_count, 'average' => round((float) $d->reviews_avg_rating, 1)]);

        return view('reviews.index', $data);
    }

    public function search(Request $request, ReviewDestinationService $places)
    {
        $input = $request->validate(['q' => 'required_without:lat|nullable|string|min:2|max:120', 'lat' => 'required_without:q|nullable|numeric|between:-90,90', 'lon' => 'required_with:lat|nullable|numeric|between:-180,180']);
        try {
            return response()->json(['places' => $places->search($input)]);
        } catch (Throwable) {
            return response()->json(['message' => 'La recherche des destinations est indisponible. Réessayez dans un instant.'], 503);
        }
    }

    public function store(Request $request, ReviewDestinationService $places)
    {
        $input = $request->validate([
            'place' => 'required|string|max:5000', 'rating' => 'required|integer|between:1,5', 'body' => 'required|string|min:10|max:5000',
            'images' => 'nullable|array|max:5', 'images.*' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['rating.between' => 'Choisissez une note entre 1 et 5 étoiles.', 'body.min' => 'Décrivez votre expérience en au moins 10 caractères.', 'images.max' => 'Vous pouvez ajouter 5 photos au maximum.']);
        $place = $places->decode($input['place']);
        $paths = [];
        try {
            foreach ($request->file('images', []) as $file) {
                $path = $file->store('review-images', 'local');
                abort_unless(is_string($path) && $path !== '', 500);
                $paths[] = $path;
            }
            $destination = DB::transaction(function () use ($place, $input, $request, $paths) {
                $destination = ReviewDestination::firstOrCreate(['external_key' => $place['external_key']], $place);
                $review = new TravelerReview(['rating' => $input['rating'], 'body' => $input['body']]);
                $review->author()->associate($request->user());
                $review->destination()->associate($destination);
                $review->image_paths = $paths;
                $review->save();

                return $destination;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($paths);
            throw $e;
        }

        return redirect()->route('reviews.index', ['destination' => $destination->id])->with('success', 'Votre expérience a été publiée. Merci pour votre partage !');
    }

    public function image(TravelerReview $review, string $photo)
    {
        $path = ($review->image_paths ?? [])[(int) $photo] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
