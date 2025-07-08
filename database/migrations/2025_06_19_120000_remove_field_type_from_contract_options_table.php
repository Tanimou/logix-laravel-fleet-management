<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('contractoptions', function (Blueprint $table) {
            $table->dropColumn('field_type');
        });
    }

    public function down()
    {
        Schema::table('contractoptions', function (Blueprint $table) {
            $table->string('field_type')->nullable();
        });
    }
};
