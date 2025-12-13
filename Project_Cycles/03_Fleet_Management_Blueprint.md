# Cycle 3: Fleet Management Domain Blueprint (Detailed)

## 1. Domain Model Overview

### Entities & Value Objects
- **Vehicle** (`Modules\Fleet\Models\Vehicle`)
    - **Purpose**: Represents a physical asset.
    - **Key Attributes**: `id`, `vin` (Immutable), `plate` (Mutable), `status` (Enum), `odometer` (Int), `fuel_level` (0-100), `meta_data` (JSON).
- **VehicleType** (`Modules\Fleet\Models\VehicleType`)
    - **Purpose**: Classification / Capabilities.
    - **Key Attributes**: `name`, `capacity_kg`, `capacity_m3`, `required_license_type`.
- **MaintenanceRecord** (`Modules\Fleet\Models\MaintenanceRecord`)
    - **Purpose**: History of services.
    - **Key Attributes**: `vehicle_id`, `type` (Routine, Repair), `cost`, `performed_at`, `odometer_at_service`.
- **FuelLog** (`Modules\Fleet\Models\FuelLog`)
    - **Purpose**: Cost tracking.
    - **Key Attributes**: `vehicle_id`, `liters`, `cost`, `odometer`, `station_name`.

## 2. Enums (Strict Typing)

### `VehicleStatus`
```php
enum VehicleStatus: string {
    case AVAILABLE = 'available';
    case IN_USE = 'in_use';
    case MAINTENANCE_SCHEDULED = 'maintenance_scheduled';
    case IN_MAINTENANCE = 'in_maintenance';
    case RETIRED = 'retired';
}
```

### `MaintenanceType`
```php
enum MaintenanceType: string {
    case ROUTINE = 'routine'; // Oil change, etc.
    case REPAIR = 'repair'; // Fix breakdown
    case INSPECTION = 'inspection';
}
```

## 3. detailed Action List (Implementation Targets)

### 3.1 Vehicle Registry Operations
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `RegisterVehicleAction` | `RegisterVehicleData` | `Vehicle` | 1. Check VIN uniqueness. <br> 2. Validate `VehicleType`. <br> 3. Create. |
| `UpdateVehicleDetailsAction` | `UpdateVehicleData` | `Vehicle` | Allow updating Plate or Metadata. Prevent VIN change. |
| `RetireVehicleAction` | `VehicleId`, `Reason` | `void` | Set status `RETIRED`. Soft delete. |

### 3.2 State Machine & Assignment (Critical)
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| **`CheckoutVehicleAction`** | `DriverId`, `VehicleId` | `bool` | 1. Lock Row `FOR UPDATE`. <br> 2. **Guard**: Status MUST be `AVAILABLE`. <br> 3. **Guard**: No `CRITICAL` maintenance due. <br> 4. Set status `IN_USE`. <br> 5. Log `AssignmentHistory`. |
| **`CheckinVehicleAction`** | `VehicleId`, `Odometer`, `FuelLevel` | `void` | 1. Set status `AVAILABLE`. <br> 2. Update Odometer. <br> 3. Trigger `CheckMaintenanceRules`. |

### 3.3 Maintenance Workflow
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `LogMaintenanceAction` | `MaintenanceData` | `MaintenanceRecord` | Create record. If status was `IN_MAINTENANCE`, can optionally set to `AVAILABLE`. |
| `ScheduleMaintenanceAction` | `VehicleId`, `Date` | `void` | Set status `MAINTENANCE_SCHEDULED`. |

### 3.4 Fuel & Telemetry
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `LogFuelAction` | `FuelLogData` | `FuelLog` | Calculate L/100km efficiency based on previous log. |
| `UpdateVehicleTelemetryAction`| `TelemetryData` | `void` | Updates `lat`, `lng`, `speed`, `fuel_level` (without history, just current state). |

## 4. API Specification

### GET /api/v1/fleet/vehicles
- **Filters**: `?status=available`, `?type=van`, `?needs_maintenance=true`
- **Response**: `VehicleResource[]`

### POST /api/v1/fleet/vehicles/{id}/checkout
- **Payload**: `{ "driver_id": "uuid" }`
- **Response**: 200 OK or 422 "Vehicle in Maintenance"

### POST /api/v1/fleet/vehicles/{id}/maintenance
- **Payload**:
```json
{
    "type": "routine",
    "description": "Oil Change 5000km",
    "cost": 150.00,
    "odometer": 50005,
    "performed_at": "2024-12-13"
}
```

## 5. Domain Events
- `VehicleStatusChanged` (OldStatus, NewStatus) -> Listeners: `NotifyDispatcher`.
- `MaintenanceDue` (Vehicle, Severity) -> Listeners: `SendEmailToFleetManager`.
- `LowFuelDetected` (Vehicle, Level) -> Listeners: `NotifyDriver`.

## 6. Database Migrations (Schema)

### `vehicles`
```sql
CREATE TABLE vehicles (
    id UUID PRIMARY KEY,
    vehicle_type_id UUID REFERENCES vehicle_types(id),
    vin VARCHAR(17) UNIQUE NOT NULL,
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    status VARCHAR(50) DEFAULT 'available',
    current_odometer INTEGER DEFAULT 0,
    fuel_level INTEGER DEFAULT 100,
    purchase_date DATE,
    meta_data JSONB,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### `maintenance_records`
```sql
CREATE TABLE maintenance_records (
    id UUID PRIMARY KEY,
    vehicle_id UUID REFERENCES vehicles(id),
    type VARCHAR(50),
    description TEXT,
    cost DECIMAL(10, 2),
    performed_at TIMESTAMP,
    odometer_at_service INTEGER
);
```
