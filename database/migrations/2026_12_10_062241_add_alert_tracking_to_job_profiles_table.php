<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Column checks let a MySQL run that stopped part-way (DDL is not transactional) be re-run.
     */
    public function up(): void
    {
        Schema::table('job_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('job_profiles', 'last_alerted_at')) {
                $table->timestamp('last_alerted_at')->nullable()->after('seconds_on_site');
            }
            if (! Schema::hasColumn('job_profiles', 'unsubscribed_at')) {
                $table->timestamp('unsubscribed_at')->nullable()->after('last_alerted_at');
            }
            if (! Schema::hasColumn('job_profiles', 'alerts_sent')) {
                $table->unsignedInteger('alerts_sent')->default(0)->after('unsubscribed_at');
            }
            $table->index(['alert_frequency', 'alerts_consent', 'unsubscribed_at'], 'job_profiles_alert_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_profiles', function (Blueprint $table) {
            $table->dropIndex('job_profiles_alert_lookup_index');
            $table->dropColumn(['last_alerted_at', 'unsubscribed_at', 'alerts_sent']);
        });
    }
};
