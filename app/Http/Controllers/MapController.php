<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\MapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MapController extends Controller
{
    public function index(Request $request, MapService $maps)
    {
        Gate::authorize('viewAny', Shipment::class);

        return view('map.index', ['markers' => $maps->fleet($request->user())]);
    }
}
