<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
//
return new class extends Migration
{
    public function up()
    {
        // Most comprehensive approach for PostgreSQL
        // This handles possible errors with the USING clause
        
        // 1. First try to find out what the current column type is
        $columnType = DB::select("
            SELECT data_type 
            FROM information_schema.columns 
            WHERE table_name = 'audits' 
            AND column_name = 'auditable_id'
        ");
        
        // If column exists and is not already varchar
        if (!empty($columnType) && $columnType[0]->data_type !== 'character varying') {
            // 2. Add a new temporary column as VARCHAR
            if (!Schema::hasColumn('audits', 'auditable_id_new')) {
                Schema::table('audits', function ($table) {
                    $table->string('auditable_id_new', 36)->nullable();
                });
            }
            
            // 3. Copy data safely converting to string
            DB::statement("
                UPDATE audits 
                SET auditable_id_new = auditable_id::text 
                WHERE auditable_id IS NOT NULL
            ");
            
            // 4. Drop the old column
            Schema::table('audits', function ($table) {
                $table->dropColumn('auditable_id');
            });
            
            // 5. Rename the new column to the original name
            Schema::table('audits', function ($table) {
                $table->renameColumn('auditable_id_new', 'auditable_id');
            });
            
            // 6. Add any indexes or foreign keys that may have been lost
            // (if there were any)
        }
        
        // Make sure we also check auditable_type
        $typeColumnType = DB::select("
            SELECT data_type, character_maximum_length 
            FROM information_schema.columns 
            WHERE table_name = 'audits' 
            AND column_name = 'auditable_type'
        ");
        
        // Ensure auditable_type is a string with enough length
        if (!empty($typeColumnType) && 
            ($typeColumnType[0]->data_type !== 'character varying' || 
            $typeColumnType[0]->character_maximum_length < 255)) {
            
            Schema::table('audits', function ($table) {
                $table->string('auditable_type', 255)->change();
            });
        }
    }

    public function down()
    {
        // Intentionally left empty - don't revert this as it could cause data loss
    }
};
