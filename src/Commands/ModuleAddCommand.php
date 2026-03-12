<?php

declare(strict_types=1);

namespace LegacyTestSuite\Commands;

use InvalidArgumentException;
use LegacyTestSuite\Core\ConfigManager;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ModuleAddCommand extends Command
{
    protected static $defaultName = 'module:add';
    protected static $defaultDescription = 'Add a new module to the configuration';

    protected function configure(): void
    {
        $this->setName('module:add')
            ->setDescription('Add a new module to the configuration')
            ->addArgument('name', InputArgument::REQUIRED, 'Module name')
            ->addOption('description', 'd', InputOption::VALUE_OPTIONAL, 'Module description', '')
            ->addOption('directory', null, InputOption::VALUE_OPTIONAL, 'Tests directory (defaults to tests/<name>)', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = (string) $input->getArgument('name');
        $description = (string) $input->getOption('description');
        $directory = (string) $input->getOption('directory');

        if ($directory === '') {
            $directory = 'tests/' . $name;
        }

        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        try {
            $config->addModule($name, [
                'enabled' => true,
                'description' => $description,
                'directory' => $directory,
                'tests' => [],
            ]);
            $io->success("Module '{$name}' added successfully.");
            $io->table(['Field', 'Value'], [
                ['Name', $name],
                ['Description', $description ?: '(none)'],
                ['Directory', $directory],
                ['Status', 'enabled'],
            ]);
            return Command::SUCCESS;
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
