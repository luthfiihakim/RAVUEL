<?php

namespace App\Http\Controllers\Api;

use App\Enums\CarrierMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CarrierController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Carrier::class);

        $filters = $request->validate([
            'mode' => ['nullable', Rule::enum(CarrierMode::class)],
            'is_active' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $carriers = Carrier::query()
            ->when($filters['mode'] ?? null, fn ($q, $value) => $q->where('mode', $value))
            ->when(
                array_key_exists('is_active', $filters) && $filters['is_active'] !== null,
                fn ($q) => $q->where('is_active', (bool) $filters['is_active'])
            )
            ->when($filters['search'] ?? null, function ($q, $value) {
                $like = '%'.addcslashes($value, '%_\\').'%';

                $q->where(fn ($inner) => $inner->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return CarrierResource::collection($carriers);
    }

    public function store(CarrierRequest $request): JsonResponse
    {
        $carrier = Carrier::create($request->validated());

        return (new CarrierResource($carrier->refresh()))->response()->setStatusCode(201);
    }
}
