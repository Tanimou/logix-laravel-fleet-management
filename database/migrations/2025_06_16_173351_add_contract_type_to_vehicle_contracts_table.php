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
        Schema::table('vehiclecontract', function (Blueprint $table) {
            $table->string('contract_type')->default(ContractTypeEnum::MANAGEMENT->value)->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehiclecontract', function (Blueprint $table) {
            $table->dropColumn('contract_type');
        });
    }
};
