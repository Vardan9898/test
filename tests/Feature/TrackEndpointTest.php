<?php

namespace Tests\Feature;

use App\Models\Visit;
use App\Services\GeoLocator;
use App\Services\Ua;
use App\Support\GeoResult;
use App\Support\UserAgentInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_track_persists_visit_with_server_side_enrichment(): void
    {
        $this->mock(GeoLocator::class, fn ($m) => $m->shouldReceive('lookup')
            ->andReturn(new GeoResult('Moscow', 'Russia')));

        $this->mock(Ua::class, fn ($m) => $m->shouldReceive('parse')
            ->andReturn(new UserAgentInfo('desktop', 'Chrome', 'macOS')));

        $response = $this->postJson('/api/track', [
            'page_url' => 'https://example.com/foo',
            'referrer' => 'https://google.com',
            'language' => 'ru-RU',
            'screen' => '1920x1080',
        ], ['User-Agent' => 'whatever']);

        $response->assertNoContent();

        $visit = Visit::first();
        $this->assertNotNull($visit);
        $this->assertSame('Moscow', $visit->city);
        $this->assertSame('desktop', $visit->device);
        $this->assertSame('Chrome', $visit->browser);
        $this->assertSame('https://example.com/foo', $visit->page_url);
    }

    public function test_track_validates_page_url_required(): void
    {
        $this->postJson('/api/track', [])->assertStatus(422)->assertJsonValidationErrors(['page_url']);
    }

    public function test_track_caps_long_strings(): void
    {
        $this->postJson('/api/track', [
            'page_url' => str_repeat('a', 3000),
        ])->assertStatus(422);
    }
}
