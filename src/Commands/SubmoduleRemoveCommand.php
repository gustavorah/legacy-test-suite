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

class SubmoduleRemoveCommand extends Command
{
    protected static $defaultName = 'submodule:remove';
    protected static $defaultDescription = 'Remove a submodule from a module';

    protected function configure(): void
    {
        $this->setName('submodule:remove')
            ->setDescription('Remove a submodule from a module')
            ->addArgument('module', InputArgument::REQUIRED, 'Parent module name')
            ->addArgument('submodule', InputArgument::REQUIRED, 'Submodule name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $moduleName = (string) $input->getArgument('module');
        $subName = (string) $input->getArgument('submodule');
        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $sub = $config->getSubmodule($moduleName, $subName);
        if ($sub === null) {
            $io->error("Submodule '{$subName}' does not exist in module '{$moduleName}'.");
            return Command::FAILURE;
        }

        $testCount = count((array) ($sub['tests'] ?? []));

        if (!$io->confirm("Remove submodule '{$moduleName}/{$subName}' with {$testCount} test(s)?", false)) {
            $io->writeln('<comment>Aborted.</comment>');
            return Command::SUCCESS;
        }

        try {
            $config->removeSubmodule($moduleName, $subName);
            $io->success("Submodule '{$moduleName}/{$subName}' removed successfully.");
            return Command::SUCCESS;
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
