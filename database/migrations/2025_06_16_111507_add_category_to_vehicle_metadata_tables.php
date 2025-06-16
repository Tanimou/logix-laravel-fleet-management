<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\VehicleCategoryEnum;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicletype', function (Blueprint $table) {
            $table->string('category')->nullable()->after('description');
        });

        Schema::table('vehiclebrand', function (Blueprint $table) {
            $table->string('category')->nullable()->after('type_id');
        });

        Schema::table('vehiclemodel', function (Blueprint $table) {
            $table->string('category')->nullable()->after('type_id');
        });

        // Backfill existing data - assuming all existing data is VTC
        // Adjust if you have a more specific way to identify VTCs
        if (Schema::hasTable('vehicletype')) {
            DB::table('vehicletype')->whereNull('category')->update(['category' => VehicleCategoryEnum::VTC->value]);
        }
        if (Schema::hasTable('vehiclebrand')) {
            DB::table('vehiclebrand')->whereNull('category')->update(['category' => VehicleCategoryEnum::VTC->value]);
        }
        if (Schema::hasTable('vehiclemodel')) {
            DB::table('vehiclemodel')->whereNull('category')->update(['category' => VehicleCategoryEnum::VTC->value]);
        }

        // Now make the columns non-nullable if desired, after backfilling
        Schema::table('vehicletype', function (Blueprint $table) {
            $table->string('category')->nullable(false)->change();
        });

        Schema::table('vehiclebrand', function (Blueprint $table) {
            $table->string('category')->nullable(false)->change();
        });

        Schema::table('vehiclemodel', function (Blueprint $table) {
            $table->string('category')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicletype', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        Schema::table('vehiclebrand', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        Schema::table('vehiclemodel', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
