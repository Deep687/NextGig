<?php

namespace Tests\Feature;

use App\Models\ActivityNotice;
use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\Support\Pdf;
use Tests\TestCase;

class HiringWorkflowTest extends TestCase
{
    use RefreshDatabase, CreatesUsers;

    public function test_guests_must_sign_in_for_all_hiring_pages(): void
    {
        foreach (['/jobs', '/jobs/1', '/companies/1', '/jobs?saved=1', '/notifications', '/messages', '/resume/versions/1', '/home'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_filters_bookmarks_and_closed_jobs_are_scoped(): void
    {
        $owner = $this->employerUser();
        $job = $this->jobFor($owner, [
            'location' => 'Mumbai', 'salary' => 800000, 'work_mode' => 'Hybrid',
            'employment_type' => 'Full-time', 'min_years_experience' => 2,
        ]);
        $this->jobFor($owner, ['expires_on' => now()->subDay()->toDateString()]);
        $url = "/jobs/$job->id/bookmark";
        $this->actingAs($owner)->put($url)->assertForbidden();
        $seeker = $this->seekerUser();
        $this->actingAs($seeker)->put($url)->assertRedirect();
        $this->put($url);
        $this->assertDatabaseCount('saved_jobs', 1);
        $this->get('/jobs?work_mode=Hybrid&location=mum&salary=500000&years=2&employment_type=Full-time')
            ->assertInertia(fn ($page) => $page->where('jobListings.total', 1)->where('jobListings.data.0.saved', true));
        $this->get('/jobs?years=0')->assertInertia(fn ($page) => $page->where('jobListings.total', 0));
        $this->actingAs($this->seekerUser())->get('/jobs?saved=1')->assertInertia(fn ($page) => $page->where('jobListings.total', 0));
        $this->patch("/jobs/$job->id/availability", ['open' => false])->assertForbidden();
        $this->actingAs($owner)->patch("/jobs/$job->id/availability", ['open' => false])->assertRedirect();
        $this->get("/companies/$job->employer_id")->assertInertia(fn ($page) => $page->where('jobs.total', 0)->missing('company.email'));
        $this->actingAs($seeker)->get('/jobs?saved=1')->assertInertia(fn ($page) => $page->where('jobListings.data.0.is_open', false));
        $this->delete($url);
        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_interview_and_withdrawal_keep_the_application_history(): void
    {
        Queue::fake();
        Storage::fake('uploads');
        $owner = $this->employerUser();
        $seeker = $this->withResumeOnFile($this->seekerUser());
        $job = $this->jobFor($owner);
        $this->actingAs($seeker)->post("/apply/$job->id")->assertSessionHasNoErrors();
        $app = Application::sole();
        $url = "/applications/$app->id";
        $this->actingAs($owner)->put($url, ['application_status' => 'interview'])->assertSessionHasNoErrors();
        $time = now()->addDays(2)->startOfMinute()->toIso8601String();
        $this->put("$url/interview", ['at' => $time])->assertSessionHasNoErrors();
        $this->post("$url/withdraw")->assertForbidden();
        $this->actingAs($seeker)->put("$url/interview", ['at' => $time])->assertForbidden();
        $this->put("$url/response", ['at' => $time, 'response' => 'accepted'])->assertSessionHasNoErrors();
        $this->assertSame('accepted', $app->fresh()->interview_response);
        $this->post("$url/withdraw")->assertRedirect('/applied-jobs?tab=closed');
        $this->assertSame('withdrawn', $app->fresh()->application_status);
        $this->assertNull($app->fresh()->interview_at);
        $this->assertSame(3, $app->statusHistory()->count());
        $this->actingAs($owner)->put($url, ['application_status' => 'offer', 'reopen' => true])->assertSessionHasErrors('application_status');
        $this->post('/notifications/read', ['through' => ActivityNotice::max('id')]);
        $this->assertFalse(ActivityNotice::where('user_id', $owner->id)->whereNull('read_at')->exists());
        $this->assertTrue(ActivityNotice::where('user_id', $seeker->id)->whereNull('read_at')->exists());
    }

    public function test_resume_versions_are_private_and_submissions_keep_their_pdf(): void
    {
        Storage::fake('uploads');
        Queue::fake();
        $seeker = $this->seekerUser();
        $job = $this->jobFor($this->employerUser());
        $bytes = Pdf::withText(['Priya Singh', 'Software developer with five years experience', 'Skills: Laravel, PHP and Vue']);
        $file = UploadedFile::fake()->createWithContent('backend.pdf', $bytes);
        $this->actingAs($seeker)->post('/resume/versions', ['resume' => $file])->assertSessionHasNoErrors();
        $id = $seeker->jobseeker->versions()->sole()->id;
        $this->put('/resume/default', ['id' => $id])->assertSessionHasNoErrors();
        $this->assertSame($id, $seeker->jobseeker->fresh()->default_resume_id);
        $payload = ['resume_source' => 'version', 'version_id' => $id];
        $this->actingAs($this->seekerUser())->get("/resume/versions/$id")->assertNotFound();
        $this->post("/apply/$job->id", $payload)->assertSessionHasErrors('resume');
        $this->actingAs($seeker)->post("/apply/$job->id", $payload)->assertSessionHasNoErrors();
        $this->delete("/resume/versions/$id");
        $this->assertNull($seeker->jobseeker->fresh()->default_resume_id);
        $this->assertSame($bytes, Storage::disk('uploads')->get(Application::sole()->resume_path));
        $expired = $this->jobFor($job->employer->user, ['expires_on' => now()->subDay()->toDateString()]);
        $this->actingAs($this->withResumeOnFile($seeker))->post("/apply/$expired->id")->assertSessionHasErrors('error');
        $this->assertDatabaseCount('applications', 1);
    }
}
