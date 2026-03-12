<?php

declare(strict_types=1);

namespace LegacyTestSuite\Commands;

use InvalidArgumentException;
use LegacyTestSuite\Core\ConfigManager;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class AddCommand extends Command
{
    protected static $defaultName = 'add';
    protected static $defaultDescription = 'Add a test class to a module';

    protected function configure(): void
    {
        $this->setName('add')
            ->setDescription('Add a test class to a module')
            ->addArgument('module', InputArgument::REQUIRED, 'Module name')
            ->addArgument('test', InputArgument::REQUIRED, 'Test class name (without .php extension)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $moduleName = (string) $input->getArgument('module');
        $testName = (string) $input->getArgument('test');
        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        if (!$config->hasModule($moduleName)) {
            $io->error("Module '{$moduleName}' does not exist. Create it first with 'module:add'.");
            return Command::FAILURE;
        }

        try {
            $config->addTest($moduleName, $testName);
            $io->success("Test '{$testName}' added to module '{$moduleName}'.");
            return Command::SUCCESS;
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
