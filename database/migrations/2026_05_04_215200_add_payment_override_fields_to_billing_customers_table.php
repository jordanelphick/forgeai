<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->boolean('payment_override_enabled')->default(false)->after('account_notes');
            $table->text('payment_override_reason')->nullable()->after('payment_override_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->dropColumn([
                'payment_override_enabled',
                'payment_override_reason',
            ]);
        });
    }
};
