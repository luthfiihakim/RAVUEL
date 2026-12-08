<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\ShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\MapService;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $shipments, private EtaService $eta, private MapService $maps)
    {
    }

    public function index(ShipmentFilterRequest $request)
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $request->safe()->only([
            'status', 'carrier_id', 'scenario_id', 'is_delayed', 'search', 'date_from', 'date_to',
        ]);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination', 'scenario'])
            ->applyFilters($filters)
            ->applySort($request->validated('sort'))
            ->paginate((int) ($request->validated('per_page') ?: 10))
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $request->validated(),
            'hasFilters' => collect($filters)->contains(fn ($value) => $value !== null && $value !== ''),
            'carriers' => Carrier::orderBy('name')->get(['id', 'name']),
            'scenarios' => Scenario::orderBy('code')->get(['id', 'code', 'name']),
            'statuses' => ShipmentStatus::cases(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.form', $this->formData(new Shipment()));
    }

    public function store(ShipmentRequest $request)
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Shipment created.');
    }

    public function show(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer', 'creator', 'carrier', 'scenario', 'origin', 'destination', 'items',
            'trackingEvents.creator', 'exceptions.reporter', 'exceptions.resolver',
        ]);

        $canAddTracking = Gate::allows('addTracking', $shipment);

        return view('shipments.show', [
            'shipment' => $shipment,
            'currentLocation' => $shipment->currentLocationEvent(),
            'canAddTracking' => $canAddTracking,
            'locations' => $canAddTracking ? Location::orderBy('name')->get() : collect(),
            'allowedStatuses' => $shipment->current_status->allowedTransitions(),
            'eta' => $this->eta->explain($shipment),
            'map' => $this->maps->shipment($shipment),
            'canUpdateEta' => Gate::allows('updateEta', $shipment),
            'canManageExceptions' => Gate::allows('manageExceptions', $shipment),
        ]);
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $shipment->load('items');

        return view('shipments.form', $this->formData($shipment));
    }

    public function update(ShipmentRequest $request, Shipment $shipment)
    {
        $this->shipments->update($shipment, $request->validated());

        return redirect()->route('shipments.show', $shipment)->with('status', 'Shipment updated.');
    }

    public function destroy(Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);

        $shipment->delete();

        return redirect()->route('shipments.index')->with('status', 'Shipment deleted.');
    }

    private function formData(Shipment $shipment): array
    {
        return [
            'shipment' => $shipment,
            'customers' => User::where('role', UserRole::Customer->value)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'scenarios' => Scenario::where('is_active', true)->orderBy('code')->get(),
            'locations' => Location::orderBy('name')->get(),
        ];
    }
}
