<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService,
        protected NotificationService $notifications
    ) {
    }

    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'description' => $data['description'],
                'detected_at' => now(),
            ]);

            // The operator may supply a new ETA caused by the problem -> re-evaluate delay.
            if (! empty($data['new_eta'])) {
                $this->etaService->syncShipmentEta($shipment, Carbon::parse($data['new_eta']));
            }

            $this->shipmentService->logAudit($actor, 'REPORT_EXCEPTION', $exception, null, $exception->toArray());

            $this->notifications->notifyShipment(
                $shipment,
                'EXCEPTION_REPORTED',
                'Exception baru: '.str_replace('_', ' ', $exception->exception_type),
                $exception->description,
                $exception->severity,
                true,
                $actor->id
            );

            return $exception;
        });
    }

    public function updateStatus(ShipmentException $exception, string $status, User $actor): ShipmentException
    {
        $oldStatus = $exception->status;

        if ($oldStatus === 'RESOLVED' && $status !== 'RESOLVED') {
            throw ValidationException::withMessages([
                'status' => 'A resolved exception cannot be re-opened.',
            ]);
        }

        $exception->update([
            'status' => $status,
            'resolved_at' => $status === 'RESOLVED' ? ($exception->resolved_at ?? now()) : null,
        ]);

        $this->shipmentService->logAudit(
            $actor,
            'UPDATE_EXCEPTION_STATUS',
            $exception,
            ['status' => $oldStatus],
            ['status' => $status]
        );

        $exception = $exception->fresh();

        if ($status === 'RESOLVED' && $oldStatus !== 'RESOLVED' && $exception->shipment) {
            $this->notifications->notifyShipment(
                $exception->shipment,
                'EXCEPTION_RESOLVED',
                'Exception diselesaikan',
                str_replace('_', ' ', $exception->exception_type).' pada pengiriman '.$exception->shipment->shipment_number.' telah diselesaikan.',
                'INFO',
                false,
                $actor->id
            );
        }

        return $exception;
    }
}
