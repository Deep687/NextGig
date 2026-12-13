<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\JobListing;
use App\Models\JobMatch;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RenderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_creates_working_demo_accounts(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class); // idempotent

        $seeker = User::where('email', 'seeker@nextgig.test')->firstOrFail();
        $employer = User::where('email', 'employer@nextgig.test')->firstOrFail();

        $this->post('/login', ['email' => $seeker->email, 'password' => DemoSeeder::PASSWORD])->assertRedirect('/home');
        $this->get('/applied-jobs')->assertOk();
        $this->post('/logout');

        $this->post('/login', ['email' => $employer->email, 'password' => DemoSeeder::PASSWORD])->assertRedirect('/home');
        $this->get('/view-applications')->assertOk();

        $this->assertSame(6, Application::count());
        $this->assertGreaterThan(0, JobMatch::whereNotNull('score')->count());
        $this->assertSame('shortlisted', $seeker->jobseeker->applications()->orderBy('id')->first()->application_status);
    }

    public function test_render_seeds_demo_only_on_an_empty_install(): void
    {
        config(['app.seed_demo' => true]);
        $this->seed(RenderSeeder::class);
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('applications', 6);

        $profile = User::where('email', 'seeker@nextgig.test')->firstOrFail()->jobseeker;
        $profile->update(['name' => 'Edited profile']);
        $this->seed(RenderSeeder::class);
        $this->assertSame('Edited profile', $profile->fresh()->name);
        $this->assertDatabaseCount('users', 6);
    }

    public function test_render_preserves_private_installations(): void
    {
        config(['app.seed_demo' => false]);
        $this->seed(RenderSeeder::class);
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('users', 0);

        User::factory()->create();
        $this->seed(RenderSeeder::class);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_render_populates_empty_job_board_without_touching_registered_users(): void
    {
        config(['app.seed_demo' => true]);
        $user = User::factory()->create(['role_id' => 3]);
        $user->jobseeker()->create(['name' => $user->full_name, 'email' => $user->email, 'skills' => 'php']);
        $before = $user->fresh()->getAttributes();

        $this->seed(RenderSeeder::class);
        $this->seed(RenderSeeder::class);

        $this->assertSame($before, $user->fresh()->getAttributes());
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('employers', 4);
        $this->assertDatabaseCount('job_listings', 20);
        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseMissing('users', ['email' => 'employer@nextgig.test']);
        $this->assertFalse(JobListing::doesntHave('tags')->exists());
        $this->assertDatabaseCount('job_matches', 20);
        $this->actingAs($user)->get('/jobs')->assertOk()
            ->assertInertia(fn ($page) => $page->where('jobListings.total', 20)->has('jobListings.data', 6));
    }

    public function test_seeker_can_open_sample_jobs_with_the_correct_application_status(): void
    {
        config(['app.seed_demo' => true]);
        $user = User::factory()->create(['role_id' => 3]);
        $seeker = $user->jobseeker()->create(['name' => $user->full_name, 'email' => $user->email]);
        $this->seed(RenderSeeder::class);
        [$applied, $other] = JobListing::orderBy('id')->limit(2)->get();
        Application::factory()->create([
            'jobSeeker_id' => $seeker->id,
            'jobListing_id' => $applied->id,
            'application_status' => Application::STATUS_VIEWED,
        ]);

        // SQLite ignores case in identifiers, but PostgreSQL preserves quoted column names.
        DB::enableQueryLog();
        $this->actingAs($user)->get("/jobs/{$applied->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('JobDetails')
                ->where('job.id', $applied->id)->where('applicationStatus', 'viewed'));
        $this->get("/jobs/{$other->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->where('applicationStatus', null));
        $sql = implode("\n", array_column(DB::getQueryLog(), 'query'));
        DB::disableQueryLog();
        $this->assertStringNotContainsString('joblisting_id', $sql);
    }

    public function test_render_skips_sample_jobs_when_a_listing_exists(): void
    {
        config(['app.seed_demo' => true]);
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $job = JobListing::factory()->create();
        $this->seed(RenderSeeder::class);
        $this->assertDatabaseCount('job_listings', 1);
        $this->assertModelExists($job);
    }

    public function test_reset_command_refuses_outside_demo_mode(): void
    {
        $this->app['env'] = 'production';
        config(['app.demo_mode' => false]);

        $this->artisan('demo:reset --force')->assertFailed();
    }
}
