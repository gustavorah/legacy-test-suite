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
    protected static $defaultDescription = 'List all modules, submodules and their tests';

    protected function configure(): void
    {
        $this->setName('list')
            ->setDescription('List all modules, submodules and their tests');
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
            $submodules = (array) ($module['submodules'] ?? []);
            $subCount = count($submodules);

            $rows[] = [
                "<options=bold>{$name}</>",
                $enabled ? '<info>✓ enabled</info>' : '<comment>✗ disabled</comment>',
                (string) $testCount,
                (string) $subCount,
                (string) ($module['description'] ?? ''),
                (string) ($module['directory'] ?? ''),
            ];

            foreach ($submodules as $subName => $sub) {
                $subEnabled = (bool) ($sub['enabled'] ?? true);
                $subTestCount = count((array) ($sub['tests'] ?? []));
                $rows[] = [
                    "  └─ {$subName}",
                    $subEnabled ? '<info>✓ enabled</info>' : '<comment>✗ disabled</comment>',
                    (string) $subTestCount,
                    '',
                    (string) ($sub['description'] ?? ''),
                    (string) ($sub['directory'] ?? ''),
                ];
            }
        }

        $io->table(['Module / Submodule', 'Status', 'Tests', 'Submodules', 'Description', 'Directory'], $rows);

        foreach ($modules as $name => $module) {
            $tests = (array) ($module['tests'] ?? []);
            $submodules = (array) ($module['submodules'] ?? []);

            if (!empty($tests) || !empty($submodules)) {
                $io->section("Module: {$name}");
            }

            foreach ($tests as $test) {
                $io->writeln("  • {$test}");
            }

            foreach ($submodules as $subName => $sub) {
                $subTests = (array) ($sub['tests'] ?? []);
                if (empty($subTests)) {
                    continue;
                }
                $io->writeln("  Submodule <options=bold>{$subName}</>");
                foreach ($subTests as $test) {
                    $io->writeln("    • {$test}");
                }
            }
        }

        return Command::SUCCESS;
    }
}
