# Cycle 4: Real-Time Tracking & Telematics Blueprint (Production Grade)

## 1. Architecture: High-Volume Ingestion

### 1.1 The Challenge
- **Load**: 10,000+ Vehicles.
- **Frequency**: 1 point per 5 seconds per vehicle.
- **Throughput**: ~2,000 requests/sec.

### 1.2 Ingestion Pipeline (Production Strategy)
1.  **Edge Layer (Load Balancer)**: Terminates SSL.
2.  **API Layer (Laravel Octane)**:
    -   Receives `POST /batch`.
    -   **Authentication**: Stateless JWT (Sanctum) cached in Redis.
    -   **Action**: Pushes payload to **Redis Stream** (`telematics_stream`).
3.  **Worker Layer (Rust/Go or Optimized PHP Consuls)**:
    -   Consumes `telematics_stream`.
    -   **Bulk Insert**: Aggregates points and runs `COPY locations FROM STDIN` (Postgres) every 1s.
    -   **Event Broadcasting**: Publishes to Redis Pub/Sub -> Laravel Reverb.

*Note: For the current PHP implementation, we use Laravel Queues (`ProcessLocationBatchJob`) which is suitable for up to ~500 req/sec.*

## 2. Infrastructure & Database Optimization

### 2.1 Database (PostgreSQL + PostGIS + TimescaleDB)
- **Extension**: `TimescaleDB` is MANDATORY for production load.
- **Hypertable**: Convert `locations` to a hypertable chunked by `captured_at` (1 week chunks).
- **Indexing**:
  - `(vehicle_id, captured_at DESC)`: Fast "Last Known" queries.
  - `GIST(location)`: Fast "Geofence" queries.

### 2.2 Redis Strategy
- **Hot Cache**: `fleet:vehicle:{uuid}:latest` (Hash).
- **Geofence State**: `fleet:vehicle:{uuid}:geofences` (Set).
- **Pub/Sub**: Channel `private-fleet` for WebSocket broadcasting.

## 3. Detailed Action Logic (Current PHP Implementation)

### 3.1 Ingestion (`IngestLocationAction`)
... *Previous logic remains valid for < 1000/sec* ...

### 3.2 Geofencing (`CheckGeofenceIntersectionAction`)
- **Optimization**: Do NOT query DB for Geofences on every point.
- **Strategy**:
    -   Cache **Active Geofences** in local memory or Redis.
    -   Use `Spatie/Galoops` (PHP) or `GEORADIUS` (Redis) for first-pass filtering.
    -   Only hit PostGIS `ST_Intersects` if point is within Bounding Box of a geofence.

## 4. API Specification

### POST /api/v1/telematics/batch
**Headers**:
- `Authorization`: `Bearer <token>` (Validated via Redis)
- `X-Device-ID`: `UUID`

**Payload**:
```json
{
    "points": [
        { "ts": 1718919000, "lat": 10.0, "lng": 20.0, "spd": 50 }
    ]
}
```

**Logic**:
1.  **Auth**: Resolve `User` -> `DriverProfile` -> `current_vehicle_id`.
2.  **Validation**: `VehicleId` must match Assigment.
3.  **Dispatch**: `ProcessLocationBatchJob` (on `high-priority` queue).

## 5. Domain Models

### `Location` (Time-Series)
- `vehicle_id`, `location`, `speed`, `heading`, `captured_at`.
- **Partitioning**: Range Partition by `captured_at`.

### `Geofence`
- `name`, `type`, `area`.
- **Caching**: Full table cached in Redis `geofences:all` (GeoJSON).

## 6. Migration Plan for Scale
1.  **Phase 1 (MVP)**: Standard Postgres Table.
2.  **Phase 2 (Growth)**: Enable TimescaleDB Hypertable.
3.  **Phase 3 (Hyper)**: Move Ingestion to Go/Rust Microservice reading from Redis Stream.
