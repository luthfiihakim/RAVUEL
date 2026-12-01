<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\ShipmentRequest;
use App\Http\Resources\ShipmentDetailResource;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    private const RELATIONS = ['customer', 'carrier', 'scenario', 'origin', 'destination', 'items'];

    public function __construct(private ShipmentService $shipments)
    {
    }

    public function index(ShipmentFilterRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $request->safe()->only([
            'status', 'carrier_id', 'scenario_id', 'origin_location_id', 'destination_location_id',
            'is_delayed', 'search', 'date_from', 'date_to',
        ]);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'scenario', 'origin', 'destination'])
            ->applyFilters($filters)
            ->applySort($request->validated('sort'))
            ->paginate((int) ($request->validated('per_page') ?: 15))
            ->withQueryString();

        return ShipmentResource::collection($shipments);
    }

    public function store(ShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return (new ShipmentDetailResource($shipment->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Shipment $shipment): ShipmentDetailResource
    {
        Gate::authorize('view', $shipment);

        return new ShipmentDetailResource($shipment->load(self::RELATIONS));
    }

    public function update(ShipmentRequest $request, Shipment $shipment): ShipmentDetailResource
    {
        $this->shipments->update($shipment, $request->validated());

        return new ShipmentDetailResource($shipment->refresh()->load(self::RELATIONS));
    }

    public function destroy(Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $shipment->delete();

        return response()->json(null, 204);
    }
}
