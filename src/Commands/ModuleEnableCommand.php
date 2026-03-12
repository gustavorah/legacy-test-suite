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

class ModuleEnableCommand extends Command
{
    protected static $defaultName = 'module:enable';
    protected static $defaultDescription = 'Enable a module';

    protected function configure(): void
    {
        $this->setName('module:enable')
            ->setDescription('Enable a module')
            ->addArgument('name', InputArgument::REQUIRED, 'Module name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = (string) $input->getArgument('name');
        $config = new ConfigManager();

        try {
            $config->load();
            $config->enableModule($name);
            $io->success("Module '{$name}' enabled.");
            return Command::SUCCESS;
        } catch (RuntimeException | InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
