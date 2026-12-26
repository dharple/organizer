<?php

namespace Tests\Feature\Services;

use App\Models\Box;
use App\Models\BoxModel;
use App\Models\Location;
use App\Services\ExportService;
use Illuminate\Foundation\Testing\TestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;

class ExportSpreadsheetTest extends TestCase
{
    /**
     * Temporary export file, removed on tear down.
     */
    private ?string $filename = null;

    /**
     * Creates a box with the given label and description, and exports it.
     *
     * @return string The path to the export.
     */
    private function export(string $format, string $label, ?string $description = null): string
    {
        Box::create([
            'label'        => $label,
            'description'  => $description,
            'box_model_id' => BoxModel::create(['label' => 'Tote'])->id,
            'location_id'  => Location::create(['label' => 'Garage'])->id,
        ]);

        $this->filename = (new ExportService())->export(['format' => $format, 'type' => 'simple'])->getFilename();

        return $this->filename;
    }

    /**
     * Returns the first box in a CSV export.
     *
     * @return array<int, string>
     */
    private function readCsvRow(string $filename): array
    {
        $handle = fopen($filename, 'r');
        fgetcsv($handle, escape: '');
        $row = fgetcsv($handle, escape: '');
        fclose($handle);

        return $row;
    }

    /**
     * Migrates a fresh in-memory database.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
    }

    /**
     * Removes the temporary export file.
     */
    protected function tearDown(): void
    {
        if ($this->filename !== null && file_exists($this->filename)) {
            unlink($this->filename);
        }

        parent::tearDown();
    }

    /**
     * Returns text that a spreadsheet program may treat as a formula.
     *
     * @return array<string, array{string}>
     */
    public static function formulaProvider(): array
    {
        return [
            'valid formula'     => ['=1+1'],
            'malformed formula' => ['=FOO('],
            'plus'              => ['+1+1'],
            'minus'             => ['-1+1'],
            'at'                => ['@SUM(1,1)'],
            'tab'               => ["\t=1+1"],
            'carriage return'   => ["\r=1+1"],
            'line feed'         => ["\n=1+1"],
        ];
    }

    /**
     * Returns the formats that store a type with each cell.
     *
     * @return array<string, array{string, string}>
     */
    public static function typedFormatProvider(): array
    {
        return [
            'ods'  => ['ods', 'Ods'],
            'xlsx' => ['xlsx', 'Xlsx'],
        ];
    }

    /**
     * Leaves ordinary text alone in a CSV, including symbols that aren't at
     * the start.
     */
    public function testCsvLeavesOrdinaryTextAlone(): void
    {
        $row = $this->readCsvRow($this->export('csv', 'Nuts + bolts = "misc"', "Drill\n- bits"));

        $this->assertSame(['0001', 'Nuts + bolts = "misc"', "Drill\n- bits", 'Tote', 'Garage'], $row);
    }

    /**
     * Quotes text in a CSV that could be treated as a formula.
     */
    #[DataProvider('formulaProvider')]
    public function testCsvQuotesFormulas(string $text): void
    {
        $row = $this->readCsvRow($this->export('csv', $text, $text));

        // PhpSpreadsheet converts carriage returns to line feeds.
        $expected = "'" . str_replace("\r", "\n", $text);

        $this->assertSame(['0001', $expected, $expected], array_slice($row, 0, 3));
    }

    /**
     * Shows a formula as text in HTML.
     */
    public function testHtmlShowsFormulasAsText(): void
    {
        $this->assertStringContainsString('>=FOO(<', file_get_contents($this->export('html', '=FOO(')));
    }

    /**
     * Stores formulas and numeric labels as text, unchanged, and box numbers
     * as numbers.
     */
    #[DataProvider('typedFormatProvider')]
    public function testStoresTextAsText(string $format, string $reader): void
    {
        $sheet = IOFactory::createReader($reader)->load($this->export($format, '=1+1', '0042'))->getActiveSheet();

        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A2')->getDataType());
        $this->assertEquals(1, $sheet->getCell('A2')->getValue());

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        $this->assertSame('=1+1', $sheet->getCell('B2')->getValue());

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
        $this->assertSame('0042', $sheet->getCell('C2')->getValue());
    }
}
