<?php

namespace App\Actions\JobApplication;

use App\Actions\Resume\UploadResumeAction;
use App\Events\JobApplied;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use App\Services\PrivateUploads;
use Illuminate\Support\Str;
use Throwable;

class ApplyForJobAction
{
    public function __construct(private readonly UploadResumeAction $resumes)
    {
    }

    /**
     * @return array{success?: string, error?: string}
     *
     * @throws \App\Resume\ResumeException  the uploaded PDF has no readable text
     */
    public function execute(User $user, JobListing $jobListing, ?UploadedFile $resume, ?string $coverLetter, ?int $versionId = null): array
    {
        if (! $jobListing->is_open) {
            return ['error' => 'This job is no longer accepting applications.'];
        }
        $seeker = $user->jobseeker;
        $version = $versionId ? $seeker->versions()->findOrFail($versionId) : null;

        $application = Application::where('jobListing_id', $jobListing->id)
            ->where('jobSeeker_id', $seeker->id)
            ->first();

        if ($application && $application->application_status !== Application::STATUS_REJECTED) {
            return ['error' => 'You have already applied for this job.'];
        }

        if ($resume) {
            $this->resumes->storeForApplication($seeker, $resume);
        }

        $resubmitted = $application !== null;

        $application ??= new Application([
            'jobListing_id' => $jobListing->id,
            'jobSeeker_id' => $seeker->id,
        ]);
        $application->fill([
            'resume_text' => (string) ($version?->content ?? $seeker->resume_text),
            'cover_letter' => trim((string) $coverLetter),
        ]);

        // Stage a new file before changing the application or its status history.
        $previous = $application->resume_path;
        $snapshot = 'applications/'.Str::uuid().'.pdf';
        PrivateUploads::copyResume($version?->path ?? $seeker->resume, $snapshot);
        try {
            $application->resume_path = $snapshot;
            \Illuminate\Support\Facades\DB::transaction(function () use ($application, $jobListing, $user) {
                $job = JobListing::lockForUpdate()->findOrFail($jobListing->id);
                if (! $job->is_open) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['job' => 'This job is closed.']);
                }
                $prior = $job->applications()->where('jobSeeker_id', $application->jobSeeker_id)->lockForUpdate()->first();
                if ($prior && $prior->application_status !== Application::STATUS_REJECTED) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['job' => 'You have already applied for this job.']);
                }
                $application->transitionTo(Application::STATUS_APPLIED, $user);
            });
        } catch (Throwable $e) {
            PrivateUploads::discard($snapshot);
            throw $e;
        }

        if ($previous) {
            PrivateUploads::discard($previous);
        }

        event(new JobApplied($application));

        return ['success' => $resubmitted ? 'Application resubmitted successfully.' : 'Application submitted successfully.'];
    }
}
