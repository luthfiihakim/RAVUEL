<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;

class TrackingEventController extends Controller
{
    public function __construct(private TrackingService $tracking)
    {
    }

    public function store(TrackingEventRequest $request, Shipment $shipment)
    {
        $this->tracking->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->to(route('shipments.show', $shipment).'#timeline')
            ->with('status', 'Tracking event added.');
    }
}
