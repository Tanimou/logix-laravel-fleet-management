<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // First make the column nullable if it isn't already
        Schema::table('vehiclemaintenance', function (Blueprint $table) {
            $table->string('maintenance_file')->nullable()->change();
        });

        // Convert existing string data to JSON array
        DB::statement('ALTER TABLE vehiclemaintenance ALTER COLUMN maintenance_file TYPE json USING CASE 
            WHEN maintenance_file IS NULL THEN NULL
            WHEN maintenance_file = \'\' THEN \'[]\'::json
            ELSE json_build_array(maintenance_file)::json
        END');
    }

    public function down()
    {
        Schema::table('vehiclemaintenance', function (Blueprint $table) {
            $table->string('maintenance_file')->nullable()->change();
        });
    }
};