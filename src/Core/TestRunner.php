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
     * Run tests for a target expressed as "module" or "module/submodule".
     */
    public function runModule(string $target, OutputInterface $output): int
    {
        if (strpos($target, '/') !== false) {
            [$moduleName, $subName] = explode('/', $target, 2);
            $sub = $this->config->getSubmodule($moduleName, $subName);

            if ($sub === null) {
                throw new RuntimeException(
                    "Submodule '{$subName}' does not exist in module '{$moduleName}'."
                );
            }

            return $this->execute([$target => $sub], $output);
        }

        $suites = $this->config->getSuitesForModule($target);
        return $this->execute($suites, $output);
    }

    /**
     * Run all enabled modules and their enabled submodules.
     */
    public function runAll(OutputInterface $output): int
    {
        $suites = $this->config->getEnabledSuites();

        if (empty($suites)) {
            $output->writeln('<comment>No enabled modules found.</comment>');
            return 0;
        }

        return $this->execute($suites, $output);
    }

    /**
     * @param array<string, mixed> $suites
     */
    private function execute(array $suites, OutputInterface $output): int
    {
        $binary = $this->config->getPhpunitBinary();
        $binaryPath = $this->workingDirectory . DIRECTORY_SEPARATOR . $binary;

        if (!file_exists($binaryPath)) {
            throw new RuntimeException(
                "PHPUnit binary not found: {$binaryPath}\n" .
                "Install it with: composer require --dev phpunit/phpunit"
            );
        }

        $xmlPath = $this->xmlGenerator->generate($suites, $binary);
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
