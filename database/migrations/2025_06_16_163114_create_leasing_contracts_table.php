<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\ContractTypeEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leasingcontracts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('contract_type')->default(ContractTypeEnum::LEASING->value);
            $table->foreignUlid('vehicle_id')->constrained('vehicle');
            $table->foreignUlid('vehicle_owner_id')->constrained('vehicleowner');
            $table->foreignUlid('company_id')->constrained('company');
            $table->jsonb('options')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leasingcontracts');
    }
};
