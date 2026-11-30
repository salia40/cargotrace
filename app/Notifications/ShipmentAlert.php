<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification. Payload keys:
 * shipment_id, shipment_number, type, title, message, severity (INFO|LOW|MEDIUM|HIGH).
 */
class ShipmentAlert extends Notification
{
    public function __construct(public array $payload)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }
}
