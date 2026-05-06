<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_workflow_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_customer_id')->constrained('billing_customers')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('owner_name', 120)->nullable();
            $table->unsignedSmallInteger('stage_month')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('sla_status', 32)->default('on_track');
            $table->date('due_date')->nullable();
            $table->boolean('is_milestone')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_workflow_items');
    }
};
