<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\IncidentAlert;

class ClearIncidentAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'incident-alerts:clear {--force : Force deletion without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear all incident alerts from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = IncidentAlert::count();
        
        if ($count === 0) {
            $this->info('No incident alerts found to clear.');
            return 0;
        }

        if (!$this->option('force')) {
            if (!$this->confirm("This will delete all {$count} incident alerts. Are you sure?")) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        IncidentAlert::truncate();
        
        $this->info("Successfully cleared {$count} incident alerts!");
        
        return 0;
    }
}
