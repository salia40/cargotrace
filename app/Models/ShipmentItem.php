<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentItem extends Model
{
    protected $fillable = ['shipment_id', 'item_name', 'quantity', 'description'];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }
}