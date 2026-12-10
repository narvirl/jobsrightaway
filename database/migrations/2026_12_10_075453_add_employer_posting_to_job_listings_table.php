<?php

use App\Models\User;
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
        Schema::table('job_listings', function (Blueprint $table) {
            $table->foreignIdFor(User::class)->nullable()->after('source')->constrained()->nullOnDelete();
            $table->string('review_status', 20)->nullable()->after('is_active')->index();
            $table->string('review_note', 500)->nullable()->after('review_status');
            $table->string('company_website', 255)->nullable()->after('company');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropConstrainedForeignIdFor(User::class);
            $table->dropIndex(['review_status']);
            $table->dropColumn(['review_status', 'review_note', 'company_website']);
        });
    }
};
