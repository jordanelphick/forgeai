<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->string('account_status', 32)->default('active')->after('stripe_customer_id');
            $table->unsignedSmallInteger('current_stage_month')->nullable()->after('account_status');
            $table->string('service_stage_label', 120)->nullable()->after('current_stage_month');
            $table->text('account_notes')->nullable()->after('service_stage_label');
        });
    }

    public function down(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->dropColumn([
                'account_status',
                'current_stage_month',
                'service_stage_label',
                'account_notes',
            ]);
        });
    }
};
