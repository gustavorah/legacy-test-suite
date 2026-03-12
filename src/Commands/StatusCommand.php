<?php

declare(strict_types=1);

namespace LegacyTestSuite\Commands;

use LegacyTestSuite\Core\ConfigManager;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class StatusCommand extends Command
{
    protected static $defaultName = 'status';
    protected static $defaultDescription = 'Show overall status of modules, submodules and tests';

    protected function configure(): void
    {
        $this->setName('status')
            ->setDescription('Show overall status of modules, submodules and tests');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Legacy Test Suite - Status');

        $config = new ConfigManager();

        try {
            $config->load();
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $modules = $config->getModules();
        $totalModules = count($modules);
        $enabledModules = 0;
        $disabledModules = 0;
        $totalSubmodules = 0;
        $enabledSubmodules = 0;
        $totalTests = 0;

        $rows = [];
        foreach ($modules as $name => $module) {
            $enabled = (bool) ($module['enabled'] ?? true);
            $tests = (array) ($module['tests'] ?? []);
            $submodules = (array) ($module['submodules'] ?? []);
            $testCount = count($tests);

            if ($enabled) {
                $enabledModules++;
            } else {
                $disabledModules++;
            }
            $totalTests += $testCount;

            $rows[] = [
                "<options=bold>{$name}</>",
                $enabled ? '<info>enabled</info>' : '<comment>disabled</comment>',
                (string) $testCount,
                (string) count($submodules),
            ];

            foreach ($submodules as $subName => $sub) {
                $subEnabled = (bool) ($sub['enabled'] ?? true);
                $subTests = count((array) ($sub['tests'] ?? []));
                $totalSubmodules++;
                $totalTests += $subTests;
                if ($subEnabled) {
                    $enabledSubmodules++;
                }

                $rows[] = [
                    "  └─ {$subName}",
                    $subEnabled ? '<info>enabled</info>' : '<comment>disabled</comment>',
                    (string) $subTests,
                    '',
                ];
            }
        }

        $io->table(['Module / Submodule', 'Status', 'Tests', 'Submodules'], $rows);

        $io->definitionList(
            ['Total modules' => (string) $totalModules],
            ['Enabled modules' => "<info>{$enabledModules}</info>"],
            ['Disabled modules' => "<comment>{$disabledModules}</comment>"],
            ['Total submodules' => (string) $totalSubmodules],
            ['Enabled submodules' => "<info>{$enabledSubmodules}</info>"],
            ['Total tests' => (string) $totalTests],
            ['Config file' => $config->getConfigFile()],
            ['PHPUnit binary' => $config->getPhpunitBinary()]
        );

        return Command::SUCCESS;
    }
}
