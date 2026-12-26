<?php

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Route;

class StorageRouteTest extends TestCase
{
    /**
     * Doesn't expose the private disk, which holds data dumps, over the web.
     */
    public function testPrivateDiskHasNoRoutes(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
    }
}
