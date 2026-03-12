<?php

declare(strict_types=1);

namespace LegacyTestSuite\Commands;

use LegacyTestSuite\Core\ConfigManager;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ListCommand extends Command
{
    protected static $defaultName = 'list';
    protected static $defaultDescription = 'List all modules and their tests';

    protected function configure(): void
    {
        $this->setName('list')
            ->setDescription('List all modules and their tests');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Legacy Test Suite - Modules');

        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $modules = $config->getModules();

        if (empty($modules)) {
            $io->warning('No modules configured. Use "module:add" to create one.');
            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($modules as $name => $module) {
            $enabled = (bool) ($module['enabled'] ?? true);
            $testCount = count((array) ($module['tests'] ?? []));
            $rows[] = [
                $name,
                $enabled ? '<info>✓ enabled</info>' : '<comment>✗ disabled</comment>',
                (string) $testCount,
                (string) ($module['description'] ?? ''),
                (string) ($module['directory'] ?? ''),
            ];
        }

        $io->table(['Module', 'Status', 'Tests', 'Description', 'Directory'], $rows);

        foreach ($modules as $name => $module) {
            $tests = (array) ($module['tests'] ?? []);
            if (empty($tests)) {
                continue;
            }
            $io->section("Tests in module: {$name}");
            foreach ($tests as $test) {
                $io->writeln("  • {$test}");
            }
        }

        return Command::SUCCESS;
    }
}
