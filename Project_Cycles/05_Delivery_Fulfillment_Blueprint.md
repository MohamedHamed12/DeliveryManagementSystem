# Cycle 5: Delivery & Fulfillment Blueprint

## 1. Domain Model Overview

### Entities
- **Order** (`Modules\Delivery\Models\Order`)
    - The commercial request.
- **Delivery** (`Modules\Delivery\Models\Delivery`)
    - The logistical task.
- **DeliveryItem** (`Modules\Delivery\Models\DeliveryItem`)
    - Contents.
- **DeliveryProof** (`Modules\Delivery\Models\DeliveryProof`)
    - Legal confirmation.

## 2. Detailed Action List (Implementation Targets)

### 2.1 Logistics Planning
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `CreateOrderAction` | `OrderData` | `Order` | Create Order + Items. Auto-create Delivery(status=pending). |
| `AssignDeliveryAction` | `DeliveryId`, `DriverId` | `Delivery` | 1. Validate Driver. <br> 2. Set Status=`Assigned`. <br> 3. Send Push Notification. |
| `OptimizeRouteAction` | `Date`, `DriverId` | `Delivery[]` | Reorder deliveries based on TSP (Traveling Salesman) nearest neighbour. |

### 2.2 Execution (Driver Side)
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `StartDeliveryTripAction` | `DeliveryId` | `Delivery` | Status=`In_Transit`. Timestamp `started_at`. |
| `CompleteDeliveryAction` | `ProofData` | `Delivery` | 1. Status=`Delivered`. <br> 2. Save Proof (S3). <br> 3. Fire `DeliveryCompletedEvent`. |
| `FailDeliveryAction` | `FailureData` | `Delivery` | Status=`Failed`. Reason code (e.g., 'Customer not home'). |

## 3. State Machine (Enforced)
Enum: `DeliveryStatus`
- **Allowed Transitions**:
    - `Pending` -> `Assigned`
    - `Assigned` -> `In_Transit` (or `Pending` if unassigned)
    - `In_Transit` -> `Delivered` OR `Failed`
- **Validation**:
    - `ValidateTransitionAction` must be called before any update.

## 4. Dependencies
- **Filesystem**: Must be configured for S3/MinIO for Proofs.
- **Notifications**: On `DeliveryCompleted`, trigger `SendCustomerReviewEmail`.

## 5. Database Schema
```sql
CREATE TABLE deliveries (
    id UUID PRIMARY KEY,
    order_id UUID,
    driver_id UUID NULL,
    status VARCHAR(20) DEFAULT 'pending',
    pickup_lat DOUBLE PRECISION,
    pickup_lng DOUBLE PRECISION,
    dropoff_lat DOUBLE PRECISION,
    dropoff_lng DOUBLE PRECISION,
    scheduled_window_start TIMESTAMP,
    scheduled_window_end TIMESTAMP
);
```
