<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Box;
use App\Models\BoxModel;
use App\Models\Location;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\File;

class DataDumpCommandTest extends TestCase
{
    /**
     * Temporary directory for the exports, removed on tear down.
     */
    private string $path;

    /**
     * Migrates a fresh in-memory database, adds a box, and points the dump at
     * a temporary directory.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();

        Box::create([
            'label'        => '=FOO(',
            'box_model_id' => BoxModel::create(['label' => 'Tote'])->id,
            'location_id'  => Location::create(['label' => 'Garage'])->id,
        ]);

        $this->path = sys_get_temp_dir() . '/' . uniqid('data_dump_test_', true);
        config(['custom.dump.path' => $this->path]);
    }

    /**
     * Removes the temporary directory.
     */
    protected function tearDown(): void
    {
        File::deleteDirectory($this->path);

        parent::tearDown();
    }

    /**
     * Fails if any export fails, but still runs the rest.
     */
    public function testReportsFailureAndContinues(): void
    {
        config(['custom.dump.exports' => [
            ['format' => 'csv', 'type' => 'full'],
            ['format' => 'json', 'type' => 'full'],
        ]]);

        $this->artisan('data:dump')
            ->expectsOutputToContain('Failed exports: full csv')
            ->assertFailed();

        $this->assertFileDoesNotExist($this->path . '/data-full.csv');
        $this->assertFileExists($this->path . '/data-full.json');
    }

    /**
     * Writes every configured export, even with a label that looks like a
     * malformed formula.
     */
    public function testWritesAllExports(): void
    {
        $this->artisan('data:dump')->assertSuccessful();

        foreach (config('custom.dump.exports') as $row) {
            $this->assertFileExists(sprintf('%s/data-%s.%s', $this->path, $row['type'], $row['format']));
        }
    }
}
