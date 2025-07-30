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
        Schema::table('incident_alerts', function (Blueprint $table) {
            // Add indexes for better performance on common queries
            $table->index(['company_account_id', 'alert_date'], 'incident_alerts_company_date_idx');
            $table->index(['driver_id', 'alert_date'], 'incident_alerts_driver_date_idx');
            $table->index(['alert_category', 'alert_date'], 'incident_alerts_category_date_idx');
            $table->index(['driver_id', 'alert_category', 'alert_date'], 'incident_alerts_driver_category_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incident_alerts', function (Blueprint $table) {
            $table->dropIndex('incident_alerts_company_date_idx');
            $table->dropIndex('incident_alerts_driver_date_idx');
            $table->dropIndex('incident_alerts_category_date_idx');
            $table->dropIndex('incident_alerts_driver_category_date_idx');
        });
    }
};
