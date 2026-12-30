<?php
namespace TurboLabIt\BaseCommand\tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SensitiveParameterValue;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use TurboLabIt\BaseCommand\Command\AbstractBaseCommand;


/**
 * A command can be invokable (Symfony 7.3+: __invoke() with #[Argument] and #[Option] parameters) or keep its execute()
 * with `parent::execute()`: both get the same start and the same standard options. Self-contained (the fixtures are
 * below), so it runs on its own: `vendor/bin/phpunit tests/InvokableCommandTest.php`
 */
class InvokableCommandTest extends TestCase
{
    public function testTheOwnArgumentsAndOptionsComeAfterTheStandardOnes() : void
    {
        $definition = (new InvokableTestCommand())->getDefinition();

        $this->assertSame(['dry-run', 'id', 'loud', 'tag'], array_keys( $definition->getOptions() ));
        $this->assertSame(['name'], array_keys( $definition->getArguments() ));
        $this->assertTrue( $definition->getArgument('name')->isRequired() );
        $this->assertFalse( $definition->getOption('loud')->acceptValue() );
        $this->assertTrue( $definition->getOption('tag')->isArray() );
        $this->assertSame('Some tags', $definition->getOption('tag')->getDescription() );
    }


    public function testAnInvokableCommandGetsItsValuesTheStartAndTheEnd() : void
    {
        $command = new InvokableTestCommand();
        [$exitCode, $text] = $this->runCommand($command, ['name' => 'Zane', '--loud' => true, '--tag' => ['a', 'b'], '--dry-run' => true, '--id' => '3']);

        $this->assertSame(AbstractBaseCommand::SUCCESS, $exitCode);
        $this->assertSame(['name' => 'Zane', 'loud' => true, 'tags' => ['a', 'b'], 'dryRun' => true, 'id' => '3'], $command->arrSeen);

        $this->assertStringContainsString('Running ##test-invokable##', $text);
        $this->assertLessThan(strpos($text, 'INVOKABLE BODY'), strpos($text, 'Running ##test-invokable##'), "The start comes before the body");
        $this->assertSame(1, substr_count($text, 'Running ##'), "It starts once");
        $this->assertStringContainsString('The End 🏁 | OK', $text);
    }


    public function testAnInvokableCommandStillRefusesAMissingArgument() : void
    {
        $this->expectExceptionMessageIsOrContains('Not enough arguments (missing: "name")');
        $this->runCommand(new InvokableTestCommand(), []);
    }


    public function testAnExecuteCommandRunsAsBefore() : void
    {
        $command = new ExecuteTestCommand();
        $this->assertSame(['dry-run', 'own'], array_keys( $command->getDefinition()->getOptions() ));

        [$exitCode, $text] = $this->runCommand($command, ['--dry-run' => true, '--own' => true]);

        $this->assertSame(AbstractBaseCommand::SUCCESS, $exitCode);
        $this->assertSame(['dryRun' => true, 'own' => true], $command->arrSeen);
        $this->assertSame(1, substr_count($text, 'Running ##test-execute##'));
        $this->assertStringContainsString('The End 🏁 | OK', $text);
    }


    public function testACommandWithAnExecuteOfItsOwnRunsItEvenWithAnInvoke() : void
    {
        $command = new ExecuteAndInvokeTestCommand();
        $this->assertFalse( $command->getDefinition()->hasOption('ignored') );

        $this->runCommand($command, []);
        $this->assertSame('execute', $command->ran);
    }


    /**
     * an invokable command and Symfony's wrapper of its __invoke() reference each other, so PHP frees them only when its
     * garbage collector runs: the lock can't wait for that
     */
    public function testAnInvokableCommandReleasesItsLockAtTheEndOfItsRun() : void
    {
        $command = new LockTestCommand();
        $this->assertSame(AbstractBaseCommand::SUCCESS, $this->runCommand($command, [])[0]);
        $this->assertSame(AbstractBaseCommand::SUCCESS, $this->runCommand($command, [])[0], "The same instance runs again");
        $this->assertSame(AbstractBaseCommand::SUCCESS, $this->runCommand(new LockTestCommand(), [])[0], "Another instance runs at once");
    }


    public function testTheConfigIsHiddenFromStackTraces() : void
    {
        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');

        try {
            new ThrowingTestCommand(['mailbox' => ['password' => 'a-test-password']]);
            $this->fail('The fixture must throw from its configure()');

        } catch(RuntimeException $ex) {

            $frame = null;
            foreach($ex->getTrace() as $traceFrame) {
                if( ($traceFrame['class'] ?? null) === AbstractBaseCommand::class && $traceFrame['function'] === '__construct' ) {
                    $frame = $traceFrame;
                }
            }

            $this->assertNotNull($frame, "The trace must go through AbstractBaseCommand::__construct()");
            $this->assertArrayHasKey('args', $frame, 'The trace must carry the arguments, or this test proves nothing');
            $this->assertInstanceOf(SensitiveParameterValue::class, $frame['args'][0]);

        } finally {

            if( $ignoreArgs !== false ) {
                ini_set('zend.exception_ignore_args', $ignoreArgs);
            }
        }
    }


    protected function runCommand(AbstractBaseCommand $command, array $arrInput) : array
    {
        $output     = new BufferedOutput();
        $exitCode   = $command->run(new ArrayInput($arrInput), $output);

        return [$exitCode, $output->fetch()];
    }
}


#[AsCommand(name: 'test-invokable')]
class InvokableTestCommand extends AbstractBaseCommand
{
    protected bool $allowDryRunOpt  = true;
    protected bool $allowIdOpt      = true;

    public array $arrSeen = [];


    public function __invoke(
        #[Argument('The name')] string $name,
        #[Option('Be loud')] bool $loud = false,
        #[Option('Some tags', 'tag')] array $tags = []
    ) : int
    {
        $this->arrSeen = [
            'name' => $name, 'loud' => $loud, 'tags' => $tags, 'dryRun' => $this->isDryRun(true), 'id' => $this->getCliId()
        ];

        $this->fxOK('INVOKABLE BODY');
        return $this->endWithSuccess();
    }
}


#[AsCommand(name: 'test-execute')]
class ExecuteTestCommand extends AbstractBaseCommand
{
    protected bool $allowDryRunOpt = true;

    public array $arrSeen = [];


    #[\Override]
    protected function configure() : void
    {
        parent::configure();
        $this->addOption('own', null, InputOption::VALUE_NONE, 'Its own option');
    }


    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output) : int
    {
        parent::execute($input, $output);
        $this->arrSeen = ['dryRun' => $this->isDryRun(true), 'own' => $this->getCliOption('own')];
        return $this->endWithSuccess();
    }
}


#[AsCommand(name: 'test-execute-and-invoke')]
class ExecuteAndInvokeTestCommand extends AbstractBaseCommand
{
    public string $ran = '';


    public function __invoke(#[Option] bool $ignored = false) : int
    {
        $this->ran = '__invoke';
        return $this->endWithSuccess();
    }


    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output) : int
    {
        parent::execute($input, $output);
        $this->ran = 'execute';
        return $this->endWithSuccess();
    }
}


#[AsCommand(name: 'test-lock')]
class LockTestCommand extends AbstractBaseCommand
{
    public function __invoke() : int { return $this->endWithSuccess(); }
}


#[AsCommand(name: 'test-throwing')]
class ThrowingTestCommand extends AbstractBaseCommand
{
    #[\Override]
    protected function configure() : void
    {
        parent::configure();
        throw new RuntimeException('Thrown while AbstractBaseCommand::__construct() is on the stack');
    }
}
