# Working Zone Alerts Implementation

## Overview

Implementation of `NotifyVehiclesOutsideOfWorkingZone` command to detect and alert when vehicles are operating outside their assigned working zones.

## Command Details

- **Command:** `notify:vehicles-outside-zone`
- **File:** `app/Console/Commands/NotifyVehiclesOutsideOfWorkingZone.php`
- **Schedule:** Every 15 minutes (configured in `app/Console/Kernel.php`)

## Functionality

### Core Logic

1. **Company Processing**: Iterates through all companies with valid settings
2. **Working Zone Validation**: Checks if working zone alerts are enabled per company
3. **Vehicle Processing**: Processes vehicles matching the company's vehicle category
4. **Zone Assignment**: Finds working zones assigned to each vehicle
5. **GPS Validation**: Gets latest GPS data for position verification
6. **Geofencing**: Uses robust Haversine formula to calculate distance from zone center
7. **Driver Assignment**: Identifies current driver for the day
8. **Alert Recording**: Records incident alerts in `IncidentAlert` model
9. **Notifications**: Sends alerts to users and admins

### Geofencing Algorithm

- **Formula**: Haversine distance calculation for accurate GPS positioning
- **Validation**: Comprehensive validation of GPS coordinates and zone data
- **Tolerance**: Respects zone radius settings for boundary detection

### Key Features

- **Robust GPS Validation**: Validates coordinate ranges and data integrity
- **Driver Context**: Associates violations with assigned drivers
- **Incident Tracking**: Records all violations in `IncidentAlert` with detailed metadata
- **Duplicate Prevention**: Prevents spam notifications (30-minute cooldown)
- **Multi-User Notification**: Notifies both regular users and admin users
- **Detailed Logging**: Comprehensive logging for debugging and monitoring

## Database Models Used

- `CompanyAccount`: Company management
- `CompanyAccountSettings`: Company-specific configuration
- `Vehicle`: Vehicle information and assignment
- `WorkingZone`: Zone definitions with geofencing data
- `VehicleGpsData`: Real-time GPS positioning
- `DriverAssignment`: Driver-vehicle assignments
- `IncidentAlert`: Incident logging and tracking
- `User`: User management for notifications

## Configuration

### Company Settings

Working zone alerts are controlled via company settings:

```json
{
  "incident_parameters": {
    "working_zone": {
      "enabled": true
    }
  }
}
```

### Working Zone Setup

- Zones must have valid `latitude`, `longitude`, and `radius` values
- Vehicles are assigned to zones via the `vehicle_ids` JSON field
- Zone radius is in meters

## Notification System

- **Recipients**: Company users and admin users
- **Title**: "Véhicule en dehors de la zone de travail"
- **Category**: "Alerte zone de travail"
- **Type**: "alert"
- **Content**: Includes vehicle details, driver, zone information, and violation time

## Usage

### Manual Execution

```bash
php artisan notify:vehicles-outside-zone
```

### Scheduled Execution

The command runs automatically every 15 minutes via Laravel scheduler.

### Testing

```bash
# Check command registration
php artisan list | grep notify

# Syntax validation
php -l app/Console/Commands/NotifyVehiclesOutsideOfWorkingZone.php

# Test execution
php artisan notify:vehicles-outside-zone
```

## Integration with Existing System

- **Pattern Consistency**: Follows the same structure as `NotifySpeedLimit` command
- **Service Layer**: Uses `NotificationService` for consistent notification delivery
- **Audit Trail**: Leverages `IncidentAlert` for comprehensive incident tracking
- **Clean Architecture**: Maintains separation of concerns and business logic

## Error Handling

- **GPS Data Validation**: Skips vehicles with invalid or missing GPS data
- **Zone Validation**: Handles missing or invalid working zone configurations
- **Driver Assignment**: Gracefully handles vehicles without assigned drivers
- **Notification Failures**: Logs and continues processing if individual notifications fail

## Security & Performance

- **Data Validation**: Comprehensive validation of all input data
- **Efficient Queries**: Optimized database queries with proper relationships
- **Memory Management**: Processes vehicles in batches per company
- **Logging**: Detailed logging without exposing sensitive information

## Related Files

- `app/Console/Commands/NotifySpeedLimit.php` (reference implementation)
- `app/Models/IncidentAlert.php` (incident logging)
- `app/Services/NotificationService.php` (notification system)
- `app/Console/Kernel.php` (command scheduling)

## Future Enhancements

- Configurable tolerance zones for working zone boundaries
- Historical reporting of working zone violations
- Integration with driver performance metrics
- Real-time dashboard alerts for immediate violations
