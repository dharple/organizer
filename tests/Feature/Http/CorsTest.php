<?php

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

class CorsTest extends TestCase
{
    private const HEADERS = [
        'Access-Control-Request-Headers' => 'authorization',
        'Access-Control-Request-Method'  => 'GET',
        'Origin'                         => 'https://example.com',
    ];

    private const TOKEN = 'test-export-token';

    /**
     * Asserts that the response doesn't let another site read it.
     */
    private function assertNoCors(TestResponse $response): void
    {
        foreach (array_keys($response->headers->all()) as $name) {
            $this->assertStringStartsNotWith('access-control-', $name);
        }
    }

    /**
     * Returns the API routes.
     *
     * @return array<string, array{string}>
     */
    public static function pathProvider(): array
    {
        return [
            'export'       => ['/api/export?type=full&format=json'],
            'last updated' => ['/api/last-updated'],
        ];
    }

    /**
     * Migrates a fresh in-memory database and configures the token.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();

        config(['custom.export_api.token' => self::TOKEN]);
    }

    /**
     * Still answers a request with a valid token, but doesn't let another site
     * read the response.
     */
    #[DataProvider('pathProvider')]
    public function testApiIsNotSharedWithOtherSites(string $path): void
    {
        $response = $this->get($path, self::HEADERS + ['Authorization' => 'Bearer ' . self::TOKEN]);

        $response->assertOk();
        $this->assertNoCors($response);
    }

    /**
     * Doesn't approve the check that browsers make before sending a token to
     * another site.
     */
    #[DataProvider('pathProvider')]
    public function testPreflightIsNotApproved(string $path): void
    {
        $this->assertNoCors($this->options($path, [], self::HEADERS));
    }
}
