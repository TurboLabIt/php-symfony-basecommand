<?php
namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TurboLabIt\BaseCommand\Command\AbstractBaseCommand;


#[AsCommand(name: 'Example', description: '...')]
class ExampleCommand extends AbstractBaseCommand
{
    // 💡 define your own specific --option(s)
    //const CLI_OPT_MY_OPT = "my-opt";

    // 💡 set your `$allow` options: https://github.com/TurboLabIt/php-symfony-basecommand/blob/main/src/Traits/CliOptionsTrait.php
    //protected bool $allowParallelExec     = ????;
    //protected bool $allowDryRunOpt        = ????;
    //protected bool $allowBlockMessagesOpt = ????;
    //protected bool $allowIdOpt            = ????;
    //protected bool $allowNoDownloadOpt    = ????;
    //protected bool $allowLangOpt          = ????;
    //protected bool $langOptIsMandatory    = ????;


    public function __construct(array $arrConfig = [])
    {
        parent::__construct($arrConfig);
        // 💡 inject your own dependencies
    }


    protected function configure() : void
    {
        parent::configure();
        // 💡 add your own specific option(s)
        //$this->addOption(static::CLI_OPT_MY_OPT, null, InputOption::VALUE_NONE, 'Text description');
    }


    protected function execute(InputInterface $input, OutputInterface $output) : int
    {
        parent::execute($input, $output);
        // 💡 see https://github.com/TurboLabIt/php-symfony-basecommand/blob/main/src/Command/AbstractBaseCommand.php


        $this->fxTitle("Doing things...");
        // ...
        $this->fxOK();
        // 💡 see other output functions here: https://github.com/TurboLabIt/php-symfony-basecommand/blob/main/src/Traits/BashFxDirectTrait.php


        // 💡 the **smallest** section of data-changing ops must be wrapped like this
        $this->fxTitle("Changing some data...");
        if( $this->isNotDryRun() ) {

          // ...
          $this->fxInfo("Some minor detail you should know");
          $this->fxOK();
        }


        // 💡 the **smallest** section of email/message-sending ops must be wrapped like this
        $this->fxTitle("Sending the report to the manager...");
        if( $this->isSendingMessageAllowed() ) {

          // ...
          $this->fxInfo("Some minor detail you should know");
          $this->fxOK();
        }


        // 💡 you can fail-exit the application like this
        // (endWithError() always throws, so there is nothing to `return`)
        //if( $somethingIsWrong ) {
        //  $this->endWithError("Say here what went wrong");
        //}


        // 💡 you can access your own option(s) like this
        //$myCustomAdditionalOpt = $this->getCliOption(static::CLI_OPT_MY_OPT);
        //if($myCustomAdditionalOpt) {
        //  // ...
        //}


        // 💡 process data
        $this->fxTitle("Processing data...");
        $arrData = [];
        $this->processItems($arrData, [$this, 'processOne'], null, [$this, 'buildOnItemTitle']);


        // 💡 the last op must be this
        return $this->endWithSuccess();
    }


    protected function buildOnItemTitle($key, $item) : string
    {
        //return "[$key] " . $item->getSomething() . " <" . $item->getSomethingElse() . ">";
        return "[$key]";
    }


    protected function processOne($key, $item, string $title) : void
    {
        //...
    }
}
