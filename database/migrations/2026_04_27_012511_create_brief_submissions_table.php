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
        Schema::create('brief_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('submission_id', 26)->unique();
            $table->string('business_name');
            $table->string('client_email');
            $table->string('industry')->nullable();
            $table->string('website_url')->nullable();
            $table->string('generation_mode', 32)->default('ai');
            $table->text('generation_note')->nullable();
            $table->json('intake_payload');
            $table->json('brief_payload');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brief_submissions');
    }
};
