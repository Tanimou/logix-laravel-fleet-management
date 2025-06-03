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
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->text('company_account_id');
            $table->foreign('company_account_id')->references('id')->on('companyaccount')->onDelete('cascade');
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('type'); // 'parking' or 'working'
            $table->double('latitude', 10, 7);
            $table->double('longitude', 10, 7);
            $table->double('radius', 10, 2); // in meters
            $table->timestamps();
        });

        Schema::create('vehicle_zone', function (Blueprint $table) {
            $table->id();
            $table->text('vehicle_id');
            $table->foreign('vehicle_id')->references('id')->on('vehicle')->onDelete('cascade');
            $table->unsignedBigInteger('zone_id');
            $table->foreign('zone_id')->references('id')->on('zones')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_zone');
        Schema::dropIfExists('zones');
    }
};
