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
    protected static $defaultDescription = 'Run PHPUnit tests for a module or all enabled modules';

    protected function configure(): void
    {
        $this->setName('run')
            ->setDescription('Run PHPUnit tests for a module or all enabled modules')
            ->addArgument('module', InputArgument::OPTIONAL, 'Module name to run')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Run all enabled modules');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $moduleName = $input->getArgument('module');
        $runAll = (bool) $input->getOption('all');

        if ($moduleName === null && !$runAll) {
            $io->error("Specify a module name or use --all to run all enabled modules.");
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
                $io->section('Running all enabled modules');
                return $runner->runAll($output);
            }

            $io->section("Running module: {$moduleName}");
            return $runner->runModule((string) $moduleName, $output);
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
