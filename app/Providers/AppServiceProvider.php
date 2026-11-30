<?php

namespace App\Providers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerCustomerVisibilityScopes();
        $this->registerRouteAuthorization();
    }

    /**
     * Customers only ever see their own data, in EVERY query (lists, dashboard counts, API).
     * Staff (admin/operator) are not restricted. Seeders/console have no logged-in user,
     * so they are not restricted either.
     */
    private function registerCustomerVisibilityScopes(): void
    {
        Shipment::addGlobalScope('customer_visibility', function (Builder $builder) {
            $user = auth()->user();

            if ($user && $this->isCustomer($user)) {
                $builder->where($builder->getModel()->qualifyColumn('customer_id'), $user->id);
            }
        });

        // Child tables follow the visibility of their parent shipment.
        foreach ([ShipmentException::class, TrackingEvent::class, ShipmentItem::class] as $model) {
            $model::addGlobalScope('customer_visibility', function (Builder $builder) {
                $user = auth()->user();

                if ($user && $this->isCustomer($user)) {
                    // Shipment::query() already carries the customer scope above.
                    $builder->whereIn(
                        $builder->getModel()->qualifyColumn('shipment_id'),
                        Shipment::query()->select('id')
                    );
                }
            });
        }
    }

    /**
     * Every route that has a {shipment} or {exception} parameter is authorized automatically
     * through ShipmentPolicy:
     *   GET/HEAD -> view | DELETE -> delete | POST/PUT/PATCH -> update (staff only)
     * A customer opening someone else's shipment gets 404 (the scope hides it).
     */
    private function registerRouteAuthorization(): void
    {
        Route::bind('shipment', function (string $value) {
            $shipment = Shipment::query()->findOrFail($value);

            Gate::authorize($this->shipmentAbility(request()->method()), $shipment);

            return $shipment;
        });

        Route::bind('exception', function (string $value) {
            $exception = ShipmentException::query()->findOrFail($value);
            $shipment = Shipment::query()->findOrFail($exception->shipment_id);

            $ability = in_array(strtoupper(request()->method()), ['GET', 'HEAD'], true)
                ? 'view'
                : 'manageExceptions';

            Gate::authorize($ability, $shipment);

            return $exception;
        });
    }

    private function shipmentAbility(string $method): string
    {
        return match (strtoupper($method)) {
            'GET', 'HEAD' => 'view',
            'DELETE' => 'delete',
            default => 'update',
        };
    }

    /** Fail-closed: anything that is not admin/operator is treated as a customer. */
    private function isCustomer($user): bool
    {
        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;

        return ! in_array($role, ['admin', 'operator'], true);
    }
}