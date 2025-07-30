# Working Hours & Driver Attendance Monitoring

## Overview

Implementation of two new commands to monitor driver attendance and working hours compliance:

1. **NotifyWorkingHoursViolations**: Detects drivers working outside scheduled hours
2. **NotifyAbsentDrivers**: Identifies drivers who haven't worked or started late

## Command Details

### NotifyWorkingHoursViolations

- **Command:** `notify:working-hours-violations`
- **File:** `app/Console/Commands/NotifyWorkingHoursViolations.php`
- **Schedule:** Every 30 minutes
- **Purpose:** Monitor real-time working hours compliance

### NotifyAbsentDrivers

- **Command:** `notify:absent-drivers`
- **File:** `app/Console/Commands/NotifyAbsentDrivers.php`
- **Schedule:** Daily at 11:00 AM
- **Purpose:** Check daily attendance and punctuality

## Functionality

### Working Hours Violations Detection

1. **After-Hours Operation**: Detects vehicles being driven after scheduled end time
2. **Real-Time Monitoring**: Checks GPS data for active vehicles (speed > 0)
3. **Driver Association**: Links violations to currently assigned drivers
4. **Location Context**: Records GPS position and vehicle details

### Absence & Late Start Detection

1. **No Assignment**: Drivers with no vehicle assignment for today
2. **No Activity**: Drivers assigned but no GPS movement detected
3. **Late Start**: Drivers who started after scheduled time + tolerance
4. **Grace Periods**: 2-hour grace for absence, 30-minute tolerance for late start

## Alert Categories

New incident alert constants added to `IncidentAlert` model:

- `ALERT_AFTER_HOURS`: Working after scheduled end time
- `ALERT_LATE_START`: Starting work late
- `ALERT_ABSENT_DRIVER`: Not working when scheduled

## Configuration

### Company Settings

Controlled via company settings in `incident_parameters`:

```json
{
  "incident_parameters": {
    "working_hours_violation": {
      "enabled": true,
      "tolerance_count": 3
    },
    "absent_driver": {
      "enabled": true, 
      "tolerance_count": 1
    }
  },
  "working_hours": {
    "start_time": "08:00",
    "end_time": "17:00"
  }
}
```

### Incident Parameters UI

Enhanced `IncidentParameterResource` with new settings:

1. **Working Hours Violations**
   - Tolerance count configuration
   - Enable/disable toggle
   - Real-time monitoring settings

2. **Absent Driver Alerts**
   - Absence tolerance settings
   - Grace period configuration
   - Late start thresholds

3. **Parking Zone Violations**
   - Multi-zone compliance monitoring
   - Tolerance count settings

## Technical Implementation

### Working Hours Logic

```php
// After-hours check
$currentTime = Carbon::now()->format('H:i');
$endTimeCarbon = Carbon::createFromFormat('H:i', $endTime);
$currentTimeCarbon = Carbon::createFromFormat('H:i', $currentTime);

if ($currentTimeCarbon->greaterThan($endTimeCarbon)) {
    // Record violation
}
```

### Absence Detection Logic

```php
// Check for GPS activity today
$todayGpsData = VehicleGpsData::where('vehicle', $vehicle->id)
    ->whereDate('gps_time', $today)
    ->get();

if ($todayGpsData->isEmpty()) {
    // Driver might be absent
}
```

### Grace Period Implementation

- **Absence Grace**: 2 hours after scheduled start time
- **Late Start Tolerance**: 30 minutes after scheduled start
- **Activity Detection**: Requires GPS movement (speed > 0)

## Notification System

### Message Templates

- **After-Hours**: "Alerte Horaires de Travail: Le véhicule {vehicle} conduit par {driver} est en activité après les heures de travail..."
- **Late Start**: "Alerte Horaires de Travail: Le conducteur {driver} a commencé en retard..."
- **Absent**: "Alerte Absence: Le conducteur {driver} n'a pas d'affectation/activité..."

### Notification Categories

- **Working Hours**: "Alerte horaires de travail"
- **Absence**: "Alerte absence conducteur"

### Spam Prevention

- **Working Hours**: 30-minute cooldown between notifications
- **Absence**: 6-hour cooldown to avoid spam for absent drivers

## Database Models Used

- `CompanyAccount`: Company management
- `CompanyAccountSettings`: Working hours and incident parameters
- `Driver`: Driver information and relationships
- `Vehicle`: Vehicle assignments and GPS data
- `VehicleGpsData`: Real-time location and activity
- `DriverAssignment`: Driver-vehicle assignments with dates
- `IncidentAlert`: Violation tracking and counting
- `User`: Notification recipients

## Alert Details Structure

### After-Hours Violation

```json
{
  "violation_type": "after_hours",
  "current_time": "18:30",
  "scheduled_end_time": "17:00",
  "vehicle_position": {"latitude": "...", "longitude": "..."},
  "vehicle_speed": 45,
  "gps_time": "2025-07-30T18:30:00Z",
  "location": "Address string"
}
```

### Late Start Violation

```json
{
  "violation_type": "late_start",
  "actual_start_time": "09:15",
  "scheduled_start_time": "08:00",
  "minutes_late": 75,
  "assignment_date": "2025-07-30",
  "vehicle_position": {"latitude": "...", "longitude": "..."}
}
```

### Absent Driver

```json
{
  "violation_type": "absent_no_assignment",
  "date": "2025-07-30",
  "scheduled_start_time": "08:00",
  "scheduled_end_time": "17:00",
  "current_time": "10:30",
  "grace_period_end": "10:00"
}
```

## Usage

### Manual Execution

```bash
# Check working hours violations
php artisan notify:working-hours-violations

# Check absent drivers
php artisan notify:absent-drivers
```

### Scheduled Execution

- **Working Hours**: Every 30 minutes (real-time monitoring)
- **Absent Drivers**: Daily at 11:00 AM (after grace period)

### Testing

```bash
# Syntax validation
php -l app/Console/Commands/NotifyWorkingHoursViolations.php
php -l app/Console/Commands/NotifyAbsentDrivers.php

# Command help
php artisan notify:working-hours-violations --help
php artisan notify:absent-drivers --help
```

## Integration with Existing System

- **Consistent Pattern**: Follows same structure as other notification commands
- **Service Integration**: Uses `NotificationService` and `IncidentAlert`
- **UI Management**: Enhanced `IncidentParameterResource` for configuration
- **Performance Tracking**: Integrates with existing driver performance metrics

## Error Handling

- **Missing Settings**: Gracefully handles companies without configuration
- **GPS Data Validation**: Skips vehicles with invalid or missing GPS data
- **Assignment Validation**: Handles drivers without vehicle assignments
- **Time Zone Handling**: Uses company-specific time zones for accuracy

## Performance Considerations

- **Efficient Queries**: Optimized database queries with proper indexing
- **Memory Management**: Processes data in company batches
- **Grace Periods**: Reduces false positives and unnecessary alerts
- **Spam Prevention**: Prevents notification flooding with cooldown periods

## Future Enhancements

- **Overtime Calculations**: Track total overtime hours per driver
- **Shift Pattern Support**: Support for complex shift patterns
- **Break Time Monitoring**: Track compliance with mandatory break periods
- **Holiday Integration**: Respect company holidays and special schedules
- **Mobile App Integration**: Push notifications to driver mobile apps
