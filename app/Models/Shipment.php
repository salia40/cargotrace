<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    /** Explicit whitelist (mass-assignment protection). */
    protected $fillable = [
        'shipment_number', 'customer_id', 'carrier_id', 'origin_location_id', 'destination_location_id',
        'cargo_type', 'weight', 'volume', 'expected_departure', 'expected_arrival', 'current_eta',
        'current_status', 'is_delayed', 'delay_severity',
    ];

    protected function casts(): array
    {
        return [
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'current_eta' => 'datetime',
            'weight' => 'decimal:2',
            'volume' => 'decimal:2',
            'is_delayed' => 'boolean',
        ];
    }

    /* ------------------------------ Relations ------------------------------ */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /** Historical events, always in chronological order (oldest first). */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    /* ------------------------------ Accessors ------------------------------ */

    /** Current location = newest tracking event that has valid coordinates. */
    public function getCurrentLocationAttribute(): ?array
    {
        $event = $this->trackingEvents()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->reorder()
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->with('location')
            ->first();

        if (! $event) {
            return null;
        }

        return [
            'name' => $event->location?->name,
            'latitude' => (float) $event->latitude,
            'longitude' => (float) $event->longitude,
            'status' => $event->status,
            'event_time' => $event->event_time,
        ];
    }

    /* -------------------------------- Scopes ------------------------------- */

    /** Customers only see their own shipments; staff see everything. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! in_array($user->role, ['admin', 'operator'], true)) {
            $query->where($this->qualifyColumn('customer_id'), $user->id);
        }

        return $query;
    }

    /**
     * Server-side search / filter / sort used by the web UI and the REST API.
     *
     * Supported keys: search, status, carrier_id, origin_location_id,
     * destination_location_id, delayed (1|0), date_from, date_to, sort, dir.
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $query
            ->when($f['search'] ?? null, fn (Builder $q, $s) => $q->where('shipment_number', 'like', '%'.$s.'%'))
            ->when($f['status'] ?? null, fn (Builder $q, $v) => $q->where('current_status', $v))
            ->when($f['carrier_id'] ?? null, fn (Builder $q, $v) => $q->where('carrier_id', $v))
            ->when($f['origin_location_id'] ?? null, fn (Builder $q, $v) => $q->where('origin_location_id', $v))
            ->when($f['destination_location_id'] ?? null, fn (Builder $q, $v) => $q->where('destination_location_id', $v))
            ->when(isset($f['delayed']) && $f['delayed'] !== '' && $f['delayed'] !== null,
                fn (Builder $q) => $q->where('is_delayed', filter_var($f['delayed'], FILTER_VALIDATE_BOOLEAN)))
            ->when($f['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('expected_departure', '>=', $v))
            ->when($f['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('expected_departure', '<=', $v));

        $sortable = ['shipment_number', 'current_status', 'expected_departure', 'expected_arrival', 'current_eta', 'created_at'];
        $sort = in_array($f['sort'] ?? null, $sortable, true) ? $f['sort'] : 'id';
        $dir = strtolower((string) ($f['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $dir);
    }
}
