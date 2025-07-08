<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\OwnerTypeEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicleowner', function (Blueprint $table) {
            $table->string('owner_type')->default(OwnerTypeEnum::INDIVIDUAL->value);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicleowner', function (Blueprint $table) {
            $table->dropColumn('owner_type');
        });
    }
};
