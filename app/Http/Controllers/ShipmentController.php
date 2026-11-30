<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ExternalApiService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Thin HTTP layer: validation lives in FormRequests, business rules in Services,
 * authorization in ShipmentPolicy (+ route-model binding in AppServiceProvider).
 */
class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected ExceptionService $exceptionService,
        protected EtaService $etaService,
    ) {
    }

    public function index(Request $request, ExternalApiService $externalApiService)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:'.implode(',', config('cargotrace.statuses')),
            'carrier_id' => 'nullable|integer',
            'origin_location_id' => 'nullable|integer',
            'destination_location_id' => 'nullable|integer',
            'delayed' => 'nullable|in:0,1',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'sort' => 'nullable|string',
            'dir' => 'nullable|in:asc,desc',
        ]);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->filter($request->only([
                'search', 'status', 'carrier_id', 'origin_location_id', 'destination_location_id',
                'delayed', 'date_from', 'date_to', 'sort', 'dir',
            ]))
            ->paginate(10)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'customers' => User::where('role', 'customer')->orderBy('name')->get(),
            'exchangeRates' => $externalApiService->getExchangeRates(),
        ]);
    }

    public function show(Shipment $shipment, ExternalApiService $externalApiService)
    {
        // Route binding already authorizes 'view' (customers only get their own -> 404/403).
        Gate::authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents.location', 'exceptions']);

        return view('shipments.show', [
            'shipment' => $shipment,
            'etaEvaluation' => $this->etaService->evaluateDelay($shipment),
            'destinationWeather' => $externalApiService->getLocationWeather(
                (float) $shipment->destination->latitude,
                (float) $shipment->destination->longitude
            ),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created.");
    }

    public function addTrackingEvent(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageTracking', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return back()->with('success', 'Tracking event added.');
    }

    public function reportException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return back()->with('success', 'Exception reported.');
    }

    public function resolveException(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        Gate::authorize('manageExceptions', $exception->shipment);

        $this->exceptionService->updateStatus($exception, $request->validated('status'), $request->user());

        return back()->with('success', 'Exception status updated.');
    }
}
