<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_intelligence_profiles', function (Blueprint $table) {
            $table->json('brand_voice_traits')->nullable()->after('coverage_summary');
            $table->json('messaging_pillars')->nullable()->after('brand_voice_traits');
            $table->json('taglines')->nullable()->after('messaging_pillars');
            $table->json('value_props')->nullable()->after('taglines');
            $table->json('usp_statements')->nullable()->after('value_props');
            $table->json('design_system_profile')->nullable()->after('usp_statements');
            $table->json('content_architecture_profile')->nullable()->after('design_system_profile');
            $table->json('change_tracking_summary')->nullable()->after('content_architecture_profile');
            $table->string('profile_contract_version', 20)->default('v1')->after('change_tracking_summary');
        });
    }

    public function down(): void
    {
        Schema::table('website_intelligence_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'brand_voice_traits',
                'messaging_pillars',
                'taglines',
                'value_props',
                'usp_statements',
                'design_system_profile',
                'content_architecture_profile',
                'change_tracking_summary',
                'profile_contract_version',
            ]);
        });
    }
};
