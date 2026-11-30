<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentExceptionResource;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\TrackingEventResource;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ShipmentApiController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected ExceptionService $exceptionService,
    ) {
    }

    /* ------------------------------ Shipments ------------------------------ */

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:'.implode(',', config('cargotrace.statuses')),
            'carrier_id' => 'nullable|integer',
            'origin_location_id' => 'nullable|integer',
            'destination_location_id' => 'nullable|integer',
            'delayed' => 'nullable|in:0,1,true,false',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'sort' => 'nullable|string',
            'dir' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->filter($request->only([
                'search', 'status', 'carrier_id', 'origin_location_id', 'destination_location_id',
                'delayed', 'date_from', 'date_to', 'sort', 'dir',
            ]))
            ->paginate((int) $request->integer('per_page', 15))
            ->withQueryString();

        return ShipmentResource::collection($shipments);
    }

    public function show(Request $request, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);

        return (new ShipmentResource($shipment))->additional([
            'current_location' => $shipment->current_location,
        ]);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return (new ShipmentResource($shipment))->response()->setStatusCode(201);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $shipment = $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return new ShipmentResource($shipment);
    }

    public function destroy(Request $request, Shipment $shipment): Response
    {
        Gate::authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment, $request->user());

        return response()->noContent();
    }

    /* ------------------------------- Tracking ------------------------------ */

    public function tracking(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return TrackingEventResource::collection($shipment->trackingEvents()->with('location')->get());
    }

    public function storeTracking(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageTracking', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event))->response()->setStatusCode(201);
    }

    /* ------------------------------ Exceptions ----------------------------- */

    public function exceptions(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return ShipmentExceptionResource::collection($shipment->exceptions()->latest('detected_at')->get());
    }

    public function storeException(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageExceptions', $shipment);

        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return (new ShipmentExceptionResource($exception))->response()->setStatusCode(201);
    }

    public function updateException(UpdateExceptionRequest $request, ShipmentException $exception)
    {
        Gate::authorize('manageExceptions', $exception->shipment);

        $exception = $this->exceptionService->updateStatus($exception, $request->validated('status'), $request->user());

        return new ShipmentExceptionResource($exception);
    }

    /* --------------------------- Carriers & locations ---------------------- */

    public function carriers()
    {
        return response()->json(['data' => Carrier::orderBy('name')->get()]);
    }

    public function storeCarrier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:carriers,code',
            'contact_info' => 'nullable|string|max:255',
        ]);

        $carrier = Carrier::create($validated);
        $this->shipmentService->logAudit($request->user(), 'CREATE_CARRIER', $carrier, null, $carrier->toArray());

        return response()->json(['data' => $carrier], 201);
    }

    public function locations()
    {
        return response()->json(['data' => Location::orderBy('name')->get()]);
    }

    public function storeLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:PORT,AIRPORT,WAREHOUSE',
            'address' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $location = Location::create($validated);
        $this->shipmentService->logAudit($request->user(), 'CREATE_LOCATION', $location, null, $location->toArray());

        return response()->json(['data' => $location], 201);
    }
}
