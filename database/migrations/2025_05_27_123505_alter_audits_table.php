<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        try {
            // First approach - ALTER COLUMN directly
            DB::statement('ALTER TABLE audits ALTER COLUMN auditable_id TYPE VARCHAR(36) USING auditable_id::text');
        } catch (\Exception $e) {
            // Alternative approach - recreate the column
            Schema::table('audits', function ($table) {
                // First make sure the column exists
                if (Schema::hasColumn('audits', 'auditable_id')) {
                    // Option 1: Try modifying it through Schema builder
                    $table->string('auditable_id', 36)->change();
                } else {
                    // Column doesn't exist, create it
                    $table->string('auditable_id', 36)->nullable();
                }
            });
        }
        
        // Make sure the auditable_type column is also ready for string values
        if (Schema::hasColumn('audits', 'auditable_type')) {
            Schema::table('audits', function ($table) {
                $table->string('auditable_type', 255)->change();
            });
        }
    }

    public function down()
    {
        // Revert to previous type (bigint)
        try {
            DB::statement('ALTER TABLE audits ALTER COLUMN auditable_id TYPE bigint USING (auditable_id::bigint)');
        } catch (\Exception $e) {
            // If conversion fails, leave it as string
            // This is safer than potentially losing data
        }
    }
};
