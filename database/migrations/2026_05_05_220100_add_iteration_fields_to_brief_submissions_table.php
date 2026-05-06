<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->json('iteration_payload')->nullable()->after('preview_generated_at');
            $table->timestamp('iteration_generated_at')->nullable()->after('iteration_payload');
        });
    }

    public function down(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->dropColumn(['iteration_payload', 'iteration_generated_at']);
        });
    }
};
