<?php

declare(strict_types=1);

namespace LegacyTestSuite\Core;

use RuntimeException;

class XmlGenerator
{
    private const OUTPUT_FILE = '.legacy-test-phpunit.xml';

    private string $workingDirectory;

    public function __construct(string $workingDirectory = '')
    {
        $this->workingDirectory = $workingDirectory !== ''
            ? $workingDirectory
            : (string) getcwd();
    }

    public function getOutputPath(): string
    {
        return rtrim($this->workingDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . self::OUTPUT_FILE;
    }

    /**
     * Generate a temporary phpunit.xml from enabled modules.
     *
     * @param array<string, mixed> $modules
     * @param string $phpunitBinary
     */
    public function generate(array $modules, string $phpunitBinary = 'vendor/bin/phpunit'): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $phpunit = $dom->createElement('phpunit');
        $phpunit->setAttribute('bootstrap', 'vendor/autoload.php');
        $dom->appendChild($phpunit);

        $testsuites = $dom->createElement('testsuites');
        $phpunit->appendChild($testsuites);

        foreach ($modules as $name => $module) {
            $suite = $dom->createElement('testsuite');
            $suite->setAttribute('name', (string) $name);

            $directory = (string) ($module['directory'] ?? '');
            $tests = (array) ($module['tests'] ?? []);

            if (!empty($tests)) {
                foreach ($tests as $test) {
                    $file = $dom->createElement('file');
                    $file->appendChild(
                        $dom->createTextNode($directory . '/' . $test . '.php')
                    );
                    $suite->appendChild($file);
                }
            } else {
                $dir = $dom->createElement('directory');
                $dir->appendChild($dom->createTextNode($directory));
                $suite->appendChild($dir);
            }

            $testsuites->appendChild($suite);
        }

        $outputPath = $this->getOutputPath();
        $xml = $dom->saveXML();

        if ($xml === false) {
            throw new RuntimeException("Failed to generate XML content.");
        }

        if (file_put_contents($outputPath, $xml) === false) {
            throw new RuntimeException("Failed to write XML file: {$outputPath}");
        }

        return $outputPath;
    }

    public function cleanup(): void
    {
        $path = $this->getOutputPath();
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
