<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alerts start once the address is confirmed. People already receiving them count as confirmed.
     */
    public function up(): void
    {
        Schema::table('job_profiles', function (Blueprint $table) {
            $table->timestamp('email_confirmed_at')->nullable()->after('email');
            $table->timestamp('confirmation_sent_at')->nullable()->index()->after('email_confirmed_at');
        });

        DB::table('job_profiles')->where('alerts_consent', true)->update(['email_confirmed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('job_profiles', function (Blueprint $table) {
            $table->dropIndex(['confirmation_sent_at']);
            $table->dropColumn(['email_confirmed_at', 'confirmation_sent_at']);
        });
    }
};
