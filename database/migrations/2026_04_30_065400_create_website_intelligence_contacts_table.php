<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_intelligence_contacts')) {
            return;
        }

        Schema::create('website_intelligence_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_intelligence_profile_id');
            $table->string('contact_type')->index();
            $table->string('contact_label')->nullable();
            $table->text('contact_value');
            $table->string('normalized_value')->nullable()->index();
            $table->string('source_url');
            $table->string('selector_path')->nullable();
            $table->unsignedTinyInteger('extraction_confidence')->default(0)->index();
            $table->timestamp('extracted_at')->nullable();
            $table->timestamps();

            $table->foreign('website_intelligence_profile_id', 'wi_contacts_profile_fk')
                ->references('id')
                ->on('website_intelligence_profiles')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_intelligence_contacts');
    }
};
