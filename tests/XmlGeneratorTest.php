<?php

declare(strict_types=1);

namespace LegacyTestSuite\Tests;

use LegacyTestSuite\Core\XmlGenerator;
use PHPUnit\Framework\TestCase;

class XmlGeneratorTest extends TestCase
{
    private string $tempDir;
    private XmlGenerator $generator;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/legacy-xml-' . uniqid();
        mkdir($this->tempDir, 0777, true);
        $this->generator = new XmlGenerator($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->generator->cleanup();
        if (is_dir($this->tempDir)) {
            rmdir($this->tempDir);
        }
    }

    public function testGenerateCreatesXmlFile(): void
    {
        $modules = [
            'financeiro' => [
                'directory' => 'tests/financeiro',
                'tests' => ['CalculoJurosTest', 'BoletoTest'],
            ],
        ];

        $path = $this->generator->generate($modules);

        $this->assertFileExists($path);
    }

    public function testGeneratedXmlHasCorrectStructure(): void
    {
        $modules = [
            'financeiro' => [
                'directory' => 'tests/financeiro',
                'tests' => ['CalculoJurosTest', 'BoletoTest'],
            ],
        ];

        $path = $this->generator->generate($modules);
        $xml = simplexml_load_file($path);

        $this->assertNotFalse($xml);
        $this->assertSame('phpunit', $xml->getName());
        $this->assertSame('vendor/autoload.php', (string) $xml['bootstrap']);
    }

    public function testGeneratedXmlContainsTestsuites(): void
    {
        $modules = [
            'financeiro' => [
                'directory' => 'tests/financeiro',
                'tests' => ['CalculoJurosTest'],
            ],
            'estoque' => [
                'directory' => 'tests/estoque',
                'tests' => [],
            ],
        ];

        $path = $this->generator->generate($modules);
        $xml = simplexml_load_file($path);

        $this->assertNotFalse($xml);
        $suites = $xml->testsuites->testsuite;
        $this->assertCount(2, $suites);
        $this->assertSame('financeiro', (string) $suites[0]['name']);
        $this->assertSame('estoque', (string) $suites[1]['name']);
    }

    public function testModuleWithTestsUsesFileElements(): void
    {
        $modules = [
            'financeiro' => [
                'directory' => 'tests/financeiro',
                'tests' => ['CalculoJurosTest', 'BoletoTest'],
            ],
        ];

        $path = $this->generator->generate($modules);
        $xml = simplexml_load_file($path);

        $this->assertNotFalse($xml);
        $suite = $xml->testsuites->testsuite[0];
        $files = $suite->file;

        $this->assertCount(2, $files);
        $this->assertSame('tests/financeiro/CalculoJurosTest.php', (string) $files[0]);
        $this->assertSame('tests/financeiro/BoletoTest.php', (string) $files[1]);
    }

    public function testModuleWithoutTestsUsesDirectoryElement(): void
    {
        $modules = [
            'estoque' => [
                'directory' => 'tests/estoque',
                'tests' => [],
            ],
        ];

        $path = $this->generator->generate($modules);
        $xml = simplexml_load_file($path);

        $this->assertNotFalse($xml);
        $suite = $xml->testsuites->testsuite[0];
        $this->assertSame('tests/estoque', (string) $suite->directory);
    }

    public function testCleanupDeletesXmlFile(): void
    {
        $modules = [
            'financeiro' => [
                'directory' => 'tests/financeiro',
                'tests' => [],
            ],
        ];

        $path = $this->generator->generate($modules);
        $this->assertFileExists($path);

        $this->generator->cleanup();
        $this->assertFileDoesNotExist($path);
    }

    public function testGetOutputPath(): void
    {
        $path = $this->generator->getOutputPath();
        $this->assertStringContainsString('.legacy-test-phpunit.xml', $path);
        $this->assertStringStartsWith($this->tempDir, $path);
    }

    public function testEmptyModulesGeneratesEmptyTestsuites(): void
    {
        $path = $this->generator->generate([]);
        $xml = simplexml_load_file($path);

        $this->assertNotFalse($xml);
        $suites = $xml->testsuites->testsuite;
        $this->assertCount(0, $suites);
    }
}
