# Cycle 4: Tracking & Telematics Blueprint

## 1. Architecture: High-Volume Ingestion
The Tracking module is "Read Heavy" on the dash and "Write Heavy" from devices.

### 1.1 Ingestion Pipeline
1. **Device/App** sends batch JSON.
2. **Controller** queues `ProcessLocationBatchJob` (Optimized, no blocking).
3. **Job** inserts to PostGIS + Broadcasts via Reverb.

## 2. Detailed Action List

### 2.1 Location Processing
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `IngestLocationAction` | `LocationBatchData` | `void` | 1. Insert to `locations` table. <br> 2. Update `vehicles` table `current_location` (Cache). <br> 3. Fire `VehicleMovedEvent`. |
| `AnalyzeRouteAction` | `TripId` | `RouteStats` | Calculate actual vs expected distance via PostGIS `ST_Length`. |

### 2.2 Geofencing
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `CheckGeofenceIntersectionAction` | `Point`, `VehicleId` | `Geofence[]` | Query: `ST_Intersects`. |
| `ProcessGeofenceTriggersAction` | `Vehicle`, `OldPoint`, `NewPoint` | `void` | If was outside AND now inside -> Event `GeofenceEntered`. |

## 3. Real-Time Events (WebSockets)
- **Channel**: `private-fleet`
- **Event Class**: `Modules\Tracking\Events\VehiclePositionUpdated`
- **Payload**:
```json
{
    "vehicle_id": "...",
    "lat": 40.7128,
    "lng": -74.0060,
    "heading": 180,
    "speed": 65,
    "status": "moving"
}
```

## 4. API Specification
### POST /api/v1/telematics/batch
**Payload**:
```json
{
    "points": [
        { "ts": 1718919000, "lat": 10.0, "lng": 20.0, "spd": 50 },
        { "ts": 1718919010, "lat": 10.1, "lng": 20.1, "spd": 55 }
    ]
}
```
**Optimization**: Use `upsert` or raw SQL `COPY` if volume > 1000 req/sec. For now, Eloquent `insert()` is fine.
