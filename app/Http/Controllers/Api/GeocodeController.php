<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\External\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GeocodeController extends Controller
{
    public function __invoke(Request $request, GeocodingService $geocoding): JsonResponse
    {
        Gate::authorize('create', Location::class);

        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:100']]);

        return response()->json(['data' => $geocoding->search($data['q'])]);
    }
}
