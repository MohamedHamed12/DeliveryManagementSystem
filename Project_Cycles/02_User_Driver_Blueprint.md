# Cycle 2: User & Driver Domain Blueprint

## 1. Domain Model Overview

### Entities
- **User** (`Modules\User\Models\User`)
    - Represents the Identity.
    - **Traits**: `HasApiTokens`, `HasRoles`, `Notifiable`.
- **DriverProfile** (`Modules\Driver\Models\DriverProfile`)
    - Represents the Professional capability.
    - **BelongsTo**: `User`
- **DriverShift** (`Modules\Driver\Models\DriverShift`)
    - Represents "Work Time".
    - **BelongsTo**: `User` (Driver), `Vehicle`.

## 2. Detailed Action List (Implementation Targets)

### 2.1 User Management (`Modules/User`)
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `CreateUserAction` | `CreateUserData` | `User` | Hashing password, unique email check. |
| `AssignRoleAction` | `UserId`, `RoleName` | `void` | Spatie `assignRole()`. |

### 2.2 Driver Lifecycle (`Modules/Driver`)
| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `OnboardDriverAction` | `OnboardDriverData` | `DriverProfile` | Wrapper. Calls `CreateUserAction` then creates `DriverProfile` table entry. |
| `UpdateDriverLicenseAction` | `LicenseData` | `DriverProfile` | Updates expiry date, validates format. |

### 2.3 Shift Operations (`Modules/Driver`)
> **Crucial Biz Logic**: A driver cannot exist in two places.

| Action Class | Input DTO | Output | Logic |
|--------------|-----------|--------|-------|
| `StartShiftAction` | `StartShiftData { vehicle_id, odo }` | `DriverShift` | 1. Check active shift exists (Throw `ShiftInProgressException`). <br> 2. Lock Vehicle (Call `Fleet` module). <br> 3. Create Record. |
| `EndShiftAction` | `EndShiftData { odo }` | `DriverShift` | 1. Find active shift. <br> 2. Unlock Vehicle. <br> 3. Calculate distance driven. |
| `LogBreakAction` | `BreakData` | `void` | Pauses the shift timer. |

## 3. API Specification (Contract)

### POST /api/v1/drivers/onboard
**Request**:
```json
{
  "name": "Alex Driver",
  "email": "alex@fleet.com",
  "password": "secure",
  "license_number": "CDL-998877",
  "license_expiry": "2028-10-30",
  "emergency_contact": "+15550199"
}
```
**Response**: `UserResource` (201 Created)

### POST /api/v1/shifts/start
**Header**: `Authorization: Bearer <driver_token>`
**Request**:
```json
{
  "vehicle_id": "uuid-of-van-01",
  "start_odometer": 45000
}
```

## 4. Database Schema (Schema Definition)
```sql
CREATE TABLE driver_profiles (
    user_id UUID PRIMARY KEY REFERENCES users(id),
    license_number VARCHAR(50) UNIQUE NOT NULL,
    license_expiry DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'suspended', 'leave')),
    years_experience INTEGER DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 5.00
);
```
