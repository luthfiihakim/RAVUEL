# RAVUEL (CargoTrace) ERD

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id"
    users ||--o{ shipments : "created_by"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "reported_by"
    users ||--o{ audit_logs : "user_id"
    scenarios ||--o{ shipments : "scenario_id"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_location_id"
    locations ||--o{ shipments : "destination_location_id"
    locations ||--o{ tracking_events : "location_id"
    shipments ||--|{ shipment_items : "has"
    shipments ||--o{ tracking_events : "has"
    shipments ||--o{ shipment_exceptions : "has"
    tracking_events ||--o| shipment_exceptions : "tracking_event_id"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin|operator|customer"
        string company_name
        timestamps timestamps
    }
    scenarios {
        bigint id PK
        string code UK "A|B|C"
        string name
        string route_label
        int delay_threshold_hours "12|18|24"
        enum primary_exception_type
        enum kpi "on_time_rate|avg_delay_duration|exception_resolution_time"
        bool is_active
    }
    carriers {
        bigint id PK
        string name
        string code UK
        enum mode "sea|air|land"
        string contact_email
        bool is_active
    }
    locations {
        bigint id PK
        string name
        string code UK
        enum type "port|airport|warehouse|hub"
        string city
        string country
        decimal latitude "10,7"
        decimal longitude "10,7"
    }
    shipments {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint scenario_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        bigint created_by FK
        string cargo_type
        decimal weight_kg
        decimal volume_cbm
        datetime expected_departure_at
        datetime expected_arrival_at
        datetime estimated_arrival_at
        datetime delivered_at
        enum current_status
        bool is_delayed
        int delay_minutes
        enum delay_severity "LOW|MEDIUM|HIGH"
        timestamps timestamps
        datetime deleted_at
    }
    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg
        string hs_code
    }
    tracking_events {
        bigint id PK
        bigint shipment_id FK
        string event_type
        enum status_after
        bigint location_id FK
        string location_name
        decimal latitude
        decimal longitude
        datetime occurred_at
        text description
        bool is_exception
        bigint created_by FK
        datetime created_at
    }
    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        bigint tracking_event_id FK
        enum type "CUSTOMS_HOLD|WEATHER_DELAY|PORT_CONGESTION|DAMAGED|MISROUTED|DOCUMENTATION_ISSUE"
        enum severity "LOW|MEDIUM|HIGH"
        enum status "OPEN|INVESTIGATING|RESOLVED"
        text description
        datetime detected_at
        datetime resolved_at
        bigint reported_by FK
        bigint resolved_by FK
    }
    notifications {
        uuid id PK
        string type
        bigint notifiable_id
        json data
        datetime read_at
    }
    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        string ip_address
        datetime created_at
    }
```

## Status transitions

| From | Allowed next |
|---|---|
| CREATED | BOOKED, CANCELLED |
| BOOKED | PICKED_UP, CANCELLED |
| PICKED_UP | IN_TRANSIT |
| IN_TRANSIT | DELIVERED |
| DELIVERED | terminal |
| CANCELLED | terminal |

## Delay rule

- is_delayed = estimated_arrival_at > expected_arrival_at
- delay_minutes = estimated_arrival_at - expected_arrival_at
- LOW: up to 6h, MEDIUM: over 6h up to scenario threshold, HIGH: over scenario threshold
- Scenario thresholds: A = 12h, B = 18h, C = 24h

## Indexes

- shipments: (customer_id), (carrier_id), (scenario_id), (current_status), (is_delayed), (expected_arrival_at), (origin_location_id, destination_location_id)
- tracking_events: (shipment_id, occurred_at)
- shipment_exceptions: (shipment_id), (status), (type)
- audit_logs: (auditable_type, auditable_id), (user_id, created_at)
