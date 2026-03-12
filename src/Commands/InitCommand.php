<?php

declare(strict_types=1);

namespace LegacyTestSuite\Commands;

use LegacyTestSuite\Core\ConfigManager;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class InitCommand extends Command
{
    protected static $defaultName = 'init';
    protected static $defaultDescription = 'Initialize legacy-tests.json in the current project';

    protected function configure(): void
    {
        $this->setName('init')
            ->setDescription('Initialize legacy-tests.json in the current project');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Legacy Test Suite - Init');

        $config = new ConfigManager();

        try {
            $config->init();
            $io->success("Configuration file created: {$config->getConfigFile()}");
            $io->text([
                'Next steps:',
                '  1. Add a module: legacy-test module:add <name> --description="..."',
                '  2. Add a test:   legacy-test add <module> <TestClass>',
                '  3. Run tests:    legacy-test run <module>',
            ]);
            return Command::SUCCESS;
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }
}
