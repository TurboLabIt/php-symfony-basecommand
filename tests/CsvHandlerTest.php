<?php
namespace TurboLabIt\BaseCommand\tests;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use TurboLabIt\BaseCommand\Command\AbstractBaseCommand;


/** CsvHandlerTrait: what writeCsv() writes, readCsv() and processCsv() read back */
class CsvHandlerTest extends TestCase
{
    #[TestWith([','])]
    #[TestWith([';'])]
    public function testACsvIsWrittenAndReadBack(string $delimiter) : void
    {
        $filePath = tempnam(sys_get_temp_dir(), 'basecommand-csv-');

        try {

            $command = new CsvTestCommand($filePath, $delimiter);
            $this->assertSame(AbstractBaseCommand::SUCCESS, $command->run(new ArrayInput([]), new BufferedOutput()));
            $this->assertStringStartsWith("name{$delimiter}city\n", file_get_contents($filePath));

        } finally {

            unlink($filePath);
        }

        $arrExpected = [['name' => 'Zane', 'city' => "Ferrara, \"FE\"; IT"], ['name' => 'Élodie', 'city' => '']];
        $this->assertSame($arrExpected, $command->arrRead);
        $this->assertSame($arrExpected, $command->arrProcessed);
    }
}


#[AsCommand(name: 'test-csv')]
class CsvTestCommand extends AbstractBaseCommand
{
    public array $arrRead       = [];
    public array $arrProcessed  = [];


    public function __construct(protected string $filePath, protected string $delimiter) { parent::__construct(); }


    public function __invoke() : int
    {
        $this->writeCsv($this->filePath, [['name', 'city'], ['Zane', "Ferrara, \"FE\"; IT"], ['Élodie', '']], false, $this->delimiter);
        $this->arrRead = iterator_to_array( $this->readCsv($this->filePath, false, $this->delimiter), false );
        $this->processCsv($this->filePath, function(array $arrRow) { $this->arrProcessed[] = $arrRow; }, $this->delimiter);

        return $this->endWithSuccess();
    }
}
