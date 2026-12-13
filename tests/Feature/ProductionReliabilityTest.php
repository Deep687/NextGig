<?php

namespace Tests\Feature;

use App\Actions\Auth\RegisterUserAction;
use App\Events\JobApplied;
use App\Events\UserRegistered;
use App\Models\Application;
use App\Models\Employer;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use RuntimeException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class ProductionReliabilityTest extends TestCase
{
    use RefreshDatabase, CreatesUsers;

    public function test_registration_rolls_back_the_user_if_profile_creation_fails(): void
    {
        $this->seedRoles();
        Event::fake([UserRegistered::class]);
        Employer::creating(fn () => throw new RuntimeException('Profile creation failed'));

        try {
            app(RegisterUserAction::class)->execute([
                'full_name' => 'Test Employer',
                'email' => 'new@example.test',
                'password' => 'test-password',
            ], 2);
            $this->fail('Expected profile creation to fail');
        } catch (RuntimeException $e) {
            $this->assertSame('Profile creation failed', $e->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('employers', 0);
        $this->assertGuest();
        Event::assertNotDispatched(UserRegistered::class);
    }

    public function test_search_matches_title_and_description_regardless_of_case(): void
    {
        $employer = $this->employerUser();
        $this->jobFor($employer, ['title' => 'Laravel Developer']);
        $this->jobFor($employer, ['description' => 'Build APIs with LARAVEL']);
        $this->jobFor($employer, ['title' => 'Designer', 'description' => 'Design prototypes']);

        $this->actingAs($this->seekerUser())->get('/jobs?q=laravel')
            ->assertInertia(fn (Assert $page) => $page->where('jobListings.total', 2));
    }

    public function test_storage_outage_allows_browsing_but_blocks_an_incomplete_application(): void
    {
        Storage::fake('uploads');
        $user = $this->withResumeOnFile($this->seekerUser());
        $job = $this->jobFor($this->employerUser());
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->andThrow(new RuntimeException('Storage offline'));
        Storage::set('uploads', $disk);

        $this->actingAs($user)->get("/jobs/{$job->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('resumeOnFile', null));
        $this->post("/apply/{$job->id}")->assertSessionHasErrors('resume');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_failed_snapshot_does_not_create_an_application_or_notify_the_employer(): void
    {
        Storage::fake('uploads');
        $user = $this->withResumeOnFile($this->seekerUser());
        $job = $this->jobFor($this->employerUser());
        Event::fake([JobApplied::class]);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->andReturnTrue();
        $disk->shouldReceive('copy')->once()->andReturnFalse();
        Storage::set('uploads', $disk);

        $this->actingAs($user)->post("/apply/{$job->id}")->assertSessionHasErrors('resume');
        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('application_status_history', 0);
        Event::assertNotDispatched(JobApplied::class);
    }

    public function test_failed_resubmission_keeps_the_previous_pdf_and_status(): void
    {
        $original = Storage::fake('uploads');
        $user = $this->withResumeOnFile($this->seekerUser());
        $job = $this->jobFor($this->employerUser());
        $this->actingAs($user)->post("/apply/{$job->id}")->assertSessionHasNoErrors();
        $application = Application::firstOrFail();
        $application->transitionTo(Application::STATUS_REJECTED, $job->employer->user);
        $previous = $application->resume_path;

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->andReturnTrue();
        $disk->shouldReceive('copy')->once()->andThrow(new RuntimeException('Copy failed'));
        $disk->shouldNotReceive('delete');
        Storage::set('uploads', $disk);
        $this->post("/apply/{$job->id}")->assertSessionHasErrors('resume');

        $application->refresh();
        $this->assertSame('rejected', $application->application_status);
        $this->assertSame($previous, $application->resume_path);
        $original->assertExists($previous);
        $this->assertCount(2, $application->statusHistory);
    }

    public function test_failure_recording_status_rolls_back_application_and_removes_staged_pdf(): void
    {
        $disk = Storage::fake('uploads');
        $user = $this->withResumeOnFile($this->seekerUser());
        $job = $this->jobFor($this->employerUser());
        \App\Models\ApplicationStatusChange::creating(fn () => throw new RuntimeException('Status insert failed'));

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($user)->post("/apply/{$job->id}");
            $this->fail('Expected status insert failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Status insert failed', $e->getMessage());
        }

        $this->assertDatabaseCount('applications', 0);
        $this->assertEmpty($disk->allFiles('applications'));
        $disk->assertExists($user->jobseeker->resume);
    }

    public function test_failed_download_does_not_mark_an_application_viewed(): void
    {
        Storage::fake('uploads');
        $user = $this->withResumeOnFile($this->seekerUser());
        $employer = $this->employerUser();
        $job = $this->jobFor($employer);
        $this->actingAs($user)->post("/apply/{$job->id}")->assertSessionHasNoErrors();
        $application = Application::firstOrFail();
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->andReturnTrue();
        $disk->shouldReceive('get')->andThrow(new RuntimeException('Unavailable'));
        Storage::set('uploads', $disk);

        $this->actingAs($employer)->get("/applications/{$application->id}/resume")->assertStatus(503);
        $this->assertSame('applied', $application->fresh()->application_status);
    }

    public function test_failed_photo_write_preserves_current_profile(): void
    {
        $user = $this->seekerUser();
        $user->forceFill(['photo_path' => 'avatars/old.jpg'])->save();
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('put')->once()->andReturnFalse();
        Storage::set('uploads', $disk);

        $this->actingAs($user)->post('/profile', [
            'full_name' => 'Changed Name',
            'photo' => UploadedFile::fake()->image('new.jpg'),
        ])->assertSessionHasErrors('photo');
        $this->assertSame('avatars/old.jpg', $user->fresh()->photo_path);
        $this->assertSame($user->full_name, $user->fresh()->full_name);
    }
}
