<?php

namespace App\Actions\Tag;

use App\Jobs\RecomputeJobMatches;
use App\Models\JobListing;
use App\Models\Tag;

class DeleteTagsAction
{
    public function execute(array $tagIds): void
    {
        $jobs = JobListing::whereHas('tags', fn ($query) => $query->whereKey($tagIds))->get();
        Tag::destroy($tagIds);

        foreach ($jobs as $job) {
            RecomputeJobMatches::dispatch($job);
        }
    }
}
