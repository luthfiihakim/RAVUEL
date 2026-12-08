<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExceptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExceptionRequest;
use App\Http\Requests\ExceptionUpdateRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptions)
    {
    }

    public function index(Shipment $shipment): AnonymousResourceCollection
    {
        Gate::authorize('view', $shipment);

        return ExceptionResource::collection(
            $shipment->exceptions()->with(['reporter', 'resolver'])->get()
        );
    }

    public function store(ExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $exception = $this->exceptions->open($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception->load(['reporter', 'resolver'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ExceptionUpdateRequest $request, ShipmentException $exception): ExceptionResource
    {
        $updated = $this->exceptions->transition(
            $exception,
            ExceptionStatus::from($request->validated('status')),
            $request->validated('resolution_notes'),
            $request->user()
        );

        return new ExceptionResource($updated->load(['reporter', 'resolver']));
    }
}
