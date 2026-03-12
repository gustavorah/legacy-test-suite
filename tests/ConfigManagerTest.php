<?php

declare(strict_types=1);

namespace LegacyTestSuite\Tests;

use InvalidArgumentException;
use LegacyTestSuite\Core\ConfigManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ConfigManagerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/legacy-test-suite-' . uniqid();
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        $configFile = $this->tempDir . '/legacy-tests.json';
        if (file_exists($configFile)) {
            unlink($configFile);
        }
        rmdir($this->tempDir);
    }

    public function testInitCreatesConfigFile(): void
    {
        $config = new ConfigManager($this->tempDir);
        $this->assertFalse($config->exists());

        $config->init();

        $this->assertTrue($config->exists());
        $this->assertFileExists($config->getConfigFile());
    }

    public function testInitThrowsIfAlreadyExists(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();

        $this->expectException(RuntimeException::class);
        $config->init();
    }

    public function testLoadThrowsIfFileNotFound(): void
    {
        $config = new ConfigManager($this->tempDir);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/not found/');
        $config->load();
    }

    public function testAddAndGetModule(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('financeiro', [
            'enabled' => true,
            'description' => 'Módulo financeiro',
            'directory' => 'tests/financeiro',
            'tests' => [],
        ]);

        $module = $config->getModule('financeiro');
        $this->assertNotNull($module);
        $this->assertSame('Módulo financeiro', $module['description']);
        $this->assertTrue($module['enabled']);
    }

    public function testAddModuleThrowsIfAlreadyExists(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('estoque', ['enabled' => true, 'description' => '', 'directory' => 'tests/estoque', 'tests' => []]);

        $this->expectException(InvalidArgumentException::class);
        $config->addModule('estoque', ['enabled' => true, 'description' => '', 'directory' => 'tests/estoque', 'tests' => []]);
    }

    public function testRemoveModule(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('vendas', ['enabled' => true, 'description' => '', 'directory' => 'tests/vendas', 'tests' => []]);
        $this->assertTrue($config->hasModule('vendas'));

        $config->removeModule('vendas');
        $this->assertFalse($config->hasModule('vendas'));
    }

    public function testRemoveModuleThrowsIfNotExists(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $this->expectException(InvalidArgumentException::class);
        $config->removeModule('nao-existe');
    }

    public function testAddTest(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('financeiro', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro', 'tests' => []]);
        $config->addTest('financeiro', 'CalculoJurosTest');

        $module = $config->getModule('financeiro');
        $this->assertContains('CalculoJurosTest', $module['tests']);
    }

    public function testAddTestThrowsIfDuplicate(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('financeiro', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro', 'tests' => []]);
        $config->addTest('financeiro', 'CalculoJurosTest');

        $this->expectException(InvalidArgumentException::class);
        $config->addTest('financeiro', 'CalculoJurosTest');
    }

    public function testRemoveTest(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('financeiro', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro', 'tests' => []]);
        $config->addTest('financeiro', 'BoletoTest');
        $config->removeTest('financeiro', 'BoletoTest');

        $module = $config->getModule('financeiro');
        $this->assertNotContains('BoletoTest', $module['tests']);
    }

    public function testEnableDisableModule(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('estoque', ['enabled' => true, 'description' => '', 'directory' => 'tests/estoque', 'tests' => []]);

        $config->disableModule('estoque');
        $module = $config->getModule('estoque');
        $this->assertFalse($module['enabled']);

        $config->enableModule('estoque');
        $module = $config->getModule('estoque');
        $this->assertTrue($module['enabled']);
    }

    public function testGetEnabledModulesFiltersDisabled(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('ativo', ['enabled' => true, 'description' => '', 'directory' => 'tests/ativo', 'tests' => []]);
        $config->addModule('inativo', ['enabled' => false, 'description' => '', 'directory' => 'tests/inativo', 'tests' => []]);

        $enabled = $config->getEnabledModules();
        $this->assertArrayHasKey('ativo', $enabled);
        $this->assertArrayNotHasKey('inativo', $enabled);
    }

    public function testConfigPersistsAfterReload(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $config->addModule('persistencia', ['enabled' => true, 'description' => 'Teste de persistência', 'directory' => 'tests/p', 'tests' => ['FooTest']]);

        $config2 = new ConfigManager($this->tempDir);
        $config2->load();

        $module = $config2->getModule('persistencia');
        $this->assertNotNull($module);
        $this->assertSame('Teste de persistência', $module['description']);
        $this->assertContains('FooTest', $module['tests']);
    }
}
