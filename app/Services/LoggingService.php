<?php

namespace App\Services;

use App\Models\ActionLogs;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Carbon\Carbon;

class LoggingService
{
    /**
     * Create a log entry for a user action.
     *
     * @param mixed $user The user performing the action (instance of User model)
     * @param string $action_type The type of action (e.g., 'creation', 'update', 'delete', 'view')
     * @param string $company_account_id The ID of the company account
     * @param string $description A description of the action
     * @param string|null $resource_id The ID of the affected resource
     * @param string|null $resource_type The type of the affected resource (e.g., 'fleet_contract', 'vehicle')
     * @param array|null $changes Details of the changes (e.g., fields modified before/after)
     * @return ActionLogs The created log entry
     */
    public static function logAction(
        $user,
        string $action_type,
        string $company_account_id,
        string $description,
        ?string $resource_id = null,
        ?string $resource_type = null,
        ?array $changes = null
    ): ActionLogs {
        // Create a new log entry
        $log_entry = ActionLogs::create([
            'user_id' => $user->id,
            'action_type' => $action_type,
            'company_account_id' => $company_account_id,
            'description' => $description,
            'resource_id' => $resource_id,
            'resource_type' => $resource_type,
            'changes' => $changes,
            'timestamp' => Carbon::now(),
        ]);

        return $log_entry;
    }

    /**
     * Log changes made to a model
     * 
     * @param mixed $user The user performing the action
     * @param string $action_type The type of action (e.g., 'creation', 'update')
     * @param mixed $model The model being modified
     * @param array|null $before The state of the model before changes (null for creation)
     * @param array|null $after The state of the model after changes
     * @param string|null $description Custom description, or null to generate one automatically
     * @return ActionLogs The created log entry
     */
    public static function logModelChanges(
        $user,
        string $action_type,
        $model,
        ?array $before = null,
        ?array $after = null,
        ?string $description = null
    ): ActionLogs {
        // Generate description if not provided
        if (!$description) {
            $modelName = class_basename($model);
            $modelIdentifier = $model->title ?? $model->name ?? $model->id;
            
            if ($action_type === 'Creation') {
                $description = "L'utilisateur {$user->full_name} a créé {$modelName} {$modelIdentifier}";
            } else {
                $description = "L'utilisateur {$user->full_name} a modifié {$modelName} {$modelIdentifier}";
            }
        }

        // Create changes array
        $changes = null;
        if ($action_type === 'update' && $before && $after) {
            $changes = [
                'before' => $before,
                'after' => $after,
            ];
        } elseif ($action_type === 'Creation' && $after) {
            $changes = [
                'before' => null,
                'after' => $after,
            ];
        }

        // Get model type
        $resource_type = self::getResourceTypeFromModel($model);

        // Log the action
        return self::logAction(
            $user,
            $action_type,
            $user->company_account_id,
            $description,
            $model->id,
            $resource_type,
            $changes
        );
    }

    /**
     * Map model class names to resource types
     *
     * @param mixed $model The model to get the resource type for
     * @return string The resource type
     */
    private static function getResourceTypeFromModel($model): string
    {
        $modelClass = get_class($model);
        
        $resourceTypeMap = [
            'App\Models\VehicleContract' => 'fleet_contract',
            'App\Models\Vehicle' => 'vehicle',
            // Add more mappings as needed
        ];

        return $resourceTypeMap[$modelClass] ?? strtolower(class_basename($model));
    }
}