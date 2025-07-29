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
        Schema::create('incident_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('driver_id'); // Changed from uuid to string to match driver table
            $table->string('vehicle_id'); // Changed from uuid to string to match vehicle table
            $table->string('company_account_id'); // Changed from uuid to string to match companyaccount table
            $table->string('alert_category', 50)->comment('Type of alert: speed_limit, maintenance, etc.');
            $table->integer('alert_count')->default(0)->comment('Number of alerts for this category');
            $table->date('alert_date')->comment('Date when the alert occurred');
            $table->json('alert_details')->nullable()->comment('Additional alert information');
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('driver_id')->references('id')->on('driver')->onDelete('cascade');
            $table->foreign('vehicle_id')->references('id')->on('vehicle')->onDelete('cascade');
            $table->foreign('company_account_id')->references('id')->on('companyaccount')->onDelete('cascade');

            // Indexes for better query performance
            $table->index(['driver_id', 'alert_category', 'alert_date']);
            $table->index(['vehicle_id', 'alert_category']);
            $table->index(['company_account_id', 'alert_category']);
            
            // Unique constraint to prevent duplicate entries for same driver, vehicle, category on same date
            $table->unique(['driver_id', 'vehicle_id', 'alert_category', 'alert_date'], 'unique_driver_vehicle_category_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_alerts');
    }
};
