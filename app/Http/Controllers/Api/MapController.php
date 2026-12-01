<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\External\WeatherService;
use App\Services\MapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MapController extends Controller
{
    public function map(Shipment $shipment, MapService $maps): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json(['data' => $maps->shipment($shipment)]);
    }

    public function weather(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json(['data' => $weather->forShipment($shipment)]);
    }
}
