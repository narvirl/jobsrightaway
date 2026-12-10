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
        Schema::create('job_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('job_listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('email')->index();
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->string('current_title')->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->string('desired_job_type', 20)->nullable();
            $table->string('work_mode_preference', 20)->nullable();
            $table->json('skills')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->text('summary')->nullable();
            $table->string('alert_frequency', 10)->default('weekly');
            $table->boolean('alerts_consent')->default(false);
            $table->unsignedSmallInteger('pages_viewed')->default(0);
            $table->unsignedInteger('seconds_on_site')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_profiles');
    }
};
