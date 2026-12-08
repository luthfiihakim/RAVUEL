<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(private TrackingService $tracking)
    {
    }

    public function index(Shipment $shipment): AnonymousResourceCollection
    {
        Gate::authorize('view', $shipment);

        $currentLocation = $shipment->currentLocationEvent();

        return TrackingEventResource::collection(
            $shipment->trackingEvents()->with('creator')->paginate(50)
        )->additional([
            'current_location' => $currentLocation ? new TrackingEventResource($currentLocation) : null,
        ]);
    }

    public function store(TrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $event = $this->tracking->addEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event->load('creator')))
            ->response()
            ->setStatusCode(201);
    }
}
