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

class SubmoduleDisableCommand extends Command
{
    protected static $defaultName = 'submodule:disable';
    protected static $defaultDescription = 'Disable a submodule';

    protected function configure(): void
    {
        $this->setName('submodule:disable')
            ->setDescription('Disable a submodule')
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
            $config->disableSubmodule($moduleName, $subName);
            $io->success("Submodule '{$moduleName}/{$subName}' disabled.");
            return Command::SUCCESS;
        } catch (RuntimeException | InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
