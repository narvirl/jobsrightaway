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
        Schema::create('job_listings', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 40)->unique();
            $table->string('source', 50)->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('company')->index();
            $table->string('location')->nullable()->index();
            $table->string('work_mode', 20)->index();
            $table->string('job_type', 20)->index();
            $table->string('experience_level', 20)->index();
            $table->string('category', 40)->index();
            $table->string('salary')->nullable();
            $table->string('experience')->nullable();
            $table->longText('description')->nullable();
            $table->text('apply_url');
            $table->date('posted_at')->nullable()->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_listings');
    }
};
