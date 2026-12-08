<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScenarioRequest;
use App\Http\Resources\ScenarioResource;
use App\Models\Scenario;
use App\Services\EtaService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ScenarioController extends Controller
{
    public function __construct(private EtaService $eta)
    {
    }

    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Scenario::class);

        return ScenarioResource::collection(Scenario::orderBy('code')->get());
    }

    public function update(ScenarioRequest $request, Scenario $scenario): JsonResponse
    {
        $reevaluated = $this->eta->updateScenario($scenario, $request->validated());

        return response()->json([
            'data' => new ScenarioResource($scenario->refresh()),
            'meta' => ['shipments_reevaluated' => $reevaluated],
        ]);
    }
}
