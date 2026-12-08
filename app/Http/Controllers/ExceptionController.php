<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionStatus;
use App\Http\Requests\ExceptionRequest;
use App\Http\Requests\ExceptionUpdateRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;

class ExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptions)
    {
    }

    public function store(ExceptionRequest $request, Shipment $shipment)
    {
        $this->exceptions->open($shipment, $request->validated(), $request->user());

        return redirect()
            ->to(route('shipments.show', $shipment).'#exceptions')
            ->with('status', 'Exception opened.');
    }

    public function update(ExceptionUpdateRequest $request, ShipmentException $exception)
    {
        $this->exceptions->transition(
            $exception,
            ExceptionStatus::from($request->validated('status')),
            $request->validated('resolution_notes'),
            $request->user()
        );

        return redirect()
            ->to(route('shipments.show', $exception->shipment_id).'#exceptions')
            ->with('status', 'Exception updated.');
    }
}
