<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep a public apply-click total on each job (one cheap UPDATE per click instead of a COUNT per page view)
     * and a single-row counter for site visitors.
     */
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->unsignedInteger('apply_clicks')->default(0)->after('views');
        });

        DB::table('job_clicks')
            ->select('job_listing_id', DB::raw('count(*) as total'))
            ->groupBy('job_listing_id')
            ->orderBy('job_listing_id')
            ->get()
            ->each(fn ($row) => DB::table('job_listings')
                ->where('id', $row->job_listing_id)
                ->update(['apply_clicks' => $row->total]));

        Schema::create('site_counters', function (Blueprint $table) {
            $table->string('name', 50)->primary();
            $table->unsignedBigInteger('count')->default(0);
        });

        DB::table('site_counters')->insert(['name' => 'visitors', 'count' => 0]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_counters');

        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropColumn('apply_clicks');
        });
    }
};
