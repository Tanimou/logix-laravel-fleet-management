# Parking Zone Alerts Implementation

## Overview

Implementation of `NotifyVehiclesOutsideOfParkingZone` command to detect and alert when vehicles are operating outside their assigned parking zones.

## Command Details

- **Command:** `notify:vehicles-outside-parking-zone`
- **File:** `app/Console/Commands/NotifyVehiclesOutsideOfParkingZone.php`
- **Schedule:** Every 20 minutes (configured in `app/Console/Kernel.php`)

## Functionality

### Core Logic

1. **Company Processing**: Iterates through all companies with valid settings
2. **Parking Zone Validation**: Checks if parking zone alerts are enabled per company
3. **Vehicle Processing**: Processes vehicles matching the company's vehicle category
4. **Zone Assignment**: Finds parking zones assigned to each vehicle (many-to-many relationship)
5. **GPS Validation**: Gets latest GPS data for position verification
6. **Multi-Zone Geofencing**: Checks if vehicle is within ANY of its assigned parking zones
7. **Driver Assignment**: Identifies current driver for the day
8. **Alert Recording**: Records incident alerts in `IncidentAlert` model
9. **Notifications**: Sends alerts to users and admins

### Key Differences from Working Zone Implementation

- **Many-to-Many Relationship**: Vehicles can be assigned to multiple parking zones
- **Zone Tolerance**: Vehicle is considered compliant if it's within ANY assigned parking zone
- **Closest Zone Logic**: When outside all zones, identifies the closest zone for context
- **Enhanced Alert Details**: Includes information about all assigned zones and closest violation

### Geofencing Algorithm

- **Formula**: Haversine distance calculation for accurate GPS positioning
- **Validation**: Comprehensive validation of GPS coordinates and zone data
- **Multi-Zone Check**: Iterates through all assigned parking zones
- **Closest Zone Detection**: Finds nearest zone when vehicle is outside all assigned zones

### Key Features

- **Robust GPS Validation**: Validates coordinate ranges and data integrity
- **Multi-Zone Support**: Handles vehicles assigned to multiple parking zones
- **Driver Context**: Associates violations with assigned drivers
- **Incident Tracking**: Records all violations in `IncidentAlert` with detailed metadata
- **Duplicate Prevention**: Prevents spam notifications (30-minute cooldown)
- **Multi-User Notification**: Notifies both regular users and admin users
- **Detailed Logging**: Comprehensive logging for debugging and monitoring

## Database Models Used

- `CompanyAccount`: Company management
- `CompanyAccountSettings`: Company-specific configuration
- `Vehicle`: Vehicle information and assignment
- `ParkingZone`: Zone definitions with geofencing data (extends `Zone` model)
- `VehicleGpsData`: Real-time GPS positioning
- `DriverAssignment`: Driver-vehicle assignments
- `IncidentAlert`: Incident logging and tracking (with new `ALERT_PARKING_ZONE` constant)
- `User`: User management for notifications

## Configuration

### Company Settings

Parking zone alerts are controlled via company settings:

```json
{
  "incident_parameters": {
    "parking_violation": {
      "enabled": true
    }
  }
}
```

### Parking Zone Setup

- Zones must have valid `latitude`, `longitude`, and `radius` values
- Vehicles are assigned to zones via the `vehicle_zone` pivot table (many-to-many)
- Zone radius is in meters
- Vehicles can be assigned to multiple parking zones
- Uses `ParkingZone` model which extends `Zone` with type='parking' global scope

### Vehicle-Zone Relationship

```php
// ParkingZone model relationship
public function vehicles(): BelongsToMany
{
    return $this->belongsToMany(Vehicle::class, 'vehicle_zone', 'zone_id', 'vehicle_id');
}
```

## Notification System

- **Recipients**: Company users and admin users
- **Title**: "Véhicule en dehors de la zone de stationnement"
- **Category**: "Alerte zone de stationnement"
- **Type**: "alert"
- **Content**: Includes vehicle details, driver, closest zone information, and violation time

## Usage

### Manual Execution

```bash
php artisan notify:vehicles-outside-parking-zone
```

### Scheduled Execution

The command runs automatically every 20 minutes via Laravel scheduler.

### Testing

```bash
# Check command registration
php artisan list | grep parking

# Syntax validation
php -l app/Console/Commands/NotifyVehiclesOutsideOfParkingZone.php

# Test execution
php artisan notify:vehicles-outside-parking-zone
```

## Integration with Existing System

- **Pattern Consistency**: Follows the same structure as `NotifyVehiclesOutsideOfWorkingZone` command
- **Service Layer**: Uses `NotificationService` for consistent notification delivery
- **Audit Trail**: Leverages `IncidentAlert` for comprehensive incident tracking
- **Clean Architecture**: Maintains separation of concerns and business logic
- **Model Extension**: Uses `ParkingZone` which extends the base `Zone` model

## Error Handling

- **GPS Data Validation**: Skips vehicles with invalid or missing GPS data
- **Zone Validation**: Handles missing or invalid parking zone configurations
- **Driver Assignment**: Gracefully handles vehicles without assigned drivers
- **Notification Failures**: Logs and continues processing if individual notifications fail
- **Empty Zone Assignments**: Handles vehicles with no assigned parking zones

## Security & Performance

- **Data Validation**: Comprehensive validation of all input data
- **Efficient Queries**: Optimized database queries with proper relationships and eager loading
- **Memory Management**: Processes vehicles in batches per company
- **Multi-Zone Optimization**: Stops checking zones as soon as vehicle is found within one
- **Logging**: Detailed logging without exposing sensitive information

## Alert Details Structure

```json
{
  "vehicle_position": {
    "latitude": "GPS_LAT",
    "longitude": "GPS_LNG"
  },
  "closest_parking_zone_name": "Zone Name",
  "closest_parking_zone_center": {
    "latitude": "ZONE_LAT",
    "longitude": "ZONE_LNG"
  },
  "zone_radius": "RADIUS_IN_METERS",
  "distance_from_closest_zone": "DISTANCE_IN_METERS",
  "assigned_parking_zones": ["Zone1", "Zone2", "Zone3"],
  "gps_time": "GPS_TIMESTAMP",
  "location": "GPS_LOCATION_STRING"
}
```

## Related Files

- `app/Console/Commands/NotifyVehiclesOutsideOfWorkingZone.php` (working zone implementation)
- `app/Models/ParkingZone.php` (parking zone model)
- `app/Models/Zone.php` (base zone model)
- `app/Models/IncidentAlert.php` (incident logging with `ALERT_PARKING_ZONE`)
- `app/Services/NotificationService.php` (notification system)
- `app/Console/Kernel.php` (command scheduling)

## Future Enhancements

- Time-based parking zone enforcement (e.g., only during business hours)
- Priority-based zone selection (preferred vs. alternative parking zones)
- Integration with parking availability systems
- Historical reporting of parking violations
- Real-time dashboard alerts for immediate violations
- Customizable tolerance periods for different zone types
