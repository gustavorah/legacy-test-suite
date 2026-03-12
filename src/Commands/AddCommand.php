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
    protected static $defaultDescription = 'Add a test class to a module or submodule';

    protected function configure(): void
    {
        $this->setName('add')
            ->setDescription('Add a test class to a module or submodule')
            ->addArgument('target', InputArgument::REQUIRED, 'Module name or "module/submodule"')
            ->addArgument('test', InputArgument::REQUIRED, 'Test class name (without .php extension)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $target = (string) $input->getArgument('target');
        $testName = (string) $input->getArgument('test');
        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        try {
            if (strpos($target, '/') !== false) {
                [$moduleName, $subName] = explode('/', $target, 2);
                $config->addTestToSubmodule($moduleName, $subName, $testName);
                $io->success("Test '{$testName}' added to submodule '{$target}'.");
            } else {
                if (!$config->hasModule($target)) {
                    $io->error("Module '{$target}' does not exist. Create it first with 'module:add'.");
                    return Command::FAILURE;
                }
                $config->addTest($target, $testName);
                $io->success("Test '{$testName}' added to module '{$target}'.");
            }

            return Command::SUCCESS;
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
