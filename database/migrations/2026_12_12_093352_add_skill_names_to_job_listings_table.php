<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep a job's skill names on the listing itself so Scout can search them alongside the title and company.
     */
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->text('skill_names')->nullable()->after('company');
        });

        DB::table('job_listings')->select('id')->chunkById(500, function ($jobs) {
            DB::table('job_listing_skill')
                ->join('skills', 'skills.id', '=', 'job_listing_skill.skill_id')
                ->whereIn('job_listing_skill.job_listing_id', $jobs->pluck('id'))
                ->orderBy('skills.name')
                ->get(['job_listing_skill.job_listing_id', 'skills.name'])
                ->groupBy('job_listing_id')
                ->each(fn ($rows, $jobListingId) => DB::table('job_listings')
                    ->where('id', $jobListingId)
                    ->update(['skill_names' => $rows->pluck('name')->implode(' ')]));
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropColumn('skill_names');
        });
    }
};
