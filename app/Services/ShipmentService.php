<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    /** State machine: the only transitions the backend accepts. */
    protected array $allowedTransitions = [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [], // terminal - cannot go back
    ];

    public function __construct(
        protected EtaService $etaService,
        protected NotificationService $notifications
    ) {
    }

    public function allowedNext(string $status): array
    {
        return $this->allowedTransitions[$status] ?? [];
    }

    public function createShipment(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $data['shipment_number'] = $data['shipment_number'] ?? $this->generateShipmentNumber();
            $data['current_status'] = 'CREATED';
            $data['current_eta'] = $data['expected_arrival'];
            $data['is_delayed'] = false;
            $data['delay_severity'] = 'NONE';

            $shipment = Shipment::create($data);

            foreach ($items as $item) {
                $shipment->items()->create($item);
            }

            $this->logAudit($actor, 'CREATE_SHIPMENT', $shipment, null, $shipment->toArray());

            $this->notifications->notifyShipment(
                $shipment,
                'SHIPMENT_CREATED',
                'Pengiriman baru dibuat',
                "Pengiriman {$shipment->shipment_number} telah terdaftar dengan status CREATED.",
                'INFO',
                false,
                $actor->id
            );

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /**
     * Update master data only. Status is NOT editable here - it can only change
     * through transitionStatus() (tracking events), so it can never be forced.
     */
    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            unset($data['current_status'], $data['shipment_number']);

            $old = $shipment->only(array_keys($data));
            $shipment->update($data);

            // Expected arrival changed -> re-evaluate delay against the current ETA.
            if (array_key_exists('expected_arrival', $data) && $shipment->current_eta) {
                $this->etaService->syncShipmentEta($shipment, $shipment->current_eta);
            }

            $this->logAudit($actor, 'UPDATE_SHIPMENT', $shipment, $old, $shipment->only(array_keys($data)));

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    public function deleteShipment(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->logAudit($actor, 'DELETE_SHIPMENT', $shipment, $shipment->toArray(), null);
            $shipment->delete();
        });
    }

    public function transitionStatus(Shipment $shipment, string $newStatus, User $actor): Shipment
    {
        $currentStatus = $shipment->current_status;

        if ($currentStatus === $newStatus) {
            return $shipment;
        }

        if (! in_array($newStatus, $this->allowedNext($currentStatus), true)) {
            throw ValidationException::withMessages([
                'status' => "Invalid status transition from {$currentStatus} to {$newStatus}.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $currentStatus, $newStatus, $actor) {
            $shipment->update(['current_status' => $newStatus]);

            $this->logAudit(
                $actor,
                'TRANSITION_STATUS',
                $shipment,
                ['current_status' => $currentStatus],
                ['current_status' => $newStatus]
            );

            $shipment = $shipment->fresh();
            $this->notifications->notifyShipment(
                $shipment,
                'STATUS_CHANGED',
                'Status pengiriman diperbarui',
                "Pengiriman {$shipment->shipment_number} berubah dari {$currentStatus} menjadi {$newStatus}.",
                'INFO',
                false,
                $actor->id
            );

            return $shipment;
        });
    }

    public function logAudit(?User $actor, string $action, $model, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }

    private function generateShipmentNumber(): string
    {
        do {
            $number = 'CT-'.date('Y').'-'.random_int(1000, 9999);
        } while (Shipment::withoutGlobalScopes()->where('shipment_number', $number)->exists());

        return $number;
    }
}
