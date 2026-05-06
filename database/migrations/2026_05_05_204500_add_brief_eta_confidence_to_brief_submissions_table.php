<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->string('brief_eta_confidence', 12)->nullable()->after('brief_eta_seconds_remaining');
        });
    }

    public function down(): void
    {
        Schema::table('brief_submissions', function (Blueprint $table) {
            $table->dropColumn(['brief_eta_confidence']);
        });
    }
};
