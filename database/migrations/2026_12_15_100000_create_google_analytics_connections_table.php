<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Google account an admin signed in with to let the Analytics page read GA4 reports.
     * The refresh token is stored encrypted with APP_KEY.
     */
    public function up(): void
    {
        Schema::create('google_analytics_connections', function (Blueprint $table) {
            $table->id();
            $table->string('google_email')->nullable();
            $table->text('refresh_token');
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_analytics_connections');
    }
};
