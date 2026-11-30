<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService
    ) {
    }

    /**
     * Tracking events are append-only history: old events are never overwritten.
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $eventTime = Carbon::parse($data['event_time']);
        $latestEvent = $shipment->trackingEvents()
            ->reorder()
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->first();

        if ($latestEvent && $eventTime->lt($latestEvent->event_time)) {
            throw ValidationException::withMessages([
                'event_time' => 'Event time cannot be earlier than the previous tracking event.',
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $eventTime, $actor) {
            $status = $data['status'] ?? $shipment->current_status;

            if ($status !== $shipment->current_status) {
                // Throws a 422 ValidationException when the transition is not allowed.
                $shipment = $this->shipmentService->transitionStatus($shipment, $status, $actor);

                // Arrival time is known now: evaluate the final delay against expected arrival.
                if ($status === 'DELIVERED') {
                    $this->etaService->syncShipmentEta($shipment, $eventTime);
                }
            }

            $location = ! empty($data['location_id']) ? Location::find($data['location_id']) : null;

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $status,
                'event_time' => $eventTime,
                'location_id' => $location?->id,
                'latitude' => $data['latitude'] ?? $location?->latitude,
                'longitude' => $data['longitude'] ?? $location?->longitude,
                'description' => $data['description'],
                'created_by' => $actor->id,
            ]);

            $this->shipmentService->logAudit($actor, 'ADD_TRACKING_EVENT', $event, null, $event->toArray());

            return $event->load('location');
        });
    }
}
