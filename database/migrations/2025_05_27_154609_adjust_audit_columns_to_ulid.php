<?php
//
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('audits', function (Blueprint $table) {
            // Example for ULID; use 36 for UUID
            $table->char('auditable_id', 36)->change();
            $table->char('user_id', 36)->nullable()->change();
        });
    }
    

    /**
     * Reverse the migrations.
     */
};
