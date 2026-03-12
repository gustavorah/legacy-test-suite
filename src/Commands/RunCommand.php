<?php

declare(strict_types=1);

namespace LegacyTestSuite\Commands;

use LegacyTestSuite\Core\ConfigManager;
use LegacyTestSuite\Core\TestRunner;
use LegacyTestSuite\Core\XmlGenerator;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class RunCommand extends Command
{
    protected static $defaultName = 'run';
    protected static $defaultDescription = 'Run PHPUnit tests for a module, submodule, or all enabled modules';

    protected function configure(): void
    {
        $this->setName('run')
            ->setDescription('Run PHPUnit tests for a module, submodule, or all enabled modules')
            ->addArgument('target', InputArgument::OPTIONAL, 'Module name or "module/submodule"')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Run all enabled modules and their enabled submodules');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $target = $input->getArgument('target');
        $runAll = (bool) $input->getOption('all');

        if ($target === null && !$runAll) {
            $io->error("Specify a target (module or module/submodule) or use --all.");
            return Command::FAILURE;
        }

        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $xmlGenerator = new XmlGenerator();
        $runner = new TestRunner($config, $xmlGenerator);

        try {
            if ($runAll) {
                $io->section('Running all enabled modules and submodules');
                return $runner->runAll($output);
            }

            $io->section("Running: {$target}");
            return $runner->runModule((string) $target, $output);
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
