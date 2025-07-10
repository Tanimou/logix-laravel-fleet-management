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
        Schema::table('users', function (Blueprint $table) {
            $table->json('fcm_tokens')->nullable()->after('fcm_token');
        });
        
        // Migrate existing fcm_token values to the new fcm_tokens column
        \Illuminate\Support\Facades\DB::statement("UPDATE users SET fcm_tokens = json_build_array(fcm_token) WHERE fcm_token IS NOT NULL AND fcm_token != ''");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('fcm_tokens');
        });
    }
};
