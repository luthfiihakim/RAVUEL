<?php

namespace App\Http\Controllers;

use App\Http\Requests\EtaUpdateRequest;
use App\Models\Shipment;
use App\Services\ShipmentService;

class EtaController extends Controller
{
    public function __construct(private ShipmentService $shipments)
    {
    }

    public function update(EtaUpdateRequest $request, Shipment $shipment)
    {
        $this->shipments->updateEta(
            $shipment,
            $request->validated('estimated_arrival_at'),
            $request->validated('reason'),
            $request->user()
        );

        return redirect()
            ->to(route('shipments.show', $shipment).'#eta')
            ->with('status', 'ETA updated.');
    }
}
