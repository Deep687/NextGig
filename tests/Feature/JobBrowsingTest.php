<?php

namespace Tests\Feature;

use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class JobBrowsingTest extends TestCase
{
    use RefreshDatabase, CreatesUsers;

    public function test_filtered_pagination_returns_inertia_pages_with_the_same_filters(): void
    {
        $seeker = $this->seekerUser();
        $owner = $this->employerUser();
        $tag = Tag::create(['name' => 'C++']);
        Tag::create(['name' => 'Unused']);

        foreach (range(1, 7) as $n) {
            $this->jobFor($owner, ['title' => "Systems engineer $n"])->tags()->attach($tag);
        }
        $this->jobFor($owner, ['title' => 'Systems engineer without tag']);
        $this->jobFor($owner, ['title' => 'Designer', 'description' => 'UI design'])->tags()->attach($tag);

        $filters = ['q' => 'Systems', 'tag' => 'C++', 'sort' => 'match'];
        $version = $this->actingAs($seeker)->get('/jobs')->assertOk()->viewData('page')['version'];
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version]);
        $first = $this->get('/jobs?'.http_build_query($filters))->assertOk()
            ->assertHeader('X-Inertia', 'true')->assertJsonPath('component', 'Jobs')
            ->assertJsonCount(1, 'props.tags')->assertJsonPath('props.tags.0.job_listings_count', 8)
            ->assertJsonPath('props.jobListings.total', 7)->assertJsonCount(6, 'props.jobListings.data');
        $url = $first->json('props.jobListings.next_page_url');
        $this->assertSame('/jobs', parse_url($url, PHP_URL_PATH));
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertEquals([...$filters, 'page' => '2'], $query);

        $next = $this->get($url)->assertOk()->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Jobs')->assertJsonCount(1, 'props.jobListings.data')
            ->assertJsonPath('props.jobListings.current_page', 2);
        $this->assertNotContains($next->json('props.jobListings.data.0.id'), array_column($first->json('props.jobListings.data'), 'id'));
    }

    public function test_keyword_matches_skills_and_companies(): void
    {
        $owner = $this->employerUser();
        $owner->employer->update(['name' => 'ExampleCompany']);
        $this->jobFor($owner)->tags()->attach(Tag::create(['name' => 'CustomSkill']));
        $this->actingAs($owner);
        foreach (['customskill', 'examplecompany'] as $q) {
            $this->getJson("/search?q=$q")->assertOk()->assertJsonPath('searchResults.total', 1);
        }
    }

    public function test_inline_tag_creation_preserves_punctuation_and_rejects_duplicate_variants(): void
    {
        $this->actingAs($this->employerUser());
        $this->postJson('/create-tags', ['name' => '  C#   Core  '])->assertCreated()
            ->assertJsonPath('name', 'C# Core')->assertJsonStructure(['id', 'name']);
        $this->postJson('/create-tags', ['name' => 'c# core'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('tags', 1);
        $this->get('/tags')->assertInertia(fn ($page) => $page->where('tags.0.mine', true)
            ->where('tags.0.uses', 0)->where('tags.0.can_delete', true));
    }
}
