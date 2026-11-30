# CargoTrace - ERD, Data Dictionary & Architecture

## ERD

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (hasMany)"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_location_id"
    locations ||--o{ shipments : "destination_location_id"
    shipments ||--o{ shipment_items : "has"
    shipments ||--o{ tracking_events : "has (append-only history)"
    shipments ||--o{ shipment_exceptions : "has"
    locations ||--o{ tracking_events : "location_id (nullable)"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ audit_logs : "user_id (nullable)"
```

Design decisions
- `shipments.customer_id` is hasMany from `users`: one customer owns many shipments; this is what customer-level authorization is based on.
- `tracking_events` is append-only history (no update/delete endpoint); the timeline is ordered by `event_time`.
- Origin/destination reference the same `locations` table (two FKs) to avoid duplicating coordinates.
- `restrictOnDelete` on carriers/locations protects shipment history; `cascadeOnDelete` for child rows of a shipment.
- `audit_logs` uses a polymorphic pair (`auditable_type`, `auditable_id`) so one table covers every entity.

## Data dictionary (main tables)

| Table | Key columns |
|---|---|
| users | id, name, email (unique), password (hashed), role (admin/operator/customer) |
| carriers | id, name, code (unique), contact_info |
| locations | id, name, type (PORT/AIRPORT/WAREHOUSE), address, latitude, longitude |
| shipments | id, shipment_number (unique), customer_id, carrier_id, origin_location_id, destination_location_id, cargo_type, weight, volume, expected_departure, expected_arrival, current_eta, current_status, is_delayed, delay_severity |
| shipment_items | id, shipment_id, item_name, quantity, description |
| tracking_events | id, shipment_id, status, event_time, location_id, latitude, longitude, description, created_by |
| shipment_exceptions | id, shipment_id, exception_type, severity, status (OPEN/INVESTIGATING/RESOLVED), description, detected_at, resolved_at |
| audit_logs | id, user_id, action, auditable_type, auditable_id, old_values, new_values |
| notifications | Laravel database notifications table |

## Architecture

```mermaid
flowchart LR
    B[Browser / API client] --> R[Routes + Middleware<br/>auth, verified, role]
    R --> C[Controllers<br/>+ FormRequests]
    C --> S[Service layer<br/>Shipment / Tracking / Eta / Exception / ExternalApi]
    S --> M[Eloquent Models<br/>+ Policy + global scopes]
    M --> DB[(MySQL)]
    S --> X[Open-Meteo / ER-API<br/>Laravel HTTP Client]
```
