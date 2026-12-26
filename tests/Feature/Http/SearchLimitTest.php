<?php

namespace Tests\Feature\Http;

use App\Models\Box;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

class SearchLimitTest extends TestCase
{
    /**
     * Returns the number of queries that a search issues.
     */
    private function countQueries(mixed $query): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->search($query)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /**
     * Searches for the given query.
     */
    private function search(mixed $query): TestResponse
    {
        return $this->get(route('box.search', ['q' => $query]));
    }

    /**
     * Migrates a fresh in-memory database, and logs in.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();

        $this->actingAs(User::create(['email' => 'test@example.com', 'password' => 'secret']));
    }

    /**
     * Searches for the first keywords only, however many are given.
     */
    public function testLimitsKeywords(): void
    {
        config(['custom.search.max_keywords' => 3]);

        Box::create(['label' => 'Hammers']);
        Box::create(['label' => 'Wrenches']);

        $this->search('x y hammers wrenches')
            ->assertOk()
            ->assertSee('Hammers')
            ->assertDontSee('Wrenches');

        $this->assertSame(
            $this->countQueries('x y z a'),
            $this->countQueries(implode(' ', array_fill(0, 50, 'x')))
        );
    }

    /**
     * Shortens long searches without splitting a character.
     */
    public function testLimitsLength(): void
    {
        $max = config('custom.search.max_length');

        $this->search(str_repeat('é', $max + 1))
            ->assertOk()
            ->assertViewHas('query', str_repeat('é', $max));
    }

    /**
     * Ignores commas and spaces around the keywords, which would otherwise
     * leave an empty keyword that matches every box.
     */
    public function testIgnoresExtraSeparators(): void
    {
        Box::create(['label' => 'Hammers']);
        Box::create(['label' => 'Wrenches']);

        foreach (['hammers,', ',hammers', ' , hammers , '] as $query) {
            $this->search($query)->assertOk()->assertSee('Hammers')->assertDontSee('Wrenches');
        }

        $this->search('hammers, wrenches,')->assertOk()->assertSee('Hammers')->assertSee('Wrenches');
        $this->search(',')->assertOk()->assertSee('No results found');
    }

    /**
     * Reads the search text from the URL only, not from a JSON body.
     */
    public function testIgnoresRequestBody(): void
    {
        $this->json('GET', route('box.search', ['q' => 'from-url']), ['q' => 'from-body'])
            ->assertOk()
            ->assertViewHas('query', 'from-url');
    }

    /**
     * Treats an array in place of the search text as an empty search.
     */
    public function testNonStringQueryIsHandled(): void
    {
        $this->search(['x'])->assertOk()->assertSee('No results found');
    }
}
