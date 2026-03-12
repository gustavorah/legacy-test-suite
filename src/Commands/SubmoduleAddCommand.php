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

class SubmoduleAddCommand extends Command
{
    protected static $defaultName = 'submodule:add';
    protected static $defaultDescription = 'Add a submodule to an existing module';

    protected function configure(): void
    {
        $this->setName('submodule:add')
            ->setDescription('Add a submodule to an existing module')
            ->addArgument('module', InputArgument::REQUIRED, 'Parent module name')
            ->addArgument('submodule', InputArgument::REQUIRED, 'Submodule name')
            ->addOption('description', 'd', InputOption::VALUE_OPTIONAL, 'Submodule description', '')
            ->addOption('directory', null, InputOption::VALUE_OPTIONAL, 'Tests directory (defaults to <module-dir>/<submodule>)', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $moduleName = (string) $input->getArgument('module');
        $subName = (string) $input->getArgument('submodule');
        $description = (string) $input->getOption('description');
        $directory = (string) $input->getOption('directory');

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

        if ($directory === '') {
            $module = $config->getModule($moduleName);
            $parentDir = (string) ($module['directory'] ?? "tests/{$moduleName}");
            $directory = $parentDir . '/' . $subName;
        }

        try {
            $config->addSubmodule($moduleName, $subName, [
                'enabled' => true,
                'description' => $description,
                'directory' => $directory,
                'tests' => [],
            ]);

            $io->success("Submodule '{$moduleName}/{$subName}' added successfully.");
            $io->table(['Field', 'Value'], [
                ['Parent module', $moduleName],
                ['Submodule', $subName],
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
