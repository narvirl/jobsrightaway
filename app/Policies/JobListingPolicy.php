<?php

namespace App\Policies;

use App\Models\JobListing;
use App\Models\User;

class JobListingPolicy
{
    /**
     * Employers manage only the jobs they posted themselves; scraped jobs have no owner.
     */
    public function update(User $user, JobListing $jobListing): bool
    {
        return $jobListing->user_id !== null && $jobListing->user_id === $user->id;
    }
}
