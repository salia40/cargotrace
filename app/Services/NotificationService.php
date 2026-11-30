<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use App\Notifications\ShipmentAlert;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Notify the shipment's customer and (optionally) all admins/operators.
     * The user who caused the event is never notified about their own action.
     */
    public function notifyShipment(
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        string $severity = 'INFO',
        bool $includeStaff = true,
        ?int $exceptUserId = null
    ): void {
        $exceptUserId ??= auth()->id();

        $recipients = collect();

        if ($shipment->customer_id && ($customer = User::find($shipment->customer_id))) {
            $recipients->push($customer);
        }

        if ($includeStaff) {
            $recipients = $recipients->merge(User::whereIn('role', ['admin', 'operator'])->get());
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn (User $u) => $u->id === $exceptUserId)
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new ShipmentAlert([
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'severity' => $severity,
        ]));
    }
}
