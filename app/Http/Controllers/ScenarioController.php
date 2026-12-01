<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionType;
use App\Enums\ScenarioKpi;
use App\Http\Requests\ScenarioRequest;
use App\Models\Scenario;
use App\Services\EtaService;
use Illuminate\Support\Facades\Gate;

class ScenarioController extends Controller
{
    public function __construct(private EtaService $eta)
    {
    }

    public function index()
    {
        Gate::authorize('viewAny', Scenario::class);

        $scenarios = Scenario::withCount('shipments')->orderBy('code')->get();

        return view('scenarios.index', compact('scenarios'));
    }

    public function edit(Scenario $scenario)
    {
        Gate::authorize('update', $scenario);

        return view('scenarios.edit', [
            'scenario' => $scenario,
            'exceptionTypes' => ExceptionType::cases(),
            'kpis' => ScenarioKpi::cases(),
        ]);
    }

    public function update(ScenarioRequest $request, Scenario $scenario)
    {
        $reevaluated = $this->eta->updateScenario($scenario, $request->validated());

        return redirect()
            ->route('scenarios.index')
            ->with('status', "Scenario {$scenario->code} updated. {$reevaluated} shipment(s) re-evaluated.");
    }
}
