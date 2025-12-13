# Cycle 1: Foundation & System Architecture Blueprint

## 1. Architectural Patterns & Standards
This project follows a **Modular Monolith** architecture with **Domain-Driven Design (DDD)** principles.

### 1.1 Core Principles
- **Strict Module Boundaries**: Modules (`Fleet`, `Delivery`, `Driver`) cannot directly access each other's Database Tables. They MUST communicate via:
  - **Public Actions/Services**: `Modules\Fleet\PublicApi\GetVehicleStatus::execute($id)`
  - **Domain Events**: `Modules\Delivery\Events\OrderCreated`
- **Action-Domain-Responder (ADR)**: Controllers should not contain logic. They invoke an **Action**, which returns a **DTO**, which is formatted by a **Resource**.

### 1.2 Directory Structure (Enforced)
```text
/Modules
    /Common
        /Actions
            BaseAction.php
        /DTOs
            BaseData.php (extends Spatie\LaravelData)
        /Models
            BaseModel.php (extends Eloquent, HasUuids)
        /Traits
            HasMetadata.php
    /[ModuleName]
        /Actions (Use Cases)
        /Models (Entities)
        /DTOs (Data Structures)
        /Events (Domain Events)
        /Listeners (Reactors)
        /Http
            /Controllers
            /Requests
            /Resources
        /Database
            /Migrations
        /Tests
```

## 2. Detailed Implementation: Foundation

### 2.1 Composer Dependencies (Exact Versions)
| Package | Version | Purpose |
|---------|---------|---------|
| `laravel/framework` | `^11.0` | Core Framework |
| `laravel/sanctum` | `^4.0` | API Authentication |
| `spatie/laravel-permission` | `^6.0` | RBAC (Roles/Permissions) |
| `spatie/laravel-data` | `^4.5` | Typed DTOs |
| `spatie/laravel-query-builder` | `^6.0` | Filtering/Sorting API |
| `matanyadaev/laravel-eloquent-spatial` | `^4.0` | PostGIS Integration |
| `bensampo/laravel-enum` | `^6.0` | Enum Utilities |
| `laravel/horizon` | `^5.23` | Queue Dashboard |
| `laravel/telescope` | `^5.0` | Debug Tool |

### 2.2 System Configurations
- **Database**: PostgreSQL 16
    - **Extension**: `CREATE EXTENSION postgis;` (Migration: `2024_01_01_000000_enable_postgis.php`)
    - **Config**: `config/database.php` -> `connections.pgsql.search_path` = `public,postgis`
- **Module Autoloading**:
    - **Composer**: `"Modules\\": "Modules/"`
    - **Provider**: `App\Providers\ModuleServiceProvider`
        - **Logic**: Glob scan `Modules/*/Providers/*ServiceProvider.php` and `register()`.

## 3. Core Actions to Implement (System Level)

### 3.1 Authentication Actions
- `Modules\Auth\Actions\LoginUserAction`
    - **Input**: `LoginData { email, password, device_name }`
    - **Output**: `AuthData { user, token }`
    - **Logic**: Validate creds, create Sanctum token, log activity.

- `Modules\Auth\Actions\RegisterUserAction`
    - **Input**: `RegisterData { name, email, password, role }`
    - **Output**: `User` model
    - **Logic**: Create User, Assign Spatie Role.

### 3.2 Common Utilities
- `Modules\Common\Support\ApiResponse` (Trait)
    - `success($data, $message = null, $code = 200)`
    - `error($message, $code = 400, $errors = [])`

## 4. Verification Steps
1. **Command**: `composer install` (Green).
2. **Command**: `php artisan migrate` (Green, PostGIS enabled).
3. **test**: `tests/Architecture/ModuleStructureTest.php` (Using Arch/Pest) to ensure no Controller accesses Models from other modules directly.
