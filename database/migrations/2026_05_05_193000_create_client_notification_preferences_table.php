<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_customer_id')->unique()->constrained('billing_customers')->cascadeOnDelete();
            $table->boolean('email_enabled')->default(true);
            $table->boolean('onboarding_enabled')->default(true);
            $table->boolean('monthly_kickoff_enabled')->default(true);
            $table->boolean('milestone_enabled')->default(true);
            $table->boolean('payment_risk_enabled')->default(true);
            $table->boolean('closure_enabled')->default(true);
            $table->string('preferred_channel', 32)->default('email');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_notification_preferences');
    }
};
