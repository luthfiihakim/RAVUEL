<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EtaUpdateRequest;
use App\Http\Resources\ShipmentDetailResource;
use App\Models\Shipment;
use App\Services\ShipmentService;

class EtaController extends Controller
{
    public function __construct(private ShipmentService $shipments)
    {
    }

    public function update(EtaUpdateRequest $request, Shipment $shipment): ShipmentDetailResource
    {
        $updated = $this->shipments->updateEta(
            $shipment,
            $request->validated('estimated_arrival_at'),
            $request->validated('reason'),
            $request->user()
        );

        return new ShipmentDetailResource(
            $updated->load(['customer', 'carrier', 'scenario', 'origin', 'destination', 'items'])
        );
    }
}
