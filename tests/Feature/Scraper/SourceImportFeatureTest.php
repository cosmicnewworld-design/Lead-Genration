<?php

namespace Tests\Feature\Scraper;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Jobs\ScrapeGooglePlacesJob;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SourceImportFeatureTest extends TestCase
{
    public function test_scraper_post_dispatches_source_import_job(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);
        Queue::fake();

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $response = $this->actingAs($user)->post('/scraper', [
            'query' => 'dentists in delhi',
            'source' => 'google_places',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Queue::assertPushed(ScrapeGooglePlacesJob::class, 1);
    }

    public function test_scraper_requires_location_for_yelp_source(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);
        Queue::fake();

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $response = $this->actingAs($user)->from('/scraper')->post('/scraper', [
            'query' => 'restaurants',
            'source' => 'yelp',
            'location' => '',
        ]);

        $response->assertRedirect('/scraper');
        $response->assertSessionHasErrors(['location']);
        Queue::assertNothingPushed();
    }
}
