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
    protected static $defaultDescription = 'Show overall status of modules and tests';

    protected function configure(): void
    {
        $this->setName('status')
            ->setDescription('Show overall status of modules and tests');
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
        $enabledCount = 0;
        $disabledCount = 0;
        $totalTests = 0;

        $rows = [];
        foreach ($modules as $name => $module) {
            $enabled = (bool) ($module['enabled'] ?? true);
            $tests = (array) ($module['tests'] ?? []);
            $testCount = count($tests);

            if ($enabled) {
                $enabledCount++;
            } else {
                $disabledCount++;
            }
            $totalTests += $testCount;

            $rows[] = [
                $name,
                $enabled ? '<info>enabled</info>' : '<comment>disabled</comment>',
                (string) $testCount,
            ];
        }

        $io->table(['Module', 'Status', 'Tests'], $rows);

        $io->definitionList(
            ['Total modules' => (string) $totalModules],
            ['Enabled' => "<info>{$enabledCount}</info>"],
            ['Disabled' => "<comment>{$disabledCount}</comment>"],
            ['Total tests' => (string) $totalTests],
            ['Config file' => $config->getConfigFile()],
            ['PHPUnit binary' => $config->getPhpunitBinary()]
        );

        return Command::SUCCESS;
    }
}
