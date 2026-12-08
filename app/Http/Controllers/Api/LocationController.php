<?php

namespace App\Http\Controllers\Api;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Location::class);

        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(LocationType::class)],
            'country' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $locations = Location::query()
            ->when($filters['type'] ?? null, fn ($q, $value) => $q->where('type', $value))
            ->when($filters['country'] ?? null, fn ($q, $value) => $q->where('country', $value))
            ->when($filters['search'] ?? null, function ($q, $value) {
                $like = '%'.addcslashes($value, '%_\\').'%';

                $q->where(fn ($inner) => $inner->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return LocationResource::collection($locations);
    }

    public function store(LocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        return (new LocationResource($location->refresh()))->response()->setStatusCode(201);
    }
}
