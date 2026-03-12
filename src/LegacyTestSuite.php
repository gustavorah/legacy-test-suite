<?php

declare(strict_types=1);

namespace LegacyTestSuite;

use LegacyTestSuite\Commands\AddCommand;
use LegacyTestSuite\Commands\InitCommand;
use LegacyTestSuite\Commands\ListCommand;
use LegacyTestSuite\Commands\ModuleAddCommand;
use LegacyTestSuite\Commands\ModuleDisableCommand;
use LegacyTestSuite\Commands\ModuleEnableCommand;
use LegacyTestSuite\Commands\ModuleRemoveCommand;
use LegacyTestSuite\Commands\RemoveCommand;
use LegacyTestSuite\Commands\RunCommand;
use LegacyTestSuite\Commands\StatusCommand;
use LegacyTestSuite\Commands\SubmoduleAddCommand;
use LegacyTestSuite\Commands\SubmoduleDisableCommand;
use LegacyTestSuite\Commands\SubmoduleEnableCommand;
use LegacyTestSuite\Commands\SubmoduleRemoveCommand;
use Symfony\Component\Console\Application;

class LegacyTestSuite
{
    private Application $app;

    public function __construct()
    {
        $this->app = new Application('legacy-test-suite', '1.0.0');
        $this->app->addCommands([
            new InitCommand(),
            new AddCommand(),
            new RemoveCommand(),
            new RunCommand(),
            new ListCommand(),
            new StatusCommand(),
            new ModuleAddCommand(),
            new ModuleRemoveCommand(),
            new ModuleEnableCommand(),
            new ModuleDisableCommand(),
            new SubmoduleAddCommand(),
            new SubmoduleRemoveCommand(),
            new SubmoduleEnableCommand(),
            new SubmoduleDisableCommand(),
        ]);
    }

    public function run(): int
    {
        return $this->app->run();
    }
}
