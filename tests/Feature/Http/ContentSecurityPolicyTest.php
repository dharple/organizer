<?php

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    private const ENFORCE = 'Content-Security-Policy';

    private const REPORT_ONLY = 'Content-Security-Policy-Report-Only';

    /**
     * Migrates a fresh in-memory database and enforces the policy.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();

        config(['custom.csp.report_only' => false]);
    }

    /**
     * Leaves API responses without a policy.
     */
    public function testApiHasNoPolicy(): void
    {
        $response = $this->getJson('/api/export');

        $response->assertHeaderMissing(self::ENFORCE);
        $response->assertHeaderMissing(self::REPORT_ONLY);
    }

    /**
     * Enforces the configured policy on web pages.
     */
    public function testEnforcesPolicyOnWebPages(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeaderMissing(self::REPORT_ONLY);
        $policy = (string) $response->headers->get(self::ENFORCE);

        $this->assertStringContainsString("default-src 'self'", $policy);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[^' ]+'(;|$)/", $policy);
        $this->assertMatchesRegularExpression("/style-src 'self' 'nonce-[^' ]+'(;|$)/", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
    }

    /**
     * Adds a script nonce that changes on every response.
     */
    public function testScriptNonceIsUniquePerResponse(): void
    {
        $pattern = "/script-src [^;]*'nonce-([A-Za-z0-9+\/]{22}==)'/";

        $first = (string) $this->get('/login')->headers->get(self::ENFORCE);
        $second = (string) $this->get('/login')->headers->get(self::ENFORCE);

        $this->assertMatchesRegularExpression($pattern, $first);
        $this->assertMatchesRegularExpression($pattern, $second);
        $this->assertNotSame($first, $second);
    }

    /**
     * Puts the nonce from the policy on every script and stylesheet from
     * another site, since the policy doesn't allow those sites.
     */
    public function testExternalAssetsHaveNonce(): void
    {
        for ($i = 0; $i < 2; $i++) {
            $response = $this->get('/login')->assertOk();

            $policy = (string) $response->headers->get(self::ENFORCE);
            $content = (string) $response->getContent();

            foreach (['script-src' => '<script[^>]+src', 'style-src' => '<link[^>]+href'] as $directive => $tag) {
                $this->assertSame(1, preg_match('/' . $directive . " [^;]*'nonce-([^']+)'/", $policy, $matches));
                $this->assertGreaterThan(0, preg_match_all('/' . $tag . '="https:[^>]+>/', $content, $tags));

                foreach ($tags[0] as $external) {
                    $this->assertStringContainsString('nonce="' . $matches[1] . '"', $external);
                }
            }
        }
    }

    /**
     * Sends the report-only header instead when configured.
     */
    public function testReportOnlyMode(): void
    {
        config(['custom.csp.report_only' => true]);

        $response = $this->get('/login')->assertOk();

        $response->assertHeaderMissing(self::ENFORCE);
        $response->assertHeader(self::REPORT_ONLY);
    }

    /**
     * Applies the policy to redirects from the web group too.
     */
    public function testPolicyOnRedirects(): void
    {
        $this->get('/')->assertRedirect()->assertHeader(self::ENFORCE);
    }
}
