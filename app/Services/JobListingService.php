<?php

namespace App\Services;

use App\Models\Application;
use App\Matching\MatchService;
use App\Models\JobListing;
use App\Models\Jobseeker;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class JobListingService
{
    /**
     * Paginated jobs. For a seeker, each job carries `match_score` from the job_matches cache
     * (never a live AI call), and `sort=match` orders by it.
     */
    public function getJobListings(array $filters = [], ?Jobseeker $seeker = null)
    {
        $query = JobListing::with(['employer', 'tags'])->select('job_listings.*');

        if ($seeker && ($filters['saved'] ?? null) === '1') {
            $query->whereHas('bookmarkedBy', fn ($q) => $q->whereKey($seeker->id));
        } else {
            $query->open();
        }

        foreach (['work_mode', 'employment_type'] as $field) {
            if (is_string($filters[$field] ?? null) && filled($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (is_string($filters['location'] ?? null) && filled($filters['location'])) {
            $query->whereLike('location', "%{$filters['location']}%");
        }
        if (is_numeric($filters['salary'] ?? null)) {
            $query->where('salary', '>=', $filters['salary']);
        }
        if (is_numeric($filters['years'] ?? null)) {
            $query->where(fn ($q) => $q->whereNull('min_years_experience')->orWhere('min_years_experience', '<=', $filters['years']));
        }
        if ($seeker) {
            $query->withExists(['bookmarkedBy as saved' => fn ($q) => $q->whereKey($seeker->id)]);
            $query->leftJoin('job_matches', function ($join) use ($seeker) {
                $join->on('job_matches.job_listing_id', '=', 'job_listings.id')
                    ->where('job_matches.jobseeker_id', '=', $seeker->id);
            })->addSelect('job_matches.score as match_score');
        }

        if ($seeker && ($filters['sort'] ?? null) === 'match') {
            $query->orderByRaw('job_matches.score IS NULL')->orderByDesc('job_matches.score');
        }

        $query->latest('job_listings.created_at')->orderByDesc('job_listings.id');

        if (is_string($filters['tag'] ?? null) && filled($filters['tag'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('name', $filters['tag']);
            });
        }

        if (is_string($filters['q'] ?? null) && filled($filters['q'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereLike('job_listings.title', "%{$filters['q']}%")
                    ->orWhereLike('job_listings.description', "%{$filters['q']}%")
                    ->orWhereHas('employer', fn ($company) => $company->whereLike('name', "%{$filters['q']}%"))
                    ->orWhereHas('tags', fn ($tag) => $tag->whereLike('tags.name', "%{$filters['q']}%"));
            });
        }

        return $query->paginate(6)->withPath('/jobs')->appends(collect($filters)->only(['q', 'tag', 'sort', 'saved', 'salary', 'location', 'years', 'work_mode', 'employment_type'])->all());
    }

    public function getJobListing(JobListing $jobListing)
    {
        return $jobListing->load(['employer', 'tags']);
    }

    public function getJobDetails(JobListing $jobListing)
    {
        $job = $this->getJobListing($jobListing);
        $user = Auth::user();
        $isJobSeeker = optional($user->role)->name === "Job Seeker";
        $applicationStatus = $isJobSeeker && $user->jobseeker
            ? $user->jobseeker->applications()->whereBelongsTo($job, 'jobListing')->value('application_status')
            : null;

        return [
            'job' => $job,
            'isOwner' => Gate::allows('edit', $job),
            'isJobSeeker' => $isJobSeeker,
            'applicationStatus' => $applicationStatus,
            'match' => $isJobSeeker && $user->jobseeker ? $this->matchPayload($user->jobseeker, $job) : null,
            'resumeOptions' => $isJobSeeker ? $user->jobseeker?->resumeOptions() : null,
            'saved' => $isJobSeeker && $user->jobseeker && $job->bookmarkedBy()->whereKey($user->jobseeker->id)->exists(),
            'resumeOnFile' => $isJobSeeker && $user->jobseeker ? $this->resumeOnFile($user->jobseeker) : null,
        ];
    }

    /**
     * What the apply panel needs to know about the seeker's saved resume.
     */
    private function resumeOnFile(Jobseeker $seeker): ?array
    {
        $path = $seeker->resumePath();
        if (! $path) {
            return null;
        }

        $modified = PrivateUploads::lastModified($path);
        if ($modified === null) {
            return null;
        }

        return [
            'name' => $seeker->resume_filename ?: 'Resume.pdf',
            'updated_at' => date(DATE_ATOM, $modified),
            'skills' => array_slice($seeker->profileSkills(), 0, 6),
        ];
    }

    /**
     * The seeker's own match for this job: score + matched/missing from code, plus the cached
     * AI explanation if it is still valid. Never triggers an AI call.
     */
    public function matchPayload(Jobseeker $seeker, JobListing $job): array
    {
        $match = app(MatchService::class)->get($seeker, $job);

        return [
            'score' => $match->score,
            'matched' => $match->matched,
            'missing' => $match->missing,
            'explanation' => $match->hasFreshExplanation() ? $match->explanation : null,
            'hasProfile' => filled($seeker->profile),
        ];
    }

    public function getFilterTags()
    {
        return Tag::select('id', 'name')->whereHas('jobListings', fn ($q) => $q->open())->withCount(['jobListings' => fn ($q) => $q->open()])
            ->orderByRaw('LOWER(name)')->get();
    }

    public function getTags()
    {
        return Tag::orderByRaw('LOWER(name)')->get(['id', 'name']);
    }
}
