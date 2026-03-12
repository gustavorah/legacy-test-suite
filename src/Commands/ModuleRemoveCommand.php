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

class ModuleRemoveCommand extends Command
{
    protected static $defaultName = 'module:remove';
    protected static $defaultDescription = 'Remove a module from the configuration';

    protected function configure(): void
    {
        $this->setName('module:remove')
            ->setDescription('Remove a module from the configuration')
            ->addArgument('name', InputArgument::REQUIRED, 'Module name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = (string) $input->getArgument('name');
        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $module = $config->getModule($name);
        if ($module === null) {
            $io->error("Module '{$name}' does not exist.");
            return Command::FAILURE;
        }

        $testCount = count((array) ($module['tests'] ?? []));

        if (!$io->confirm("Remove module '{$name}' with {$testCount} test(s)?", false)) {
            $io->writeln('<comment>Aborted.</comment>');
            return Command::SUCCESS;
        }

        try {
            $config->removeModule($name);
            $io->success("Module '{$name}' removed successfully.");
            return Command::SUCCESS;
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
