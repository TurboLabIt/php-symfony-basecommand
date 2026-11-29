# Symfony BaseCommand

An extension of Symfony Console Command to build your own CLI commands better and faster.

<p align="center">
  <img src="https://i.postimg.cc/FHBfDbJN/z-Shot-1673219261.png" />
</p>


## 🚀 Start your project (without Symfony)

If you are building a simple command and don't want the whole Symfony framework:

````shell
composer init

````

Install the package (see: [Install it with composer](https://github.com/TurboLabIt/php-symfony-basecommand#-install-it-with-composer))

Use this template to generate a `MyApp.php` bootstrap file:

````php
<?php
use MyVendorName\MyApp\MyAppNameCommand;
use TurboLabIt\BaseCommand\Command\AbstractBaseCommand;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

require __DIR__ . '/vendor/autoload.php';

$arrCmdArguments = [
    MyAppNameCommand::CLI_ARG_MY_ARG => $argv[1],
    // 💡 https://github.com/TurboLabIt/php-symfony-basecommand/blob/main/src/Traits/CliOptionsTrait.php
    "--" . \TurboLabIt\BaseCommand\Service\Options::CLI_OPT_DRY_RUN         => true,
    //"--" . \TurboLabIt\BaseCommand\Service\Options::CLI_OPT_BLOCK_MESSAGES  => true,
];

( new MyAppNameCommand() )
    ->setName('MyAppName')
    ->run(new ArrayInput($arrCmdArguments), new ConsoleOutput());

````

Add a `run.sh` for easier execution:

````shell
#!/usr/bin/env bash

## https://github.com/TurboLabIt/webstackup/blob/master/script/base.sh
source "/usr/local/turbolab.it/webstackup/script/base.sh"
fxHeader "🚀 My App"
EXPECTED_USER=$(logname)

cd $PROJECT_DIR

wsuComposer install

php MyApp.php MyArg1

fxEndFooter

````


## 📦 Install it with composer

````bash
symfony composer config repositories.turbolabit/php-symfony-basecommand git https://github.com/TurboLabIt/php-symfony-basecommand.git
symfony composer require turbolabit/php-symfony-basecommand:dev-main

````


## 🚀 A template for your own Command

You can now use this template to build your own CLI app.

```php
<?php declare(strict_types=1);
namespace App\Command;

use TurboLabIt\BaseCommand\Command\AbstractBaseCommand;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;


#[AsCommand(name: 'MyCommand')]
class MyCommand extends AbstractBaseCommand
{
    // 💡 define your own specific --option(s): a constant keeps the name when the parameter is renamed
    const CLI_OPT_MY_OPT = "my-opt";

    // 💡 set your `$allow` options: https://github.com/TurboLabIt/php-symfony-basecommand/blob/main/src/Traits/CliOptionsTrait.php
    protected bool $allowParallelExec     = ????;
    protected bool $allowDryRunOpt        = ????;
    protected bool $allowBlockMessagesOpt = ????;
    protected bool $allowIdOpt            = ????;
    protected bool $allowNoDownloadOpt    = ????;
    protected bool $allowLangOpt          = ????;
    protected bool $langOptIsMandatory    = ????;
    
    
    public function __construct(array $arrConfig = [])
    {
        parent::__construct($arrConfig);
        // 💡 inject your own dependencies
    }


    // 💡 your own argument(s) and option(s) are parameters of __invoke() (Symfony 7.3+), next to the standard ones above
    public function __invoke(
        #[Argument('Text description')] string $myArg,
        #[Option('Text description', self::CLI_OPT_MY_OPT)] bool $myOpt = false
    ) : int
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
        
        
        $this->fxTitle("Processing data...");
        foreach($this->arrData as $item) {
          
          $id = $item->getId();
          
          // 💡 use a guard clause to exclude IDs
          if( !$this->isIdFilterMatch($id) ) {
            continue;
          }
          
          // ...
        }


        // 💡 you can fail-exit the application like this (endWithError() always throws: nothing to `return`)
        if( $somethingIsWrong ) {
          $this->endWithError("Say here what went wrong");
        }


        // 💡 your own argument(s) and option(s) are the parameters of __invoke()
        if($myOpt) {
          // ...
        }


        // 💡 the last op must be this
        return $this->endWithSuccess();
    }
}

````

💡 A command can also override `execute()`, as before Symfony 7.3: it must call `parent::execute($input, $output);` first
and add its own options in `configure()`, after `parent::configure();`. A command with an `execute()` of its own runs it,
even if it has an `__invoke()` too.


## 🧪 Test it

````bash
git clone git@github.com:TurboLabIt/php-symfony-basecommand.git
cd php-symfony-basecommand
clear && bash scripts/test-runner.sh

````
