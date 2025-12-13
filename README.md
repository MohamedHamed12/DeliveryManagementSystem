# Real-Time Fleet & Delivery Management System
## Complete System Design & Implementation Guide

**Author:** Software Architecture Team  
**Version:** 1.0  
**Last Updated:** December 2025

---

## Executive Summary

This document provides a comprehensive, production-ready blueprint for building a Real-Time Fleet & Delivery Management System using Laravel. The system is designed to handle 10,000+ active vehicles with real-time GPS tracking, delivery management, and multi-channel notifications.

**Target Scale:**
- 10,000+ concurrent active vehicles
- 50,000+ location updates per minute
- 100,000+ concurrent WebSocket connections
- 99.9% uptime SLA
- Sub-second real-time updates
- API response time < 200ms (p95)

---

# Table of Contents

1. [System Overview & Requirements](#1-system-overview--requirements)
2. [System Architecture](#2-system-architecture)
3. [Technology Stack & Tools](#3-technology-stack--tools)
4. [Domain-Driven Design](#4-domain-driven-design)
5. [Database Architecture](#5-database-architecture)
6. [Real-Time Communication Architecture](#6-real-time-communication-architecture)
7. [API Design & Standards](#7-api-design--standards)
8. [Security Architecture](#8-security-architecture)
9. [Project Structure](#9-project-structure)
10. [Implementation Phases](#10-implementation-phases)
11. [Testing Strategy](#11-testing-strategy)
12. [DevOps & Infrastructure](#12-devops--infrastructure)
13. [Monitoring & Observability](#13-monitoring--observability)
14. [Performance Optimization](#14-performance-optimization)
15. [Microservices Migration Path](#15-microservices-migration-path)
16. [Disaster Recovery](#16-disaster-recovery)

---

# 1. System Overview & Requirements

## 1.1 Business Requirements

### Core Business Capabilities

**Fleet Management**
- Manage unlimited vehicles with detailed specifications
- Track vehicle lifecycle (acquisition, maintenance, retirement)
- Monitor vehicle health and maintenance schedules
- Assign drivers to vehicles with shift management
- Track fuel consumption and costs

**Real-Time Tracking**
- Live GPS tracking with sub-second updates
- Historical route playback
- Geofencing with automatic alerts
- Speed monitoring and violation detection
- Idle time tracking and reporting

**Delivery Management**
- Order creation and management
- Dynamic route optimization
- Real-time ETA calculation
- Proof of delivery (signature, photo)
- Multi-stop routing
- Priority-based delivery scheduling

**Communication System**
- Multi-channel notifications (SMS, Email, Push, In-app)
- Real-time chat between dispatchers and drivers
- Automated customer notifications
- Alert management system

**User Management**
- Role-based access control (RBAC)
- Multi-tenant support
- Driver performance tracking
- Dispatcher workload management

**Analytics & Reporting**
- Real-time dashboards
- Performance metrics and KPIs
- Custom report generation
- Predictive analytics for maintenance
- Cost analysis and optimization

## 1.2 Functional Requirements

### FR-001: Vehicle Management
- **FR-001.1:** System shall support CRUD operations for vehicles
- **FR-001.2:** System shall track vehicle status (available, in-use, maintenance, out-of-service)
- **FR-001.3:** System shall maintain vehicle maintenance history
- **FR-001.4:** System shall support vehicle categorization by type
- **FR-001.5:** System shall calculate and predict maintenance schedules

### FR-002: GPS Tracking
- **FR-002.1:** System shall accept location updates at minimum 1-second intervals
- **FR-002.2:** System shall store historical location data for minimum 1 year
- **FR-002.3:** System shall broadcast location updates in real-time
- **FR-002.4:** System shall detect and alert on geofence breaches
- **FR-002.5:** System shall calculate accurate distance and duration metrics

### FR-003: Delivery Management
- **FR-003.1:** System shall support order creation with multiple delivery points
- **FR-003.2:** System shall optimize routes for multiple deliveries
- **FR-003.3:** System shall calculate and update ETA dynamically
- **FR-003.4:** System shall track delivery status transitions
- **FR-003.5:** System shall capture proof of delivery

### FR-004: Notification System
- **FR-004.1:** System shall support SMS notifications via Twilio/SNS
- **FR-004.2:** System shall support email notifications
- **FR-004.3:** System shall support push notifications to mobile apps
- **FR-004.4:** System shall support in-app notifications
- **FR-004.5:** System shall support notification preferences per user

### FR-005: User Management
- **FR-005.1:** System shall support role-based permissions
- **FR-005.2:** System shall support multi-tenant isolation
- **FR-005.3:** System shall track user activity logs
- **FR-005.4:** System shall support driver shift management

## 1.3 Non-Functional Requirements

### NFR-001: Performance
- API response time < 200ms for 95th percentile
- Location update processing < 100ms
- Support 50,000 location updates per minute
- Database query time < 50ms for 90th percentile
- WebSocket message delivery < 1 second

### NFR-002: Scalability
- Horizontal scaling for application servers
- Database read replicas for reporting
- Message queue-based async processing
- CDN for static assets
- Auto-scaling based on load

### NFR-003: Availability
- 99.9% uptime (8.76 hours downtime per year)
- Zero-downtime deployments
- Automatic failover for critical services
- Database replication across availability zones
- Health checks and self-healing

### NFR-004: Security
- HTTPS/TLS 1.3 for all communications
- JWT or Laravel Sanctum for API authentication
- Role-based access control (RBAC)
- SQL injection prevention
- XSS and CSRF protection
- Rate limiting on all API endpoints
- Encryption at rest for sensitive data
- Regular security audits

### NFR-005: Reliability
- Data backup every 6 hours
- Point-in-time recovery for databases
- Transaction atomicity for critical operations
- Idempotent API endpoints
- Circuit breakers for external services

### NFR-006: Maintainability
- Comprehensive API documentation
- Code coverage > 80%
- Automated testing in CI/CD
- Clear logging and monitoring
- Infrastructure as Code (IaC)

### NFR-007: Compliance
- GDPR compliance for EU data
- Data retention policies
- Audit logging for sensitive operations
- PII data encryption

---

# 2. System Architecture

## 2.1 High-Level Architecture

### Architecture Evolution Strategy

```
Phase 1: Modular Monolith (Months 0-6)
├── Single deployable unit
├── Clear module boundaries
├── Shared database
└── Foundation for future decomposition

Phase 2: Distributed Monolith (Months 6-12)
├── Message queue integration
├── Event-driven architecture
├── Caching layer
└── Service-oriented thinking

Phase 3: Microservices (Months 12+)
├── Independent services
├── Service mesh
├── Distributed tracing
└── Full autonomy
```

### System Context Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                    External Systems                         │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │ Google   │  │ Twilio   │  │ Firebase │  │ Payment  │   │
│  │ Maps API │  │ SMS API  │  │   FCM    │  │ Gateway  │   │
│  └────┬─────┘  └────┬─────┘  └────┬─────┘  └────┬─────┘   │
└───────┼─────────────┼──────────────┼─────────────┼─────────┘
        │             │              │             │
        └─────────────┼──────────────┼─────────────┘
                      │              │
┌─────────────────────┼──────────────┼─────────────────────────┐
│                     ▼              ▼                          │
│              ┌──────────────────────────┐                     │
│              │     API Gateway          │                     │
│              │  (Rate Limiting, Auth)   │                     │
│              └──────────┬───────────────┘                     │
│                         │                                     │
│   ┌─────────────────────┼─────────────────────┐             │
│   │   Application Layer (Laravel)             │             │
│   │                                            │             │
│   │  ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐    │             │
│   │  │Fleet │ │Track │ │Deliv │ │Notif │    │             │
│   │  │Module│ │Module│ │Module│ │Module│    │             │
│   │  └───┬──┘ └───┬──┘ └───┬──┘ └───┬──┘    │             │
│   └──────┼────────┼────────┼────────┼────────┘             │
│          │        │        │        │                       │
│   ┌──────┴────────┴────────┴────────┴────────┐             │
│   │         Event Bus (Redis)                 │             │
│   └──────┬────────┬────────┬────────┬─────────┘             │
│          │        │        │        │                       │
│   ┌──────┴────┐  │  ┌─────┴─────┐  │                       │
│   │PostgreSQL │  │  │   Redis   │  │                       │
│   │  +PostGIS │  │  │   Cache   │  │                       │
│   └───────────┘  │  └───────────┘  │                       │
│                  │                  │                       │
│        ┌─────────┴──────┐  ┌───────┴────────┐              │
│        │  Queue Worker  │  │  WebSocket     │              │
│        │  (Horizon)     │  │  (Reverb)      │              │
│        └────────────────┘  └────────────────┘              │
└─────────────────────────────────────────────────────────────┘
                           │
                ┌──────────┴──────────┐
                │                     │
          ┌─────▼─────┐        ┌─────▼─────┐
          │  Mobile   │        │   Web     │
          │   Apps    │        │ Dashboard │
          └───────────┘        └───────────┘
```

## 2.2 Application Architecture Layers

### Layered Architecture Pattern

```
┌─────────────────────────────────────────────────┐
│           Presentation Layer                    │
│  (Controllers, Resources, Requests, Middleware) │
└─────────────────┬───────────────────────────────┘
                  │
┌─────────────────▼───────────────────────────────┐
│          Application Layer                      │
│    (Actions, DTOs, Services, Workflows)         │
└─────────────────┬───────────────────────────────┘
                  │
┌─────────────────▼───────────────────────────────┐
│            Domain Layer                         │
│  (Models, Enums, Events, Policies, Contracts)   │
└─────────────────┬───────────────────────────────┘
                  │
┌─────────────────▼───────────────────────────────┐
│        Infrastructure Layer                     │
│   (Repositories, External APIs, Queue Jobs)     │
└─────────────────────────────────────────────────┘
```

### Request Flow Example

```
HTTP Request
    │
    ▼
[Middleware] → Authentication, Rate Limiting
    │
    ▼
[Controller] → Request validation
    │
    ▼
[Action/Service] → Business logic execution
    │
    ├─→ [Repository] → Database operations
    │
    ├─→ [Event] → Broadcast to listeners
    │
    └─→ [Job] → Queue background tasks
    │
    ▼
[Resource] → Transform response
    │
    ▼
HTTP Response
```

## 2.3 Module Architecture

Each module follows this internal structure:

```
Module/
├── Actions/              # Single-purpose business operations
│   └── CreateDeliveryAction.php
├── DTOs/                 # Data Transfer Objects
│   └── DeliveryData.php
├── Models/               # Eloquent models
│   └── Delivery.php
├── Services/             # Complex business logic
│   └── DeliveryService.php
├── Repositories/         # Data access layer
│   └── DeliveryRepository.php
├── Events/               # Domain events
│   └── DeliveryCreated.php
├── Listeners/            # Event handlers
│   └── SendDeliveryNotification.php
├── Jobs/                 # Async queue jobs
│   └── OptimizeRoute.php
├── Http/
│   ├── Controllers/      # API controllers
│   ├── Resources/        # API transformers
│   ├── Requests/         # Form request validation
│   └── Middleware/       # Module-specific middleware
├── Policies/             # Authorization
├── Enums/                # Value objects
└── routes.php            # Module routes
```

---

# 3. Technology Stack & Tools

## 3.1 Core Technologies

### Backend Framework
```yaml
Framework: Laravel 11.x
PHP Version: 8.3+
Package Manager: Composer 2.x

Reasons for Laravel:
  - Mature ecosystem with extensive packages
  - Built-in queue, cache, and event systems
  - Excellent ORM (Eloquent) with relationships
  - Real-time broadcasting support
  - Strong security features (CSRF, XSS protection)
  - Active community and long-term support
```

### Database Stack

```yaml
Primary Database:
  Technology: PostgreSQL 16
  Extensions: PostGIS 3.4 (geospatial)
  
  Reasoning:
    - ACID compliance for transactional data
    - JSON/JSONB support for flexible schemas
    - PostGIS for efficient geospatial queries
    - Excellent performance at scale
    - Strong community support
  
  Configuration:
    - Connection pooling: PgBouncer
    - Replication: Primary + 2 read replicas
    - Backup: Automated daily backups + WAL archiving

Time-Series Database:
  Technology: TimescaleDB (PostgreSQL extension)
  
  Purpose:
    - Store location history efficiently
    - Automatic data compression
    - Time-based retention policies
    - Fast aggregation queries
  
  Alternative: InfluxDB 2.x
    - Use if purely time-series workload
    - Better write throughput
    - Built-in downsampling

Search Engine:
  Technology: Meilisearch 1.5+
  
  Purpose:
    - Fast full-text search
    - Vehicle and delivery search
    - Autocomplete suggestions
  
  Alternative: Elasticsearch
    - More features (aggregations, analytics)
    - Higher resource requirements
    - Steeper learning curve

Cache & Session Store:
  Technology: Redis 7.x
  
  Purpose:
    - Application cache
    - Session storage
    - Rate limiting
    - Queue backend
    - Real-time data
  
  Configuration:
    - Redis Cluster in production
    - Persistence: AOF + RDB snapshots
    - Eviction policy: allkeys-lru
```

### Message Queue & Real-Time

```yaml
Queue System:
  Development: Redis
  Production: RabbitMQ 3.12+ or Amazon SQS
  
  Worker Management: Laravel Horizon
  
  Queue Types:
    - default: General background jobs
    - critical: High-priority operations
    - notifications: SMS, email, push
    - tracking: Location processing
    - reports: Long-running analytics

Real-Time Communication:
  Technology: Laravel Reverb (Laravel 11+)
  
  Alternative Options:
    - Pusher (managed service)
    - Soketi (self-hosted Pusher alternative)
    - Socket.io with Laravel Echo
  
  Channels:
    - Private channels for user-specific updates
    - Presence channels for online status
    - Public channels for broadcast data
  
  Client Library: Laravel Echo
  
  WebSocket Server Configuration:
    - Multiple instances behind load balancer
    - Sticky sessions enabled
    - Redis for pub/sub across instances
```

## 3.2 Essential Laravel Packages

### Core Packages

```bash
# Authentication & Authorization
composer require laravel/sanctum              # ^4.0
composer require spatie/laravel-permission    # ^6.0

# API Development
composer require spatie/laravel-query-builder # ^6.0
composer require spatie/laravel-data          # ^4.0
composer require knuckleswtf/scribe           # ^4.0

# Geospatial
composer require matanyadaev/laravel-eloquent-spatial # ^4.0
composer require spatie/geocoder              # ^3.0

# Queue & Jobs
composer require laravel/horizon              # ^5.0
composer require spatie/laravel-queueable-action # ^2.0

# Logging & Monitoring
composer require spatie/laravel-activitylog   # ^4.0
composer require sentry/sentry-laravel        # ^4.0
composer require spatie/laravel-health        # ^1.0

# Utilities
composer require spatie/laravel-responsecache # ^7.0
composer require spatie/laravel-backup        # ^9.0
composer require owen-it/laravel-auditing     # ^13.0

# Development
composer require laravel/telescope --dev      # ^5.0
composer require barryvdh/laravel-debugbar --dev # ^3.0
composer require spatie/laravel-ray --dev     # ^1.0

# Testing
composer require pestphp/pest --dev           # ^2.0
composer require pestphp/pest-plugin-laravel --dev # ^2.0
composer require pestphp/pest-plugin-faker --dev # ^2.0
```

### Package Usage Guide

**Laravel Sanctum** - API Authentication
```php
// Lightweight token-based auth
// Perfect for SPA and mobile apps
// No OAuth complexity needed

// Generate token
$token = $user->createToken('mobile-app')->plainTextToken;

// Protect routes
Route::middleware('auth:sanctum')->group(function () {
    // Protected routes
});
```

**Spatie Permission** - RBAC
```php
// Define roles and permissions
Role::create(['name' => 'dispatcher']);
Permission::create(['name' => 'manage vehicles']);

// Assign to users
$user->assignRole('dispatcher');
$user->givePermissionTo('manage vehicles');

// Check permissions
if ($user->can('manage vehicles')) {
    // Allow action
}
```

**Spatie Query Builder** - Advanced Filtering
```php
// Enable complex API queries
$vehicles = QueryBuilder::for(Vehicle::class)
    ->allowedFilters(['status', 'license_plate'])
    ->allowedSorts(['created_at', 'capacity'])
    ->allowedIncludes(['driver', 'type'])
    ->paginate();

// API call: /api/vehicles?filter[status]=available&sort=-created_at&include=driver
```

**Laravel Horizon** - Queue Management
```php
// Beautiful dashboard for queues
// Job monitoring and retry logic
// Metrics and performance insights

php artisan horizon
// Access at: /horizon
```

## 3.3 External Services

### Communication Services

```yaml
SMS Provider:
  Primary: Twilio
  Fallback: Amazon SNS
  
  Usage:
    - Driver notifications
    - Customer delivery alerts
    - OTP verification
  
  Configuration:
    TWILIO_SID=your_account_sid
    TWILIO_TOKEN=your_auth_token
    TWILIO_FROM=+1234567890

Email Provider:
  Primary: Amazon SES
  Alternatives: SendGrid, Postmark
  
  Usage:
    - Transactional emails
    - Reports and summaries
    - Account notifications
  
  Features:
    - Template management
    - Bounce and complaint handling
    - Analytics and tracking

Push Notifications:
  Technology: Firebase Cloud Messaging (FCM)
  
  Usage:
    - Mobile app notifications
    - Real-time alerts
    - Background updates
  
  Integration:
    composer require kreait/firebase-php
```

### Mapping & Routing

```yaml
Primary: Google Maps Platform
  APIs Used:
    - Geocoding API: Address to coordinates
    - Directions API: Route calculation
    - Distance Matrix API: ETA calculation
    - Roads API: Snap to roads
  
  Cost Optimization:
    - Cache geocoding results
    - Batch distance calculations
    - Use lower-precision for estimates

Alternative: Mapbox
  Advantages:
    - Lower cost at scale
    - Custom map styling
    - Offline capabilities
  
  APIs:
    - Geocoding
    - Directions
    - Navigation
    - Static maps

Open Source: OSRM
  Technology: Open Source Routing Machine
  
  Use Case:
    - Self-hosted routing
    - No API costs
    - Complete control
  
  Setup:
    docker run -t -i -p 5000:5000 osrm/osrm-backend osrm-routed
```

### File Storage

```yaml
Production: Amazon S3
  Buckets:
    - fleet-documents (vehicle papers)
    - delivery-proofs (signatures, photos)
    - user-uploads (profile pictures)
  
  Configuration:
    - Versioning enabled
    - Lifecycle policies for old data
    - CloudFront CDN for delivery
  
  Laravel Configuration:
    AWS_ACCESS_KEY_ID=your_key
    AWS_SECRET_ACCESS_KEY=your_secret
    AWS_DEFAULT_REGION=us-east-1
    AWS_BUCKET=fleet-documents

Development: Local or MinIO
  MinIO: S3-compatible self-hosted storage
  
  Setup:
    docker run -p 9000:9000 -p 9001:9001 \
      -e "MINIO_ROOT_USER=admin" \
      -e "MINIO_ROOT_PASSWORD=password" \
      minio/minio server /data --console-address ":9001"
```

### Monitoring & Error Tracking

```yaml
Error Tracking: Sentry
  Features:
    - Real-time error reporting
    - Release tracking
    - Performance monitoring
    - User context
  
  Laravel Integration:
    composer require sentry/sentry-laravel
    SENTRY_LARAVEL_DSN=your_dsn

Application Performance: New Relic / DataDog
  Metrics:
    - Response times
    - Database query performance
    - Memory usage
    - Throughput

Log Management:
  Development: Laravel Log
  Production Options:
    - CloudWatch Logs (AWS)
    - Papertrail
    - Loggly
    - ELK Stack (self-hosted)
  
  Structured Logging:
    Log::info('Location updated', [
        'vehicle_id' => $vehicleId,
        'lat' => $latitude,
        'lng' => $longitude,
        'timestamp' => now(),
    ]);
```

## 3.4 Development Tools

```yaml
Version Control: Git + GitHub/GitLab/Bitbucket

Code Quality:
  - PHP CS Fixer: Code style
  - PHPStan (Level 8): Static analysis
  - Larastan: Laravel-specific rules
  
  Commands:
    composer require --dev friendsofphp/php-cs-fixer
    composer require --dev phpstan/phpstan
    composer require --dev larastan/larastan

API Documentation:
  Tool: Scribe
  
  Features:
    - Auto-generate from docblocks
    - Try-it-out functionality
    - Postman/OpenAPI export
  
  Generate:
    php artisan scribe:generate

Local Development:
  - Laravel Sail (Docker-based)
  - Laravel Herd (Native Mac environment)
  - Laragon (Windows)
  - Docker Compose

IDE:
  Recommended: PhpStorm
  Free Alternative: VS Code with extensions
    - PHP Intelephense
    - Laravel Extension Pack
    - GitLens
```

---

# 4. Domain-Driven Design

## 4.1 Bounded Contexts

### Fleet Context

**Responsibility:** Manage vehicles and their lifecycle

**Core Entities:**
- Vehicle
- VehicleType
- MaintenanceRecord
- FuelLog

**Value Objects:**
- VehicleStatus (enum)
- LicensePlate
- VIN

**Domain Events:**
- VehicleCreated
- VehicleAssigned
- MaintenanceScheduled
- MaintenanceDue

**Use Cases:**
- Register new vehicle
- Assign driver to vehicle
- Schedule maintenance
- Record fuel consumption
- Decommission vehicle

### Tracking Context

**Responsibility:** Handle real-time location and route data

**Core Entities:**
- Location
- Route
- Geofence
- Trip

**Value Objects:**
- Coordinates (latitude, longitude)
- Speed
- Heading

**Domain Events:**
- LocationUpdated
- GeofenceEntered
- GeofenceExited
- SpeedLimitExceeded
- TripStarted
- TripCompleted

**Use Cases:**
- Update vehicle location
- Create geofence
- Monitor geofence breaches
- Calculate distance traveled
- Generate trip report

### Delivery Context

**Responsibility:** Manage orders and delivery execution

**Core Entities:**
- Delivery
- Order
- DeliveryItem
- DeliveryProof
- Customer

**Value Objects:**
- DeliveryStatus (enum)
- DeliveryPriority (enum)
- Address
- ETA

**Aggregates:**
- Delivery (aggregate root)
  - Order
  - DeliveryItems
  - DeliveryProofs

**Domain Events:**
- DeliveryCreated
- DeliveryAssigned
- DeliveryPickedUp
- DeliveryInTransit
- DeliveryDelivered
- DeliveryCancelled
- ETAUpdated

**Use Cases:**
- Create delivery order
- Assign delivery to driver
- Optimize multi-stop route
- Update delivery status
- Capture proof of delivery
- Calculate ETA

### Notification Context

**Responsibility:** Multi-channel message delivery

**Core Entities:**
- Notification
- NotificationTemplate
- NotificationLog

**Value Objects:**
- NotificationChannel (enum: SMS, Email, Push, In-App)
- NotificationPriority

**Domain Events:**
- NotificationSent
- NotificationFailed
- NotificationDelivered

**Use Cases:**
- Send notification
- Manage user preferences
- Retry failed notifications
- Track delivery status

### User Context

**Responsibility:** Identity, authentication, authorization

**Core Entities:**
- User
- Driver
- Dispatcher
- Admin
- Role
- Permission

**Value Objects:**
- UserType (enum)
- PhoneNumber
- EmailAddress

**Domain Events:**
- UserCreated
- UserActivated
- UserDeactivated
- DriverShiftStarted
- DriverShiftEnded

**Use Cases:**
- Register user
- Authenticate user
- Manage roles and permissions
- Track driver shifts
- Monitor dispatcher workload

## 4.2 Context Map

```
┌─────────────────┐
│   Fleet         │
│   Context       │──┐
└─────────────────┘  │
                     │  Shared Vehicle ID
                     │
┌─────────────────┐  │  ┌─────────────────┐
│   Tracking      │◄─┼──│   Delivery      │
│   Context       │  │  │   Context       │
└─────────────────┘  │  └─────────────────┘
         │           │           │
         │           │           │
         │  Vehicle  │           │ Delivery Events
         │  Location │           │
         │           │           │
         ▼           ▼           ▼
    ┌─────────────────────────────┐
    │    Notification Context     │
    └─────────────────────────────┘
                 │
                 │  User Preferences
                 ▼
         ┌─────────────────┐
         │   User Context  │
         └─────────────────┘
```

## 4.3 Domain Model Example: Delivery Aggregate

```php
<?php

namespace App\Modules\Delivery\Models;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Delivery\Enums\DeliveryStatus;
use App\Modules\Delivery\Events\DeliveryStatusChanged;

class Delivery extends Model
{
    protected $fillable = [
        'order_id',
        'vehicle_id',
        'driver_id',
        'pickup_address',
        'delivery_address',
        'status',
        'scheduled_at',
        'picked_up_at',
        'delivered_at',
        'estimated_delivery_time',
    ];

    protected $casts = [
        'status' => DeliveryStatus::class,
        'scheduled_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'estimated_delivery_time' => 'datetime',
    ];

    // Business logic methods
    public function assign(string $vehicleId, string $driverId): void
    {
        if (!$this->status->canBeAssigned()) {
            throw new InvalidDeliveryTransitionException(
                "Cannot assign delivery in {$this->status->value} status"
            );
        }

        $this->vehicle_id = $vehicleId;
        $this->driver_id = $driverId;
        $this->status = DeliveryStatus::ASSIGNED;
        $this->save();

        event(new DeliveryAssigned($this));
    }

    public function markAsPickedUp(): void
    {
        $this->ensureCanTransitionTo(DeliveryStatus::PICKED_UP);

        $this->status = DeliveryStatus::PICKED_UP;
        $this->picked_up_at = now();
        $this->save();

        event(new DeliveryPickedUp($this));
    }

    public function complete(array $proofData): void
    {
        $this->ensureCanTransitionTo(DeliveryStatus::DELIVERED);

        DB::transaction(function () use ($proofData) {
            $this->status = DeliveryStatus::DELIVERED;
            $this->delivered_at = now();
            $this->save();

            $this->proofs()->create($proofData);

            event(new DeliveryCompleted($this));
        });
    }

    private function ensureCanTransitionTo(DeliveryStatus $newStatus): void
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            throw new InvalidDeliveryTransitionException(
                "Cannot transition from {$this->status->value} to {$newStatus->value}"
            );
        }
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function items()
    {
        return $this->hasMany(DeliveryItem::class);
    }

    public function proofs()
    {
        return $this->hasMany(DeliveryProof::class);
    }
}
```

```php
<?php

namespace App\Modules\Delivery\Enums;

enum DeliveryStatus: string
{
    case PENDING = 'pending';
    case ASSIGNED = 'assigned';
    case PICKED_UP = 'picked_up';
    case IN_TRANSIT = 'in_transit';
    case DELIVERED = 'delivered';
    case CANCELLED = 'cancelled';
    case FAILED = 'failed';

    public function canBeAssigned(): bool
    {
        return $this === self::PENDING;
    }

    public function canTransitionTo(self $newStatus): bool
    {
        return match ($this) {
            self::PENDING => in_array($newStatus, [self::ASSIGNED, self::CANCELLED]),
            self::ASSIGNED => in_array($newStatus, [self::PICKED_UP, self::CANCELLED]),
            self::PICKED_UP => in_array($newStatus, [self::IN_TRANSIT, self::CANCELLED]),
            self::IN_TRANSIT => in_array($newStatus, [self::DELIVERED, self::FAILED]),
            default => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending Assignment',
            self::ASSIGNED => 'Assigned to Driver',
            self::PICKED_UP => 'Picked Up',
            self::IN_TRANSIT => 'In Transit',
            self::DELIVERED => 'Delivered',
            self::CANCELLED => 'Cancelled',
            self::FAILED => 'Delivery Failed',
        };
    }
}
```

---

# 5. Database Architecture

## 5.1 Database Schema Design

### Fleet Module Tables

```sql
-- Vehicle Types
CREATE TABLE vehicle_types (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    default_capacity_kg DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_vehicle_types_slug ON vehicle_types(slug);

-- Vehicles
CREATE TABLE vehicles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    license_plate VARCHAR(50) UNIQUE NOT NULL,
    vehicle_type_id UUID NOT NULL REFERENCES vehicle_types(id) ON DELETE RESTRICT,
    driver_id UUID REFERENCES users(id) ON DELETE SET NULL,
    make VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    year INTEGER NOT NULL,
    vin VARCHAR(17) UNIQUE,
    status VARCHAR(50) NOT NULL DEFAULT 'available',
    capacity_kg DECIMAL(10, 2) NOT NULL,
    current_odometer INTEGER DEFAULT 0,
    last_maintenance_date DATE,
    next_maintenance_date DATE,
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE INDEX idx_vehicles_license_plate ON vehicles(license_plate);
CREATE INDEX idx_vehicles_status ON vehicles(status) WHERE deleted_at IS NULL;
CREATE INDEX idx_vehicles_driver_id ON vehicles(driver_id) WHERE driver_id IS NOT NULL;
CREATE INDEX idx_vehicles_next_maintenance ON vehicles(next_maintenance_date) WHERE next_maintenance_date IS NOT NULL;

-- Maintenance Records
CREATE TABLE maintenance_records (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    vehicle_id UUID NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL, -- 'routine', 'repair', 'inspection'
    description TEXT NOT NULL,
    cost DECIMAL(10, 2) NOT NULL,
    performed_at DATE NOT NULL,
    odometer_reading INTEGER NOT NULL,
    performed_by VARCHAR(255),
    notes TEXT,
    attachments JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_maintenance_vehicle_id ON maintenance_records(vehicle_id, performed_at DESC);
CREATE INDEX idx_maintenance_type ON maintenance_records(type);

-- Fuel Logs
CREATE TABLE fuel_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    vehicle_id UUID NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    driver_id UUID REFERENCES users(id) ON DELETE SET NULL,
    liters DECIMAL(8, 2) NOT NULL,
    cost DECIMAL(10, 2) NOT NULL,
    odometer_reading INTEGER NOT NULL,
    fuel_type VARCHAR(50) NOT NULL,
    station_name VARCHAR(255),
    location GEOGRAPHY(POINT, 4326),
    filled_at TIMESTAMP NOT NULL,
    receipt_url TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_fuel_logs_vehicle_id ON fuel_logs(vehicle_id, filled_at DESC);
CREATE INDEX idx_fuel_logs_filled_at ON fuel_logs(filled_at);
```

### Tracking Module Tables

```sql
-- Enable PostGIS extension
CREATE EXTENSION IF NOT EXISTS postgis;

-- Locations (Time-Series Optimized)
CREATE TABLE locations (
    id UUID NOT NULL DEFAULT gen_random_uuid(),
    vehicle_id UUID NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    driver_id UUID REFERENCES users(id) ON DELETE SET NULL,
    coordinates GEOGRAPHY(POINT, 4326) NOT NULL,
    speed DECIMAL(5, 2), -- km/h
    heading DECIMAL(5, 2), -- degrees (0-360)
    accuracy DECIMAL(8, 2), -- meters
    altitude DECIMAL(8, 2), -- meters
    battery_level INTEGER, -- percentage
    is_engine_on BOOLEAN DEFAULT true,
    recorded_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (vehicle_id, recorded_at)
);

-- Convert to TimescaleDB hypertable for time-series optimization
SELECT create_hypertable('locations', 'recorded_at', 
    chunk_time_interval => INTERVAL '1 day',
    if_not_exists => TRUE
);

-- Create spatial index
CREATE INDEX idx_locations_coordinates ON locations USING GIST(coordinates);
CREATE INDEX idx_locations_vehicle_recorded ON locations(vehicle_id, recorded_at DESC);
CREATE INDEX idx_locations_recorded_at ON locations(recorded_at DESC);

-- Compression policy (compress data older than 7 days)
SELECT add_compression_policy('locations', INTERVAL '7 days');

-- Retention policy (keep data for 1 year)
SELECT add_retention_policy('locations', INTERVAL '1 year');

-- Routes
CREATE TABLE routes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    start_location GEOGRAPHY(POINT, 4326) NOT NULL,
    end_location GEOGRAPHY(POINT, 4326) NOT NULL,
    waypoints JSONB, -- Array of coordinates
    total_distance_km DECIMAL(10, 2),
    estimated_duration_minutes INTEGER,
    is_optimized BOOLEAN DEFAULT false,
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_routes_start_location ON routes USING GIST(start_location);
CREATE INDEX idx_routes_end_location ON routes USING GIST(end_location);

-- Geofences
CREATE TABLE geofences (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    description TEXT,
    geometry GEOGRAPHY(POLYGON, 4326) NOT NULL,
    type VARCHAR(50) NOT NULL, -- 'warehouse', 'restricted', 'customer_area'
    is_active BOOLEAN DEFAULT true,
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_geofences_geometry ON geofences USING GIST(geometry);
CREATE INDEX idx_geofences_type ON geofences(type) WHERE is_active = true;

-- Geofence Events
CREATE TABLE geofence_events (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    geofence_id UUID NOT NULL REFERENCES geofences(id) ON DELETE CASCADE,
    vehicle_id UUID NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    driver_id UUID REFERENCES users(id) ON DELETE SET NULL,
    event_type VARCHAR(20) NOT NULL, -- 'entered', 'exited'
    location GEOGRAPHY(POINT, 4326) NOT NULL,
    occurred_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_geofence_events_vehicle ON geofence_events(vehicle_id, occurred_at DESC);
CREATE INDEX idx_geofence_events_geofence ON geofence_events(geofence_id, occurred_at DESC);

-- Trips
CREATE TABLE trips (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    vehicle_id UUID NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    driver_id UUID NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    route_id UUID REFERENCES routes(id) ON DELETE SET NULL,
    start_location GEOGRAPHY(POINT, 4326) NOT NULL,
    end_location GEOGRAPHY(POINT, 4326),
    start_odometer INTEGER NOT NULL,
    end_odometer INTEGER,
    distance_km DECIMAL(10, 2),
    duration_minutes INTEGER,
    started_at TIMESTAMP NOT NULL,
    ended_at TIMESTAMP,
    status VARCHAR(50) NOT NULL DEFAULT 'in_progress',
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_trips_vehicle_started ON trips(vehicle_id, started_at DESC);
CREATE INDEX idx_trips_driver ON trips(driver_id, started_at DESC);
CREATE INDEX idx_trips_status ON trips(status) WHERE status = 'in_progress';
```

### Delivery Module Tables

```sql
-- Customers
CREATE TABLE customers (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    company_name VARCHAR(255),
    default_address TEXT,
    default_location GEOGRAPHY(POINT, 4326),
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE INDEX idx_customers_email ON customers(email) WHERE deleted_at IS NULL;
CREATE INDEX idx_customers_phone ON customers(phone) WHERE deleted_at IS NULL;

-- Orders
CREATE TABLE orders (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    order_number VARCHAR(100) UNIQUE NOT NULL,
    customer_id UUID NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    total_amount DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    notes TEXT,
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_orders_number ON orders(order_number);
CREATE INDEX idx_orders_customer ON orders(customer_id, created_at DESC);
CREATE INDEX idx_orders_status ON orders(status);

-- Deliveries
CREATE TABLE deliveries (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    delivery_number VARCHAR(100) UNIQUE NOT NULL,
    order_id UUID NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    vehicle_id UUID REFERENCES vehicles(id) ON DELETE SET NULL,
    driver_id UUID REFERENCES users(id) ON DELETE SET NULL,
    route_id UUID REFERENCES routes(id) ON DELETE SET NULL,
    
    pickup_address TEXT NOT NULL,
    pickup_location GEOGRAPHY(POINT, 4326) NOT NULL,
    pickup_contact_name VARCHAR(255),
    pickup_contact_phone VARCHAR(50),
    
    delivery_address TEXT NOT NULL,
    delivery_location GEOGRAPHY(POINT, 4326) NOT NULL,
    delivery_contact_name VARCHAR(255),
    delivery_contact_phone VARCHAR(50),
    
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    priority VARCHAR(20) NOT NULL DEFAULT 'normal', -- 'low', 'normal', 'high', 'urgent'
    
    scheduled_at TIMESTAMP,
    assigned_at TIMESTAMP,
    picked_up_at TIMESTAMP,
    delivered_at TIMESTAMP,
    
    estimated_delivery_time TIMESTAMP,
    actual_delivery_time TIMESTAMP,
    
    special_instructions TEXT,
    metadata JSONB,
    
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE INDEX idx_deliveries_number ON deliveries(delivery_number);
CREATE INDEX idx_deliveries_order ON deliveries(order_id);
CREATE INDEX idx_deliveries_vehicle ON deliveries(vehicle_id) WHERE vehicle_id IS NOT NULL;
CREATE INDEX idx_deliveries_driver ON deliveries(driver_id) WHERE driver_id IS NOT NULL;
CREATE INDEX idx_deliveries_status ON deliveries(status) WHERE deleted_at IS NULL;
CREATE INDEX idx_deliveries_scheduled ON deliveries(scheduled_at) WHERE scheduled_at IS NOT NULL;
CREATE INDEX idx_deliveries_pickup_location ON deliveries USING GIST(pickup_location);
CREATE INDEX idx_deliveries_delivery_location ON deliveries USING GIST(delivery_location);

-- Delivery Items
CREATE TABLE delivery_items (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    delivery_id UUID NOT NULL REFERENCES deliveries(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    quantity INTEGER NOT NULL DEFAULT 1,
    weight_kg DECIMAL(10, 2),
    dimensions JSONB, -- {length, width, height}
    sku VARCHAR(100),
    barcode VARCHAR(100),
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_delivery_items_delivery ON delivery_items(delivery_id);

-- Delivery Proofs
CREATE TABLE delivery_proofs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    delivery_id UUID NOT NULL REFERENCES deliveries(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL, -- 'signature', 'photo', 'note'
    signature_data TEXT, -- Base64 encoded signature
    photo_url TEXT,
    notes TEXT,
    recipient_name VARCHAR(255),
    location GEOGRAPHY(POINT, 4326),
    captured_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_delivery_proofs_delivery ON delivery_proofs(delivery_id);

-- Delivery Status History
CREATE TABLE delivery_status_history (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    delivery_id UUID NOT NULL REFERENCES deliveries(id) ON DELETE CASCADE,
    from_status VARCHAR(50),
    to_status VARCHAR(50) NOT NULL,
    changed_by UUID REFERENCES users(id) ON DELETE SET NULL,
    notes TEXT,
    location GEOGRAPHY(POINT, 4326),
    occurred_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_delivery_status_history_delivery ON delivery_status_history(delivery_id, occurred_at DESC);
```

### Notification Module Tables

```sql
-- Notification Templates
CREATE TABLE notification_templates (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    channels JSONB NOT NULL, -- ['sms', 'email', 'push']
    subject VARCHAR(255), -- For email
    body TEXT NOT NULL,
    variables JSONB, -- Available template variables
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_notification_templates_slug ON notification_templates(slug);

-- Notifications
CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type VARCHAR(255) NOT NULL,
    channel VARCHAR(50) NOT NULL, -- 'sms', 'email', 'push', 'in_app'
    title VARCHAR(255),
    body TEXT NOT NULL,
    data JSONB,
    status VARCHAR(50) NOT NULL DEFAULT 'pending', -- 'pending', 'sent', 'delivered', 'failed'
    sent_at TIMESTAMP,
    delivered_at TIMESTAMP,
    read_at TIMESTAMP,
    error_message TEXT,
    attempts INTEGER DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_notifications_user ON notifications(user_id, created_at DESC);
CREATE INDEX idx_notifications_status ON notifications(status) WHERE status = 'pending';
CREATE INDEX idx_notifications_read ON notifications(user_id, read_at) WHERE read_at IS NULL;

-- User Notification Preferences
CREATE TABLE user_notification_preferences (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    channel VARCHAR(50) NOT NULL,
    event_type VARCHAR(255) NOT NULL,
    is_enabled BOOLEAN DEFAULT true,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id, channel, event_type)
);

CREATE INDEX idx_user_notif_prefs_user ON user_notification_preferences(user_id);
```

### User Module Tables

```sql
-- Users
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(50) UNIQUE,
    password VARCHAR(255) NOT NULL,
    type VARCHAR(50) NOT NULL, -- 'admin', 'dispatcher', 'driver'
    is_active BOOLEAN DEFAULT true,
    email_verified_at TIMESTAMP,
    phone_verified_at TIMESTAMP,
    avatar_url TEXT,
    metadata JSONB,
    remember_token VARCHAR(100),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE INDEX idx_users_email ON users(email) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_phone ON users(phone) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_type ON users(type) WHERE deleted_at IS NULL AND is_active = true;

-- Driver Profiles
CREATE TABLE driver_profiles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    license_number VARCHAR(100) NOT NULL,
    license_expiry_date DATE NOT NULL,
    license_type VARCHAR(50) NOT NULL,
    emergency_contact_name VARCHAR(255),
    emergency_contact_phone VARCHAR(50),
    date_of_birth DATE,
    address TEXT,
    hire_date DATE,
    status VARCHAR(50) DEFAULT 'active', -- 'active', 'on_leave', 'suspended'
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id)
);

CREATE INDEX idx_driver_profiles_license ON driver_profiles(license_number);
CREATE INDEX idx_driver_profiles_status ON driver_profiles(status);

-- Driver Shifts
CREATE TABLE driver_shifts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    driver_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    vehicle_id UUID REFERENCES vehicles(id) ON DELETE SET NULL,
    started_at TIMESTAMP NOT NULL,
    ended_at TIMESTAMP,
    start_location GEOGRAPHY(POINT, 4326),
    end_location GEOGRAPHY(POINT, 4326),
    start_odometer INTEGER,
    end_odometer INTEGER,
    status VARCHAR(50) NOT NULL DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_driver_shifts_driver ON driver_shifts(driver_id, started_at DESC);
CREATE INDEX idx_driver_shifts_status ON driver_shifts(status) WHERE status = 'active';

-- Roles (Spatie Permission)
CREATE TABLE roles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    guard_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(name, guard_name)
);

-- Permissions
CREATE TABLE permissions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    guard_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(name, guard_name)
);

-- Model Has Permissions
CREATE TABLE model_has_permissions (
    permission_id UUID NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    model_type VARCHAR(255) NOT NULL,
    model_id UUID NOT NULL,
    PRIMARY KEY(permission_id, model_id, model_type)
);

CREATE INDEX idx_model_has_permissions_model ON model_has_permissions(model_id, model_type);

-- Model Has Roles
CREATE TABLE model_has_roles (
    role_id UUID NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    model_type VARCHAR(255) NOT NULL,
    model_id UUID NOT NULL,
    PRIMARY KEY(role_id, model_id, model_type)
);

CREATE INDEX idx_model_has_roles_model ON model_has_roles(model_id, model_type);

-- Role Has Permissions
CREATE TABLE role_has_permissions (
    permission_id UUID NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    role_id UUID NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    PRIMARY KEY(permission_id, role_id)
);
```

### Analytics Module Tables

```sql
-- Daily Metrics (Pre-aggregated)
CREATE TABLE daily_metrics (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    date DATE NOT NULL,
    total_deliveries INTEGER DEFAULT 0,
    completed_deliveries INTEGER DEFAULT 0,
    failed_deliveries INTEGER DEFAULT 0,
    total_distance_km DECIMAL(10, 2) DEFAULT 0,
    total_fuel_liters DECIMAL(10, 2) DEFAULT 0,
    active_vehicles INTEGER DEFAULT 0,
    active_drivers INTEGER DEFAULT 0,
    average_delivery_time_minutes INTEGER,
    metadata JSONB,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(date)
);

CREATE INDEX idx_daily_metrics_date ON daily_metrics(date DESC);

-- Vehicle Performance Metrics
CREATE TABLE vehicle_metrics (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    vehicle_id UUID NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    date DATE NOT NULL,
    distance_km DECIMAL(10, 2) DEFAULT 0,
    fuel_consumed_liters DECIMAL(10, 2) DEFAULT 0,
    deliveries_count INTEGER DEFAULT 0,
    idle_time_minutes INTEGER DEFAULT 0,
    active_time_minutes INTEGER DEFAULT 0,
    average_speed_kmh DECIMAL(5, 2),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(vehicle_id, date)
);

CREATE INDEX idx_vehicle_metrics_vehicle_date ON vehicle_metrics(vehicle_id, date DESC);

-- Driver Performance Metrics
CREATE TABLE driver_metrics (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    driver_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    date DATE NOT NULL,
    deliveries_completed INTEGER DEFAULT 0,
    deliveries_failed INTEGER DEFAULT 0,
    distance_km DECIMAL(10, 2) DEFAULT 0,
    working_hours DECIMAL(5, 2) DEFAULT 0,
    on_time_deliveries INTEGER DEFAULT 0,
    late_deliveries INTEGER DEFAULT 0,
    average_rating DECIMAL(3, 2),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(driver_id, date)
);

CREATE INDEX idx_driver_metrics_driver_date ON driver_metrics(driver_id, date DESC);
```

## 5.2 Database Optimization Strategies

### Indexing Strategy

```sql
-- Composite indexes for common query patterns
CREATE INDEX idx_deliveries_status_scheduled 
ON deliveries(status, scheduled_at) 
WHERE deleted_at IS NULL AND status != 'delivered';

-- Partial indexes for active records
CREATE INDEX idx_vehicles_active 
ON vehicles(status, vehicle_type_id) 
WHERE deleted_at IS NULL AND is_active = true;

-- Covering indexes (include frequently selected columns)
CREATE INDEX idx_locations_vehicle_time_covering 
ON locations(vehicle_id, recorded_at DESC) 
INCLUDE (coordinates, speed, heading);

-- GIN indexes for JSONB queries
CREATE INDEX idx_vehicles_metadata_gin ON vehicles USING GIN(metadata);
CREATE INDEX idx_deliveries_metadata_gin ON deliveries USING GIN(metadata);
```

### Partitioning Strategy

```sql
-- Partition locations table by month
CREATE TABLE locations (
    -- columns as before
) PARTITION BY RANGE (recorded_at);

-- Create partitions
CREATE TABLE locations_2024_01 PARTITION OF locations
    FOR VALUES FROM ('2024-01-01') TO ('2024-02-01');

CREATE TABLE locations_2024_02 PARTITION OF locations
    FOR VALUES FROM ('2024-02-01') TO ('2024-03-01');

-- Auto-create partitions with pg_partman extension
CREATE EXTENSION pg_partman;

SELECT partman.create_parent(
    p_parent_table => 'public.locations',
    p_control => 'recorded_at',
    p_type => 'native',
    p_interval => 'monthly',
    p_premake => 3
);
```

### Query Optimization

```php
// app/Modules/Tracking/Repositories/LocationRepository.php
<?php

namespace App\Modules\Tracking\Repositories;

use App\Modules\Tracking\Models\Location;
use Illuminate\Support\Facades\DB;

class LocationRepository
{
    public function getLatestLocationForVehicles(array $vehicleIds): Collection
    {
        // Use DISTINCT ON for efficient latest record per vehicle
        return DB::table('locations')
            ->select('DISTINCT ON (vehicle_id) *')
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderBy('vehicle_id')
            ->orderByDesc('recorded_at')
            ->get();
    }

    public function getLocationsInGeofence(string $geofenceId, Carbon $since): Collection
    {
        return DB::table('locations as l')
            ->join('geofences as g', function ($join) use ($geofenceId) {
                $join->where('g.id', $geofenceId)
                     ->whereRaw('ST_Contains(g.geometry, l.coordinates)');
            })
            ->where('l.recorded_at', '>=', $since)
            ->select('l.*')
            ->get();
    }

    public function getVehiclesNearLocation(float $lat, float $lng, int $radiusMeters): Collection
    {
        // Use spatial index for efficient proximity search
        return DB::table('locations as l1')
            ->select('l1.*')
            ->whereRaw('
                l1.id IN (
                    SELECT DISTINCT ON (vehicle_id) id
                    FROM locations
                    ORDER BY vehicle_id, recorded_at DESC
                )
            ')
            ->whereRaw('
                ST_DWithin(
                    l1.coordinates,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                    ?
                )
            ', [$lng, $lat, $radiusMeters])
            ->get();
    }
}
```

## 5.3 Database Connection Management

```php
// config/database.php
'connections' => [
    'pgsql' => [
        'driver' => 'pgsql',
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '5432'),
        'database' => env('DB_DATABASE', 'fleet_management'),
        'username' => env('DB_USERNAME', 'fleet_user'),
        'password' => env('DB_PASSWORD', ''),
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'search_path' => 'public',
        'sslmode' => 'prefer',
        
        // Connection pooling via PgBouncer
        'options' => [
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_EMULATE_PREPARES => true,
        ],
    ],

    // Read replica for reporting
    'pgsql_read' => [
        'driver' => 'pgsql',
        'read' => [
            'host' => env('DB_READ_HOST', '127.0.0.1'),
        ],
        'write' => [
            'host' => env('DB_HOST', '127.0.0.1'),
        ],
        'sticky' => true,
        // ... other config same as pgsql
    ],
],

// Define which models use read replicas
'read' => ['analytics', 'reports'],
'write' => [],
```

---

# 6. Real-Time Communication Architecture

## 6.1 WebSocket Architecture

### Laravel Reverb Setup

```bash
# Install Laravel Reverb
php artisan install:broadcasting

# Configure .env
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST="localhost"
REVERB_PORT=8080
REVERB_SCHEME=http

REVERB_ALLOWED_ORIGINS=*
```

### Broadcasting Configuration

```php
// config/broadcasting.php
'connections' => [
    'reverb' => [
        'driver' => 'reverb',
        'key' => env('REVERB_APP_KEY'),
        'secret' => env('REVERB_APP_SECRET'),
        'app_id' => env('REVERB_APP_ID'),
        'options' => [
            'host' => env('REVERB_HOST', '0.0.0.0'),
            'port' => env('REVERB_PORT', 8080),
            'scheme' => env('REVERB_SCHEME', 'http'),
            'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
        ],
        'client_options' => [
            // Options from config/reverb.php
        ],
        'scaling' => [
            'enabled' => env('REVERB_SCALING_ENABLED', false),
            'channel' => env('REVERB_SCALING_CHANNEL', 'reverb'),
        ],
    ],

    'pusher' => [
        // Fallback option
        'driver' => 'pusher',
        'key' => env('PUSHER_APP_KEY'),
        'secret' => env('PUSHER_APP_SECRET'),
        'app_id' => env('PUSHER_APP_ID'),
        'options' => [
            'cluster' => env('PUSHER_APP_CLUSTER'),
            'host' => env('PUSHER_HOST') ?: 'api-'.env('PUSHER_APP_CLUSTER', 'mt1').'.pusher.com',
            'port' => env('PUSHER_PORT', 443),
            'scheme' => env('PUSHER_SCHEME', 'https'),
            'encrypted' => true,
            'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
        ],
    ],
],
```

## 6.2 Broadcasting Events

### Location Update Event

```php
// app/Modules/Tracking/Events/LocationUpdated.php
<?php

namespace App\Modules\Tracking\Events;

use App\Modules\Tracking\Models\Location;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LocationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Location $location
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            // Public channel for all dispatchers
            new Channel('fleet.tracking'),
            
            // Private channel for specific vehicle
            new PrivateChannel('vehicle.'.$this->location->vehicle_id),
            
            // Private channel for driver
            new PrivateChannel('driver.'.$this->location->driver_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'location.updated';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'vehicle_id' => $this->location->vehicle_id,
            'driver_id' => $this->location->driver_id,
            'latitude' => $this->location->coordinates->latitude,
            'longitude' => $this->location->coordinates->longitude,
            'speed' => $this->location->speed,
            'heading' => $this->location->heading,
            'battery_level' => $this->location->battery_level,
            'timestamp' => $this->location->recorded_at->toIso8601String(),
        ];
    }

    /**
     * Determine if this event should be broadcast synchronously.
     */
    public function shouldBroadcastNow(): bool
    {
        // Broadcast immediately for real-time tracking
        return true;
    }
}
```

### Delivery Status Event

```php
// app/Modules/Delivery/Events/DeliveryStatusChanged.php
<?php

namespace App\Modules\Delivery\Events;

use App\Modules\Delivery\Models\Delivery;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Delivery $delivery,
        public string $previousStatus
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('delivery.'.$this->delivery->id),
            new PrivateChannel('customer.'.$this->delivery->order->customer_id),
            new Channel('dispatchers'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'delivery_id' => $this->delivery->id,
            'delivery_number' => $this->delivery->delivery_number,
            'previous_status' => $this->previousStatus,
            'current_status' => $this->delivery->status->value,
            'estimated_delivery_time' => $this->delivery->estimated_delivery_time?->toIso8601String(),
            'driver' => [
                'id' => $this->delivery->driver_id,
                'name' => $this->delivery->driver?->name,
            ],
            'updated_at' => $this->delivery->updated_at->toIso8601String(),
        ];
    }
}
```

## 6.3 Channel Authorization

```php
// routes/channels.php
<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;

// Private vehicle channel (only driver and dispatchers)
Broadcast::channel('vehicle.{vehicleId}', function (User $user, string $vehicleId) {
    return $user->hasRole(['admin', 'dispatcher']) || 
           $user->vehicles()->where('id', $vehicleId)->exists();
});

// Private driver channel
Broadcast::channel('driver.{driverId}', function (User $user, string $driverId) {
    return $user->id === $driverId || $user->hasRole(['admin', 'dispatcher']);
});

// Private delivery channel
Broadcast::channel('delivery.{deliveryId}', function (User $user, string $deliveryId) {
    if ($user->hasRole(['admin', 'dispatcher'])) {
        return true;
    }
    
    // Check if user is the assigned driver
    return \App\Modules\Delivery\Models\Delivery::where('id', $deliveryId)
        ->where('driver_id', $user->id)
        ->exists();
});

// Private customer channel
Broadcast::channel('customer.{customerId}', function (User $user, string $customerId) {
    return $user->hasRole(['admin', 'dispatcher']);
});

// Presence channel for dispatchers
Broadcast::channel('dispatchers', function (User $user) {
    if ($user->hasRole('dispatcher')) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => $user->avatar_url,
        ];
    }
    return false;
});

// Fleet tracking channel (public for authenticated users)
Broadcast::channel('fleet.tracking', function (User $user) {
    return $user->hasAnyRole(['admin', 'dispatcher']);
});
```

## 6.4 Client-Side Integration

### Laravel Echo Setup

```javascript
// resources/js/bootstrap.js
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: '/broadcasting/auth',
    auth: {
        headers: {
            Authorization: `Bearer ${localStorage.getItem('api_token')}`,
        },
    },
});
```

### React Component Example

```jsx
// resources/js/components/FleetMap.jsx
import { useEffect, useState } from 'react';
import Echo from 'laravel-echo';

export default function FleetMap() {
    const [vehicles, setVehicles] = useState({});

    useEffect(() => {
        // Subscribe to fleet tracking channel
        const channel = window.Echo.channel('fleet.tracking');

        channel.listen('.location.updated', (event) => {
            setVehicles(prev => ({
                ...prev,
                [event.vehicle_id]: {
                    latitude: event.latitude,
                    longitude: event.longitude,
                    speed: event.speed,
                    heading: event.heading,
                    battery_level: event.battery_level,
                    timestamp: event.timestamp,
                }
            }));
        });

        // Cleanup
        return () => {
            channel.stopListening('.location.updated');
            window.Echo.leave('fleet.tracking');
        };
    }, []);

    return (
        <div className="fleet-map">
            {Object.entries(vehicles).map(([vehicleId, location]) => (
                <VehicleMarker 
                    key={vehicleId}
                    vehicleId={vehicleId}
                    location={location}
                />
            ))}
        </div>
    );
}
```

### Mobile App Integration (React Native)

```javascript
// mobile/src/services/websocket.js
import Echo from 'laravel-echo';
import Pusher from 'pusher-js/react-native';

class WebSocketService {
    constructor() {
        this.echo = null;
        this.listeners = new Map();
    }

    connect(token) {
        this.echo = new Echo({
            broadcaster: 'pusher',
            key: Config.PUSHER_APP_KEY,
            cluster: Config.PUSHER_APP_CLUSTER,
            forceTLS: true,
            authEndpoint: `${Config.API_URL}/broadcasting/auth`,
            auth: {
                headers: {
                    Authorization: `Bearer ${token}`,
                },
            },
        });
    }

    subscribeToDelivery(deliveryId, callback) {
        const channel = this.echo.private(`delivery.${deliveryId}`);
        
        channel.listen('.delivery.status.changed', (event) => {
            callback(event);
        });

        this.listeners.set(`delivery.${deliveryId}`, channel);
    }

    subscribeToDriverChannel(driverId, onLocationRequest) {
        const channel = this.echo.private(`driver.${driverId}`);
        
        channel.listen('.location.request', (event) => {
            onLocationRequest(event);
        });

        return channel;
    }

    disconnect() {
        if (this.echo) {
            this.listeners.forEach(channel => {
                this.echo.leave(channel);
            });
            this.echo.disconnect();
        }
    }
}

export default new WebSocketService();
```

## 6.5 Performance Optimization for Real-Time

### Batching Location Updates

```php
// app/Modules/Tracking/Services/LocationBatchService.php
<?php

namespace App\Modules\Tracking\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class LocationBatchService
{
    private const BATCH_SIZE = 100;
    private const BATCH_INTERVAL = 1; // seconds

    public function queueLocationUpdate(array $locationData): void
    {
        $key = 'location_batch:' . now()->format('YmdHis');
        
        Redis::rpush($key, json_encode($locationData));
        Redis::expire($key, 60); // Expire after 1 minute

        $count = Redis::llen($key);
        
        if ($count >= self::BATCH_SIZE) {
            $this->processBatch($key);
        }
    }

    public function processBatch(string $key): void
    {
        $locations = Redis::lrange($key, 0, -1);
        Redis::del($key);

        if (empty($locations)) {
            return;
        }

        $data = array_map(fn($loc) => json_decode($loc, true), $locations);

        // Bulk insert
        DB::table('locations')->insert($data);

        // Broadcast only the latest location per vehicle
        $latestByVehicle = collect($data)
            ->groupBy('vehicle_id')
            ->map(fn($group) => $group->sortByDesc('recorded_at')->first());

        foreach ($latestByVehicle as $location) {
            broadcast(new LocationUpdated(
                Location::find($location['id'])
            ))->toOthers();
        }
    }

    public function schedulePeriodicProcessing(): void
    {
        // Process batches every second
        while (true) {
            $keys = Redis::keys('location_batch:*');
            
            foreach ($keys as $key) {
                $this->processBatch($key);
            }

            sleep(self::BATCH_INTERVAL);
        }
    }
}
```

### Rate Limiting Broadcasts

```php
// app/Modules/Tracking/Events/LocationUpdated.php
public function broadcastWhen(): bool
{
    // Only broadcast if location changed significantly
    $lastBroadcast = Cache::get("last_broadcast:{$this->location->vehicle_id}");
    
    if (!$lastBroadcast) {
        Cache::put("last_broadcast:{$this->location->vehicle_id}", now(), 5);
        return true;
    }

    $timeSinceLastBroadcast = now()->diffInSeconds($lastBroadcast);
    
    // Broadcast at most once per second
    if ($timeSinceLastBroadcast < 1) {
        return false;
    }

    Cache::put("last_broadcast:{$this->location->vehicle_id}", now(), 5);
    return true;
}
```

### Redis Pub/Sub for Horizontal Scaling

```php
// config/broadcasting.php
'connections' => [
    'reverb' => [
        // ... other config
        'scaling' => [
            'enabled' => true,
            'channel' => 'reverb',
            'server' => [
                'host' => env('REDIS_HOST', '127.0.0.1'),
                'port' => env('REDIS_PORT', 6379),
            ],
        ],
    ],
],
```

---

# 7. API Design & Standards

## 7.1 RESTful API Design Principles

### Resource Naming Conventions

```
Good Examples:
GET    /api/v1/vehicles                 # List vehicles
GET    /api/v1/vehicles/{id}            # Get vehicle
POST   /api/v1/vehicles                 # Create vehicle
PUT    /api/v1/vehicles/{id}            # Update vehicle
DELETE /api/v1/vehicles/{id}            # Delete vehicle
GET    /api/v1/vehicles/{id}/locations  # Nested resource

POST   /api/v1/deliveries/{id}/assign   # Action on resource
POST   /api/v1/deliveries/{id}/complete # Action on resource

Bad Examples:
GET    /api/v1/getAllVehicles           # Avoid verbs in URLs
POST   /api/v1/vehicle/create           # Redundant 'create'
GET    /api/v1/vehicles/list            # Redundant 'list'
```

### HTTP Methods & Status Codes

```yaml
GET (Retrieve):
  Success: 200 OK
  Not Found: 404 Not Found
  Example: GET /api/v1/vehicles/123

POST (Create):
  Success: 201 Created (with Location header)
  Validation Error: 422 Unprocessable Entity
  Example: POST /api/v1/vehicles

PUT (Full Update):
  Success: 200 OK
  Not Found: 404 Not Found
  Example: PUT /api/v1/vehicles/123

PATCH (Partial Update):
  Success: 200 OK
  Not Found: 404 Not Found
  Example: PATCH /api/v1/vehicles/123

DELETE:
  Success: 204 No Content
  Not Found: 404 Not Found
  Example: DELETE /api/v1/vehicles/123

Common Error Codes:
  400 Bad Request: Invalid request format
  401 Unauthorized: Authentication required
  403 Forbidden: Insufficient permissions
  404 Not Found: Resource doesn't exist
  422 Unprocessable Entity: Validation failed
  429 Too Many Requests: Rate limit exceeded
  500 Internal Server Error: Server error
  503 Service Unavailable: Service down
```

## 7.2 API Versioning Strategy

### URL-Based Versioning

```php
// routes/api.php
<?php

use Illuminate\Support\Facades\Route;

// Version 1
Route::prefix('v1')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        require __DIR__.'/../app/Modules/Fleet/routes.php';
        require __DIR__.'/../app/Modules/Tracking/routes.php';
        require __DIR__.'/../app/Modules/Delivery/routes.php';
        require __DIR__.'/../app/Modules/Notification/routes.php';
    });
});

// Version 2 (with breaking changes)
Route::prefix('v2')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        // New version with different response structures
        require __DIR__.'/../app/Modules/Fleet/routes_v2.php';
    });
});
```

### Version Negotiation Middleware

```php
// app/Http/Middleware/EnsureApiVersion.php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureApiVersion
{
    public function handle(Request $request, Closure $next, string $version)
    {
        $requestedVersion = $request->header('Accept-Version', 'v1');
        
        if ($requestedVersion !== $version) {
            return response()->json([
                'error' => 'API version mismatch',
                'requested' => $requestedVersion,
                'required' => $version,
            ], 400);
        }

        return $next($request);
    }
}
```

## 7.3 Request & Response Standards

### Standard Response Format

```php
// app/Http/Resources/BaseResource.php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BaseResource extends JsonResource
{
    protected function wrapData(array $data): array
    {
        return [
            'success' => true,
            'data' => $data,
            'meta' => [
                'timestamp' => now()->toIso8601String(),
                'version' => 'v1',
            ],
        ];
    }
}
```

### Success Response Examples

```json
// Single Resource
{
    "success": true,
    "data": {
        "id": "550e8400-e29b-41d4-a716-446655440000",
        "license_plate": "ABC-1234",
        "status": "available",
        "vehicle_type": {
            "id": "660e8400-e29b-41d4-a716-446655440000",
            "name": "Van"
        }
    },
    "meta": {
        "timestamp": "2024-12-13T10:30:00Z",
        "version": "v1"
    }
}

// Collection
{
    "success": true,
    "data": [
        {
            "id": "550e8400-e29b-41d4-a716-446655440000",
            "license_plate": "ABC-1234"
        }
    ],
    "links": {
        "first": "http://api.example.com/v1/vehicles?page=1",
        "last": "http://api.example.com/v1/vehicles?page=10",
        "prev": null,
        "next": "http://api.example.com/v1/vehicles?page=2"
    },
    "meta": {
        "current_page": 1,
        "from": 1,
        "last_page": 10,
        "per_page": 15,
        "to": 15,
        "total": 150,
        "timestamp": "2024-12-13T10:30:00Z",
        "version": "v1"
    }
}
```

### Error Response Standard

```php
// app/Exceptions/Handler.php
<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    public function render($request, Throwable $e)
    {
        if ($request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    protected function handleApiException($request, Throwable $e)
    {
        $statusCode = method_exists($e, 'getStatusCode') 
            ? $e->getStatusCode() 
            : 500;

        $response = [
            'success' => false,
            'error' => [
                'message' => $e->getMessage(),
                'type' => class_basename($e),
                'code' => $statusCode,
            ],
            'meta' => [
                'timestamp' => now()->toIso8601String(),
                'version' => 'v1',
            ],
        ];

        // Add validation errors
        if ($e instanceof ValidationException) {
            $response['error']['errors'] = $e->errors();
            $statusCode = 422;
        }

        // Add trace in development
        if (config('app.debug')) {
            $response['error']['trace'] = $e->getTrace();
        }

        return response()->json($response, $statusCode);
    }
}
```

### Error Response Examples

```json
// Validation Error
{
    "success": false,
    "error": {
        "message": "The given data was invalid.",
        "type": "ValidationException",
        "code": 422,
        "errors": {
            "license_plate": [
                "The license plate has already been taken."
            ],
            "year": [
                "The year must be between 1900 and 2025."
            ]
        }
    },
    "meta": {
        "timestamp": "2024-12-13T10:30:00Z",
        "version": "v1"
    }
}

// Not Found Error
{
    "success": false,
    "error": {
        "message": "Vehicle not found",
        "type": "NotFoundHttpException",
        "code": 404
    },
    "meta": {
        "timestamp": "2024-12-13T10:30:00Z",
        "version": "v1"
    }
}

// Server Error
{
    "success": false,
    "error": {
        "message": "An unexpected error occurred",
        "type": "Exception",
        "code": 500
    },
    "meta": {
        "timestamp": "2024-12-13T10:30:00Z",
        "version": "v1"
    }
}
```

## 7.4 API Resources & Transformers

### Vehicle Resource

```php
// app/Modules/Fleet/Resources/VehicleResource.php
<?php

namespace App\Modules\Fleet\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'license_plate' => $this->license_plate,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'vin' => $this->vin,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'capacity_kg' => (float) $this->capacity_kg,
            'current_odometer' => $this->current_odometer,
            
            // Conditional relationships
            'vehicle_type' => $this->whenLoaded('vehicleType', function () {
                return new VehicleTypeResource($this->vehicleType);
            }),
            
            'driver' => $this->whenLoaded('driver', function () {
                return new DriverResource($this->driver);
            }),
            
            'current_location' => $this->when(
                $this->relationLoaded('latestLocation'),
                function () {
                    return new LocationResource($this->latestLocation);
                }
            ),
            
            // Maintenance info
            'maintenance' => [
                'last_date' => $this->last_maintenance_date?->toDateString(),
                'next_date' => $this->next_maintenance_date?->toDateString(),
                'is_due' => $this->isMaintenanceDue(),
            ],
            
            // Timestamps
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
```

### Delivery Resource with Nested Data

```php
// app/Modules/Delivery/Resources/DeliveryResource.php
<?php

namespace App/Modules/Delivery/Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'delivery_number' => $this->delivery_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'priority' => $this->priority,
            
            // Order information
            'order' => [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number,
                'total_amount' => (float) $this->order->total_amount,
            ],
            
            // Customer
            'customer' => $this->whenLoaded('order.customer', function () {
                return [
                    'id' => $this->order->customer->id,
                    'name' => $this->order->customer->name,
                    'phone' => $this->order->customer->phone,
                ];
            }),
            
            // Locations
            'pickup' => [
                'address' => $this->pickup_address,
                'coordinates' => [
                    'latitude' => $this->pickup_location->latitude,
                    'longitude' => $this->pickup_location->longitude,
                ],
                'contact' => [
                    'name' => $this->pickup_contact_name,
                    'phone' => $this->pickup_contact_phone,
                ],
            ],
            
            'delivery' => [
                'address' => $this->delivery_address,
                'coordinates' => [
                    'latitude' => $this->delivery_location->latitude,
                    'longitude' => $this->delivery_location->longitude,
                ],
                'contact' => [
                    'name' => $this->delivery_contact_name,
                    'phone' => $this->delivery_contact_phone,
                ],
            ],
            
            // Assignment
            'vehicle' => $this->when($this->vehicle_id, function () {
                return [
                    'id' => $this->vehicle->id,
                    'license_plate' => $this->vehicle->license_plate,
                ];
            }),
            
            'driver' => $this->when($this->driver_id, function () {
                return [
                    'id' => $this->driver->id,
                    'name' => $this->driver->name,
                    'phone' => $this->driver->phone,
                ];
            }),
            
            // Items
            'items' => DeliveryItemResource::collection(
                $this->whenLoaded('items')
            ),
            
            // Proofs
            'proofs' => DeliveryProofResource::collection(
                $this->whenLoaded('proofs')
            ),
            
            // Timing
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'estimated_delivery_time' => $this->estimated_delivery_time?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            
            // Special instructions
            'special_instructions' => $this->special_instructions,
            
            // Timestamps
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
```

## 7.5 Advanced Filtering & Querying

### Query Builder Implementation

```php
// app/Modules/Fleet/Http/Controllers/VehicleController.php
<?php

namespace App\Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Resources\VehicleResource;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = QueryBuilder::for(Vehicle::class)
            ->allowedFilters([
                // Exact filters
                'status',
                'vehicle_type_id',
                AllowedFilter::exact('driver_id'),
                
                // Partial filters
                AllowedFilter::partial('license_plate'),
                AllowedFilter::partial('make'),
                AllowedFilter::partial('model'),
                
                // Scope filters
                AllowedFilter::scope('available'),
                AllowedFilter::scope('maintenance_due'),
                
                // Custom callback filter
                AllowedFilter::callback('year_range', function ($query, $value) {
                    [$min, $max] = explode(',', $value);
                    $query->whereBetween('year', [$min, $max]);
                }),
            ])
            ->allowedSorts([
                'license_plate',
                'make',
                'model',
                'year',
                'current_odometer',
                'created_at',
                'updated_at',
            ])
            ->allowedIncludes([
                'vehicleType',
                'driver',
                'driver.profile',
                'latestLocation',
                'maintenanceRecords',
            ])
            ->defaultSort('-created_at')
            ->paginate()
            ->appends(request()->query());

        return VehicleResource::collection($vehicles);
    }
}
```

### Query Examples

```bash
# Basic filtering
GET /api/v1/vehicles?filter[status]=available

# Multiple filters
GET /api/v1/vehicles?filter[status]=available&filter[vehicle_type_id]=abc-123

# Partial match
GET /api/v1/vehicles?filter[license_plate]=ABC

# Range filter
GET /api/v1/vehicles?filter[year_range]=2020,2024

# Sorting
GET /api/v1/vehicles?sort=-created_at,license_plate

# Including relationships
GET /api/v1/vehicles?include=vehicleType,driver,latestLocation

# Pagination
GET /api/v1/vehicles?page=2&per_page=20

# Combining all
GET /api/v1/vehicles?filter[status]=available&sort=-created_at&include=driver&page=1&per_page=15
```

## 7.6 Authentication & Authorization

### Sanctum Token Authentication

```php
// app/Modules/User/Http/Controllers/AuthController.php
<?php

namespace App\Modules/User\Http\Controllers;

use App\Http\Controllers\Controller;
```