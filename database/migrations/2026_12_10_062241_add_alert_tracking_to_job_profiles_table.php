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
        Schema::table('job_profiles', function (Blueprint $table) {
            $table->timestamp('last_alerted_at')->nullable()->after('seconds_on_site');
            $table->timestamp('unsubscribed_at')->nullable()->after('last_alerted_at');
            $table->unsignedInteger('alerts_sent')->default(0)->after('unsubscribed_at');
            $table->index(['alert_frequency', 'alerts_consent', 'unsubscribed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_profiles', function (Blueprint $table) {
            $table->dropIndex(['alert_frequency', 'alerts_consent', 'unsubscribed_at']);
            $table->dropColumn(['last_alerted_at', 'unsubscribed_at', 'alerts_sent']);
        });
    }
};
