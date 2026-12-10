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
        Schema::table('job_listings', function (Blueprint $table) {
            $table->boolean('is_india')->default(false)->after('location');
            $table->unsignedTinyInteger('rank_score')->default(0)->after('views');
            $table->index(['is_active', 'rank_score', 'posted_at'], 'job_listings_ranking_index');
            $table->index('is_india');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropIndex('job_listings_ranking_index');
            $table->dropIndex(['is_india']);
            $table->dropColumn(['is_india', 'rank_score']);
        });
    }
};
