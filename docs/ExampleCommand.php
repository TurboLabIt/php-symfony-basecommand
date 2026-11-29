<?php
namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Helper\ProgressBar;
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


    // 💡 your own argument(s) and option(s) are parameters of __invoke() (Symfony 7.3+), next to the standard ones above:
    //    #[Argument('Text description')] string $myArg, #[Option('Text description', self::CLI_OPT_MY_OPT)] bool $myOpt = false
    // 💡 or override execute(), as before Symfony 7.3: call `parent::execute($input, $output);` first, and add your own
    //    option(s) in configure(), after `parent::configure();`
    public function __invoke(/*#[Option('Text description', self::CLI_OPT_MY_OPT)] bool $myOpt = false*/) : int
    {
        // 💡 the command has already started: see https://github.com/TurboLabIt/php-symfony-basecommand/blob/main/src/Command/AbstractBaseCommand.php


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


        // 💡 your own option(s) are the parameters of __invoke()
        //if($myOpt) {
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
