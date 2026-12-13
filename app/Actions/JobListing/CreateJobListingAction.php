<?php

namespace App\Actions\JobListing;

use App\Jobs\RecomputeJobMatches;
use App\Models\JobListing;
use Illuminate\Support\Arr;

class CreateJobListingAction
{
    public function execute(array $data): JobListing
    {
        $jobListing = JobListing::create(Arr::except($data, 'tags'));

        if (isset($data['tags'])) {
            $jobListing->tags()->sync($data['tags']);
        }

        RecomputeJobMatches::dispatch($jobListing);

        return $jobListing;
    }
}
