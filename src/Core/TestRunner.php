<?php

declare(strict_types=1);

namespace LegacyTestSuite\Core;

use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

class TestRunner
{
    private ConfigManager $config;
    private XmlGenerator $xmlGenerator;
    private string $workingDirectory;

    public function __construct(ConfigManager $config, XmlGenerator $xmlGenerator, string $workingDirectory = '')
    {
        $this->config = $config;
        $this->xmlGenerator = $xmlGenerator;
        $this->workingDirectory = $workingDirectory !== ''
            ? $workingDirectory
            : (string) getcwd();
    }

    /**
     * Run tests for a specific module.
     */
    public function runModule(string $moduleName, OutputInterface $output): int
    {
        $module = $this->config->getModule($moduleName);

        if ($module === null) {
            throw new RuntimeException("Module '{$moduleName}' does not exist.");
        }

        return $this->execute([$moduleName => $module], $output);
    }

    /**
     * Run all enabled modules.
     */
    public function runAll(OutputInterface $output): int
    {
        $modules = $this->config->getEnabledModules();

        if (empty($modules)) {
            $output->writeln('<comment>No enabled modules found.</comment>');
            return 0;
        }

        return $this->execute($modules, $output);
    }

    /**
     * @param array<string, mixed> $modules
     */
    private function execute(array $modules, OutputInterface $output): int
    {
        $binary = $this->config->getPhpunitBinary();
        $binaryPath = $this->workingDirectory . DIRECTORY_SEPARATOR . $binary;

        if (!file_exists($binaryPath)) {
            throw new RuntimeException(
                "PHPUnit binary not found: {$binaryPath}\n" .
                "Install it with: composer require --dev phpunit/phpunit"
            );
        }

        $xmlPath = $this->xmlGenerator->generate($modules, $binary);
        $output->writeln("<info>Generated temporary XML: {$xmlPath}</info>");

        $command = sprintf(
            '%s --configuration %s',
            escapeshellarg($binaryPath),
            escapeshellarg($xmlPath)
        );

        $output->writeln("<comment>Running: {$command}</comment>");
        $output->writeln('');

        passthru($command, $exitCode);

        $this->xmlGenerator->cleanup();
        $output->writeln('');
        $output->writeln('<info>Temporary XML file removed.</info>');

        return (int) $exitCode;
    }
}
