<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->string('payment_override_status', 32)->default('not_requested')->after('payment_override_reason');
            $table->foreignId('payment_override_requested_by_user_id')->nullable()->after('payment_override_status')->constrained('users')->nullOnDelete();
            $table->timestamp('payment_override_requested_at')->nullable()->after('payment_override_requested_by_user_id');
            $table->foreignId('payment_override_approved_by_user_id')->nullable()->after('payment_override_requested_at')->constrained('users')->nullOnDelete();
            $table->timestamp('payment_override_approved_at')->nullable()->after('payment_override_approved_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_override_requested_by_user_id');
            $table->dropConstrainedForeignId('payment_override_approved_by_user_id');
            $table->dropColumn([
                'payment_override_status',
                'payment_override_requested_at',
                'payment_override_approved_at',
            ]);
        });
    }
};
