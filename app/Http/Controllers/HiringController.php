<?php

namespace App\Http\Controllers;

use App\Models\ActivityNotice;
use App\Models\Application;
use App\Models\Employer;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class HiringController extends Controller
{
    public function bookmark(Request $request, JobListing $jobListing)
    {
        $seeker = $request->user()->jobseeker;
        abort_unless($seeker && $request->user()->role?->name === 'Job Seeker', 403);
        if ($request->isMethod('delete')) {
            $jobListing->bookmarkedBy()->detach($seeker->id);
            return back()->with('success', 'Job removed from saved jobs.');
        }
        if (! $jobListing->is_open) {
            return back()->withErrors(['job' => 'This job is closed.']);
        }
        DB::table('saved_jobs')->insertOrIgnore(['jobseeker_id' => $seeker->id, 'job_listing_id' => $jobListing->id]);

        return back()->with('success', 'Job saved.');
    }

    public function availability(Request $request, JobListing $jobListing)
    {
        $this->authorize('update', $jobListing);
        $request->validate(['open' => 'required|boolean']);
        if ($request->boolean('open') && $jobListing->expires_on && $jobListing->expires_on < today()->toDateString()) {
            return back()->withErrors(['expires_on' => 'Edit the closing date before reopening this job.']);
        }
        $jobListing->closed_at = $request->boolean('open') ? null : now();
        $jobListing->save();

        return back()->with('success', $jobListing->is_open ? 'Job reopened.' : 'Job closed. Existing applications are still available.');
    }

    public function company(Employer $employer)
    {
        return Inertia::render('Company', [
            'company' => $employer->only(['id', 'name', 'description']),
            'jobs' => $employer->jobListings()->open()->latest('id')->paginate(10),
        ]);
    }

    public function withdraw(Request $request, Application $application)
    {
        abort_unless($request->user()->jobseeker?->id === $application->jobSeeker_id, 403);
        DB::transaction(function () use ($request, $application) {
            $record = Application::lockForUpdate()->findOrFail($application->id);
            if ($record->isClosed()) {
                throw ValidationException::withMessages(['application' => 'Only active applications can be withdrawn.']);
            }
            $record->transitionTo(Application::STATUS_WITHDRAWN, $request->user());
        });

        return redirect('/applied-jobs?tab=closed')->with('success', 'Application withdrawn.');
    }

    public function interview(Request $request, Application $application)
    {
        $this->authorize('update', $application);
        $data = $request->validate(['at' => 'required|date|after:now']);
        DB::transaction(function () use ($application, $data) {
            $record = Application::lockForUpdate()->findOrFail($application->id);
            if ($record->application_status !== Application::STATUS_INTERVIEW) {
                throw ValidationException::withMessages(['at' => 'Move the application to Interview first.']);
            }
            $record->interview_at = Carbon::parse($data['at'])->utc();
            $record->interview_response = 'pending';
            $record->save();
            ActivityNotice::send($record->jobSeeker->user_id, 'Interview proposed · '.$record->jobListing->title, '/applied-jobs');
        });

        return back()->with('success', 'Interview time proposed.');
    }

    public function respond(Request $request, Application $application)
    {
        abort_unless($request->user()->jobseeker?->id === $application->jobSeeker_id, 403);
        $data = $request->validate(['response' => 'required|in:accepted,declined', 'at' => 'required|date']);
        $updated = Application::whereKey($application->id)->where('application_status', Application::STATUS_INTERVIEW)
            ->where('interview_at', Carbon::parse($data['at'])->utc())->where('interview_at', '>', now())
            ->where('interview_response', 'pending')->update(['interview_response' => $data['response']]);
        if (! $updated) {
            return back()->withErrors(['response' => 'This invitation has changed or expired. Refresh to check the latest time.']);
        }
        $job = $application->jobListing;
        ActivityNotice::send($job->employer->user_id, 'Interview '.$data['response'].' · '.$job->title, "/view-applications?job=$job->id");

        return back()->with('success', 'Interview response saved.');
    }

    public function notifications(Request $request)
    {
        return Inertia::render('Notifications', [
            'notices' => ActivityNotice::where('user_id', $request->user()->id)->latest('id')->paginate(15),
        ]);
    }

    public function read(Request $request)
    {
        $data = $request->validate(['through' => 'required|integer']);
        ActivityNotice::where('user_id', $request->user()->id)->where('id', '<=', $data['through'])
            ->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
