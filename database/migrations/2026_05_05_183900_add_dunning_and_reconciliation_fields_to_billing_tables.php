<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->string('dunning_status', 32)->default('clear')->after('payment_override_reason');
            $table->unsignedInteger('dunning_attempt_count')->default(0)->after('dunning_status');
            $table->timestamp('payment_failed_at')->nullable()->after('dunning_attempt_count');
            $table->timestamp('last_payment_at')->nullable()->after('payment_failed_at');
            $table->timestamp('grace_period_ends_at')->nullable()->after('last_payment_at');
            $table->text('reconciliation_notes')->nullable()->after('grace_period_ends_at');
        });

        Schema::table('billing_invoices', function (Blueprint $table): void {
            $table->string('reconciliation_status', 32)->default('open')->after('paid_at');
            $table->text('reconciliation_notes')->nullable()->after('reconciliation_status');
            $table->timestamp('reconciled_at')->nullable()->after('reconciliation_notes');
        });
    }

    public function down(): void
    {
        Schema::table('billing_invoices', function (Blueprint $table): void {
            $table->dropColumn([
                'reconciliation_status',
                'reconciliation_notes',
                'reconciled_at',
            ]);
        });

        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->dropColumn([
                'dunning_status',
                'dunning_attempt_count',
                'payment_failed_at',
                'last_payment_at',
                'grace_period_ends_at',
                'reconciliation_notes',
            ]);
        });
    }
};
