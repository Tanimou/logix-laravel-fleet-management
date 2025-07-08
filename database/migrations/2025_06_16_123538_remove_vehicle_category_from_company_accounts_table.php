<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companyaccount', function (Blueprint $table) {
            if (Schema::hasColumn('companyaccount', 'vehicle_category')) {
                $table->dropColumn('vehicle_category');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companyaccount', function (Blueprint $table) {
            $table->string('vehicle_category')->nullable()->after('account_number'); // Or original position
        });
    }
};
