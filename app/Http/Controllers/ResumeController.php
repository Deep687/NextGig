<?php

namespace App\Http\Controllers;

use App\Actions\Resume\UpdateProfileAction;
use App\Actions\Resume\UploadResumeAction;
use App\AI\AiException;
use App\Http\Requests\Resume\UpdateProfileRequest;
use App\Http\Requests\Resume\UploadResumeRequest;
use App\Resume\ResumeException;
use App\Services\PrivateUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * A seeker's own resume and parsed profile. There are no ids in these routes: you can
 * only ever reach your own data.
 */
class ResumeController extends Controller
{
    public function show(Request $request)
    {
        Gate::authorize('manage-resume');

        $seeker = $request->user()->jobseeker;

        $path = $seeker->resumePath();
        $modified = $path ? PrivateUploads::lastModified($path) : null;

        return Inertia::render('Resume/Edit', [
            'resumeOptions' => $seeker->resumeOptions(),
            'hasResume' => $path !== null,
            'resumeFile' => $path ? [
                'name' => $seeker->resume_filename ?: 'Resume.pdf',
                'updated_at' => $modified ? date(DATE_ATOM, $modified) : null,
            ] : null,
            'profile' => $seeker->profile,
            'profileUpdatedAt' => $seeker->profile_updated_at,
        ]);
    }

    public function file(Request $request)
    {
        Gate::authorize('manage-resume');

        return response(PrivateUploads::download($request->user()->jobseeker->resumePath()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="resume.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function addVersion(UploadResumeRequest $request, \App\Resume\ResumeTextExtractor $extractor)
    {
        $seeker = $request->user()->jobseeker;
        if ($seeker->versions()->count() >= 5) {
            return back()->withErrors(['resume' => 'Remove an alternate resume before adding another.']);
        }
        $file = $request->file('resume');
        try {
            $text = $extractor->extract($file->getRealPath());
        } catch (ResumeException $e) {
            return back()->withErrors(['resume' => $e->userMessage()]);
        }
        $path = 'versions/'.\Illuminate\Support\Str::uuid().'.pdf';
        PrivateUploads::write('resume', $path, $file->get());
        try {
            $seeker->versions()->create(['name' => mb_substr($file->getClientOriginalName(), 0, 255), 'content' => $text, 'path' => $path]);
        } catch (\Throwable $e) {
            PrivateUploads::discard($path);
            throw $e;
        }
        return back()->with('success', 'Alternate resume added.');
    }

    public function setDefault(Request $request)
    {
        Gate::authorize('manage-resume');
        $seeker = $request->user()->jobseeker;
        $data = $request->validate(['id' => 'present|nullable|integer']);
        $seeker->default_resume_id = $data['id'] === null ? null : $seeker->versions()->findOrFail($data['id'])->id;
        $seeker->save();

        return back()->with('success', 'Default application resume updated.');
    }

    public function versionFile(Request $request, int $id)
    {
        Gate::authorize('manage-resume');
        $version = $request->user()->jobseeker->versions()->findOrFail($id);
        return response(PrivateUploads::download($version->path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="resume.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function removeVersion(Request $request, int $id)
    {
        Gate::authorize('manage-resume');
        $version = $request->user()->jobseeker->versions()->findOrFail($id);
        $version->delete();
        PrivateUploads::discard($version->path);
        return back()->with('success', 'Alternate resume removed.');
    }

    public function upload(UploadResumeRequest $request, UploadResumeAction $action)
    {
        $seeker = $request->user()->jobseeker;
        $before = $seeker->profileSkills();

        try {
            $action->execute($seeker, $request->file('resume'));
        } catch (ResumeException|AiException $e) {
            return back()->withErrors(['resume' => $e->userMessage()]);
        }

        return redirect('/resume')->with('status', self::parseSummary($before, $seeker->fresh()->profile ?? []));
    }

    public function update(UpdateProfileRequest $request, UpdateProfileAction $action)
    {
        $action->execute($request->user()->jobseeker, $request->validated());

        return redirect('/resume')->with('status', 'Profile saved.');
    }

    /**
     * Tell the user what the parser found, so a poor parse (scanned PDF, odd layout) is noticed.
     */
    public static function parseSummary(array $skillsBefore, array $profile): string
    {
        $skills = $profile['skills'] ?? [];
        $new = array_values(array_diff($skills, $skillsBefore));
        $years = $profile['years_experience'] ?? null;
        $roles = count($profile['roles'] ?? []);

        $parts = [count($skills).' '.str('skill')->plural(count($skills))];
        if ($years !== null) {
            $parts[] = rtrim(rtrim(number_format((float) $years, 1), '0'), '.').' '.str('year')->plural((float) $years === 1.0 ? 1 : 2).' of experience';
        }
        $parts[] = $roles.' '.str('role')->plural($roles);

        $message = 'Resume read: found '.implode(', ', $parts).'.';

        if ($skillsBefore && $new) {
            $message .= ' New: '.implode(', ', array_slice($new, 0, 5)).(count($new) > 5 ? '…' : '').'.';
        }

        if (count($skills) < 3) {
            $message .= " That's fewer than expected. If your PDF is a scan or has an unusual layout, add your skills below.";
        } else {
            $message .= ' Check them below and fix anything that\'s wrong.';
        }

        return $message;
    }
}
