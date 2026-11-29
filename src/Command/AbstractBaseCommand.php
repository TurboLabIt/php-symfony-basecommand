<?php
/**
 * BaseCommand by TurboLab.it
 * @see https://github.com/TurboLabIt/php-symfony-basecommand
 */
namespace TurboLabIt\BaseCommand\Command;

use ReflectionMethod;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use TurboLabIt\BaseCommand\Service\DateMagician;
use TurboLabIt\BaseCommand\Service\Mailer;
use TurboLabIt\BaseCommand\Traits\BashFxDirectTrait;
use TurboLabIt\BaseCommand\Traits\EnvTrait;
use TurboLabIt\BaseCommand\Traits\ProjectDirDirectTrait;
use TurboLabIt\BaseCommand\Traits\CliOptionsTrait;
use TurboLabIt\BaseCommand\Traits\CliArgumentsTrait;
use TurboLabIt\BaseCommand\Traits\HeaderFooterTrait;
use TurboLabIt\BaseCommand\Traits\SpreadsheetTrait;
use TurboLabIt\BaseCommand\Traits\TempWorkDirTrait;
use TurboLabIt\BaseCommand\Traits\CsvHandlerTrait;
use Symfony\Component\Console\Command\LockableTrait;
use TurboLabIt\BaseCommand\Traits\IteratorTrait;
use TurboLabIt\BaseCommand\Traits\ParsingTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TurboLabIt\BaseCommand\Service\BashFx;
use TurboLabIt\BaseCommand\Service\ItemStringify;


/**
 * 💡 Two ways to write the command, both getting the same start (header, memory limit, autoInit(), options check,
 * messages check) and the same end (`return $this->endWithSuccess();`):
 *
 * - invokable (Symfony 7.3+): a public __invoke() that returns the exit code, with its own arguments and options as
 *   #[Argument] and #[Option] parameters, next to the standard ones of CliOptionsTrait
 * - execute(): it must call `parent::execute($input, $output);` first; its own options go in configure()
 *
 * A command with an execute() of its own runs it, even if it has an __invoke() too.
 */
abstract class AbstractBaseCommand extends Command
{
    const WARNING = 9;

    use BashFxDirectTrait, ProjectDirDirectTrait, CliOptionsTrait, CliArgumentsTrait, HeaderFooterTrait, TempWorkDirTrait,
    CsvHandlerTrait, LockableTrait, IteratorTrait, ParsingTrait, EnvTrait, SpreadsheetTrait;

    protected DateMagician $dateMagician;

    protected InputInterface $input;
    protected OutputInterface $output;
    protected SymfonyStyle $io;

    protected array $arrReport = [];


    public function __construct(
        #[\SensitiveParameter] protected array $arrConfig = [],
        protected ?BashFx $bashFx = null, protected ?ItemStringify $itemStringify = null
    )
    {
        parent::__construct();
        $this->bashFx           = $bashFx ?? (new BashFx());
        $this->itemStringify    = $itemStringify ?? (new ItemStringify());
        $this->dateMagician     = new DateMagician();

        $this->configureInvokable();
    }


    /**
     * Symfony runs an invokable command through its own wrapper (setCode()), which reads the #[Argument] and #[Option]
     * parameters of __invoke(). It adds them only to an empty definition, and configure() has already added the
     * standard options to this one: they are read into the definition of a command of their own, then added here
     */
    protected function configureInvokable() : static
    {
        if( !$this->isInvokable() ) {
            return $this;
        }

        $invokableDefinition = (new Command())->setCode( $this(...) )->getDefinition();

        // taken before setCode(): with the code set, Symfony would fill an empty definition itself, and twice is an error
        $definition = $this->getDefinition();
        $this->setCode( $this(...) );

        $definition->addArguments( $invokableDefinition->getArguments() );
        $definition->addOptions( $invokableDefinition->getOptions() );

        return $this;
    }


    /**
     * Symfony's own test (Command::__construct()), with this class in place of Command: an __invoke(), and no execute()
     * of its own
     */
    protected function isInvokable() : bool
    {
        return is_callable($this) && (new ReflectionMethod($this, 'execute'))->class === self::class;
    }


    #[\Override]
    public function run(InputInterface $input, OutputInterface $output) : int
    {
        try {
            return parent::run($input, $output);

        } finally {

            // the lock goes when the command is freed: at once for an execute() command, only when PHP's garbage collector
            // runs for an invokable one, which references Symfony's wrapper of its __invoke() and is referenced by it.
            // A second instance in the same process (the next test, as a rule) would find it still locked
            if( $this->isInvokable() ) {
                $this->release();
            }
        }
    }


    #[\Override]
    protected function initialize(InputInterface $input, OutputInterface $output) : void
    {
        parent::initialize($input, $output);

        // 💡 Symfony runs an invokable command's __invoke() in place of execute(), so it starts here: before interact()
        // and the check of the required arguments, which execute() comes after. An extending class that overrides
        // initialize() must call `parent::initialize($input, $output);`
        if( $this->isInvokable() ) {
            $this->startCommand($input, $output);
        }
    }


    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output) : int
    {
        // 💡 the extending class must `parent::execute($input, $output)`;
        $this->startCommand($input, $output);

        return static::SUCCESS;
        // 💡 the extending class must `return $this->endWithSuccess();`
    }


    protected function startCommand(InputInterface $input, OutputInterface $output) : static
    {
        $this->input    = $input;
        $this->output   = $output;
        $this->io       = $this->bashFx->setIo($input, $output);

        $this->showStart();

        ini_set('memory_limit', -1);

        return
            $this
                ->autoInit()
                ->checkOptions()
                ->checkEmailSending();
    }


    protected function autoInit() : static
    {
        return $this;
    }


    protected function checkEmailSending() : static
    {
        if( !$this->allowBlockMessagesOpt && !$this->allowSendMessagesOpt ) {
            return $this;
        }

        $sendingIsAllowed =
            $this
                ->fxTitle("📨 Messages sending status")
                ->isSendingMessageAllowed();

        if( !empty($this->mailer) && $this->mailer instanceof Mailer ) {
            $this->mailer->block( !$sendingIsAllowed );
        }

        return $this;
    }
}
