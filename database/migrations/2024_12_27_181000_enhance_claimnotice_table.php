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
        Schema::table('claimnotice', function (Blueprint $table) {
            // Add status field for incident resolution tracking
            $table->string('status')->default('open')->after('comment');
            
            // Add incident type field (from incident_types.txt)
            $table->string('incident_type')->nullable()->after('status');
            
            // Add resolution tracking fields
            $table->text('resolution_details')->nullable()->after('incident_type');
            $table->timestamp('resolved_at')->nullable()->after('resolution_details');
            $table->string('resolved_by')->nullable()->after('resolved_at');
            
            // Add priority field
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium')->after('resolved_by');
            
            // Add cost tracking
            $table->decimal('estimated_cost', 12, 2)->nullable()->after('priority');
            $table->decimal('actual_cost', 12, 2)->nullable()->after('estimated_cost');
            
            // Add insurance reference
            $table->string('insurance_reference')->nullable()->after('actual_cost');
            
            // Add company account ID for better filtering
            $table->string('company_account_id')->nullable()->after('insurance_reference');
            
            // Add indexes for performance
            $table->index('status');
            $table->index('incident_type');
            $table->index('priority');
            $table->index('company_account_id');
            $table->index(['status', 'company_account_id']);
            $table->index(['incident_type', 'company_account_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('claimnotice', function (Blueprint $table) {
            $table->dropIndex(['claimnotice_status_index']);
            $table->dropIndex(['claimnotice_incident_type_index']);
            $table->dropIndex(['claimnotice_priority_index']);
            $table->dropIndex(['claimnotice_company_account_id_index']);
            $table->dropIndex(['claimnotice_status_company_account_id_index']);
            $table->dropIndex(['claimnotice_incident_type_company_account_id_index']);
            
            $table->dropColumn([
                'status',
                'incident_type',
                'resolution_details',
                'resolved_at',
                'resolved_by',
                'priority',
                'estimated_cost',
                'actual_cost',
                'insurance_reference',
                'company_account_id'
            ]);
        });
    }
};
