# Carrier Service Integration

This document explains how to integrate a new carrier service into the system. The integration is divided into two main parts: the **Initiator** and the **Service Client**..

---

## Part 1: Initiator

### Purpose

The Initiator defines the basic configuration and behavior of a carrier service.

### Implementation Steps

1. **Create Carrier Directory**:

   - Add a new folder for your carrier in `app/Initiator` directory with the carrier name

2. **Create Service Initiator Class**:
   - Create a new file named `{CarrierName}ServiceInitiator.php` in the carrier directory
   - The class should extend `InitiatorAbstract` and implement `InitiatorInterface`

### Class Structure Example

```php
class CarrierServiceInitiator extends InitiatorAbstract implements InitiatorInterface
{
    // Required Constants
    public const RUN_ON_COUNTRY = 'SA';  // Country code where this carrier operates
    public const INIT = false;           // Whether to initialize this service automatically
    public const CARRIER_NAME = 'carrier'; // Carrier name (lowercase)
    public const SERVICE_SLUG = 'carrier_dom_dry_std_dlv'; // Unique service identifier

    // Required Methods
    public function getSlug(): string { /*...*/ }
    public function getName(): string { /*...*/ }
    public function getLabelAr(): string { /*...*/ }
    public function getLabelEn(): string { /*...*/ }
    public function getIsActive(): bool { /*...*/ }
    public function getServiceCategories(): array { /*...*/ }
    public function getHandlerClass(): string { /*...*/ }
    public function getServiceNotes(): ?ServiceNotes { /*...*/ }
    public function getPickupFromCustomers(): ServicePickupOpts { /*...*/ }
    public function getODAConfig(): ServiceODAOpts { /*...*/ }
    public function getStatusMappingObject(): array|null { /*...*/ }
    public function getIsDefault(): bool { /*...*/ }
    public function getServiceConfig(): array { /*...*/ }
}
```

## Key Configuration Elements

### Service Metadata

| Parameter        | Description                                   |
| ---------------- | --------------------------------------------- |
| `CARRIER_NAME`   | Unique identifier for the carrier (lowercase) |
| `SERVICE_SLUG`   | Unique identifier for the service slug        |
| `RUN_ON_COUNTRY` | Country code where this carrier operates      |

### Service Configuration

| Method                     | Description                                                                |
| -------------------------- | -------------------------------------------------------------------------- |
| `getServiceConfig()`       | Returns a structured array containing all carrier-specific configurations: |
| `getStatusMappingObject()` | Maps carrier-specific statuses to unified system statuses                  |

### Service Behavior

| Method                     | Description                                                               |
| -------------------------- | ------------------------------------------------------------------------- |
| `getPickupFromCustomers()` | Configures pickup options (availability, lead time, etc.)                 |
| `getODAConfig()`           | Configures Out of Delivery Area (ODA) behavior and special handling rules |

---

## Part 2: Service Client

## Overview

The Service Client handles all API communication with carrier systems, including:

- Shipment creation
- Pickup scheduling
- Shipment tracking
- Label generation

## Directory Structure

```bash
app/Integrations/
└── {carrier_name}/ # carrier name (e.g., 'Barq')
    ├── Requests/ # Request formatter classes
    │   └── ApiRequest.php # Main request formatter
    ├── Services/ # Core service handlers
    │   ├── CreateShipment.php # Shipment creation logic
    │   └── TrackShipment.php # Tracking logic
    ├── {CarrierName}ServiceClient.php # Client gateway
    └── {CarrierName}ServiceRequestFormatter.php # Request processor
```

---

## Core Components

### 1. Service Client (`{CarrierName}ServiceClient.php`)

The main gateway that orchestrates all carrier operations.

```php
class CarrierServiceClient extends ServiceClientAbstract implements CSrvClientInterface
{
    protected string $driver = 'carrier';
    protected array $config;  // Loaded from service configuration

    // Handler class mappings
    protected string $create_handler_class = CreateShipment::class;
    protected string $track_handler_class = TrackShipment::class;
    protected string $request_formatter_class = CarrierServiceRequestFormatter::class;

    // Field used for tracking reference
    public string $tracking_key = 'pickup_id';
}
```

### 2. Request Formatter (`{CarrierName}ServiceRequestFormatter.php`)

Transforms internal data into carrier-specific API format.

```php
class CarrierServiceRequestFormatter implements RequestInterface
{
    public function __construct(protected array $rawData,protected ?CarrierService $carrier_service = null) {}

    public function getRequestArray(): array{/*...*/ }
}
```

### 3. Create Shipment Handler:

    - Implements CreateShipmentInterface
    - Handles shipment creation and pickup requests

```php
class CreateShipment extends ShipmentManager implements CreateShipmentInterface
{
    public function createShipmentOnly(array $data, ...$params) { /*...*/ }
    public function createPickupOnly(array $data, ...$params): array { /*...*/ }
    public function createPickupWithShipment(array $data, ...$params) { /*...*/ }
}
```

### 4. Track Shipment Handler:

    - Implements TrackShipmentInterface
    - Handles shipment tracking requests

```php
class TrackShipment extends ShipmentManager implements TrackShipmentInterface
{
    public function trackShipment(string $awbNo, ...$params): TrackingResponseFormatter|array{ /*...*/ }
}
```

---

## Request Classes

Each request type should have its own class in the **Requests** directory, implementing **RequestInterface**:

```php

class ApiRequest implements RequestInterface
{
    public function getRequestArray(): array{ /*...*/ }
}
```

---

## Implementation Checklist

- [ ] **Create Initiator class**

  - Implement all required methods
  - Define constants (RUN_ON_COUNTRY, CARRIER_NAME, etc.)

- [ ] **Set up status mapping**

  - Map all carrier-specific statuses to system statuses
  - Include edge cases (failed deliveries, exceptions)

- [ ] **Configure service endpoints**

  - Add create_awb_url
  - Add tracking_url
  - Configure authentication if needed

- [ ] **Implement request formatter**

  - Transform internal data to carrier-specific format
  - Handle all required fields

- [ ] **Create shipment handler**

  - Implement createShipmentOnly()
  - Implement createPickupWithShipment()
  - Handle label generation

- [ ] **Implement tracking handler**

  - Parse carrier tracking responses
  - Map to unified tracking format

- [ ] **Add request classes**

  - Create necessary RequestInterface implementations
  - Cover all API endpoints

- [ ] **Test integration points**
  - End-to-end shipment flow
  - Error scenarios

---

## Testing Guidelines

### Functional Testing

- **Shipment scenarios**:

  - Domestic shipments
  - International shipments
  - COD vs prepaid
  - Multi-package shipments

- **Status mapping verification**:

  - Test each carrier status code
  - Verify correct system status mapping
  - Check edge cases (ABNORMAL SCAN, etc.)

- **Error handling**:

  - Simulate API failures
  - Test invalid input handling
  - Verify error messages are user-friendly

- **Label generation**:

  - Validate PDF generation
  - Check barcode readability
  - Verify required label elements

- **Tracking functionality**:
  - Test real-time tracking
  - Verify historical statuses
  - Check ODA (Out of Delivery Area) cases

## Troubleshooting

- Check logs in storage/logs for API errors
- Verify all configuration values are correct
- Ensure status mappings cover all possible carrier statuses
- Validate request/response formats match carrier specifications
