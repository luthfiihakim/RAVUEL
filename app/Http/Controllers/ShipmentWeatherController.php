<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\External\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ShipmentWeatherController extends Controller
{
    public function __invoke(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json(['data' => $weather->forShipment($shipment)]);
    }
}
