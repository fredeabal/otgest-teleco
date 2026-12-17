<?php

namespace Tests\Unit;

use App\Filters\ThrottleFilter;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockCache;
use CodeIgniter\Throttle\Throttler;
use Config\App;
use Config\Services;

final class ThrottleFilterTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::injectMock('throttler', new Throttler(new MockCache()));
    }

    protected function tearDown(): void
    {
        Services::resetSingle('throttler');
        parent::tearDown();
    }

    public function testAllowsRequestsUpToCapacityAndReturns429WhenExceeded(): void
    {
        $filter  = new ThrottleFilter();
        $request = new IncomingRequest(new App(), new URI('http://localhost/pole-reports/geocode'), '', new UserAgent());

        $this->assertNull($filter->before($request, ['geocode', '2', '60']));
        $this->assertNull($filter->before($request, ['geocode', '2', '60']));

        $blocked = $filter->before($request, ['geocode', '2', '60']);
        $this->assertNotNull($blocked);
        $this->assertSame(429, $blocked->getStatusCode());
        $this->assertTrue($blocked->hasHeader('Retry-After'));

        $payload = json_decode((string) $blocked->getBody(), true);
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('error', $payload);
        $this->assertArrayHasKey('retry_after', $payload);
    }

    public function testBucketsAreIsolatedPerEndpoint(): void
    {
        $filter  = new ThrottleFilter();
        $request = new IncomingRequest(new App(), new URI('http://localhost/pole-reports/map-tile/osm/15/1/1'), '', new UserAgent());

        $this->assertNull($filter->before($request, ['geocode', '1', '60']));
        $blockedGeocode = $filter->before($request, ['geocode', '1', '60']);
        $this->assertSame(429, $blockedGeocode->getStatusCode());

        // Otro bucket (map_tile) sigue teniendo su propia cuota
        $this->assertNull($filter->before($request, ['map_tile', '2', '60']));
    }
}
