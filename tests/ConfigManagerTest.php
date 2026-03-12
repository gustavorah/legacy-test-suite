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

    // -------------------------------------------------------------------------
    // Submodule tests
    // -------------------------------------------------------------------------

    private function configWithModule(string $moduleName = 'financeiro'): ConfigManager
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();
        $config->addModule($moduleName, [
            'enabled' => true,
            'description' => '',
            'directory' => "tests/{$moduleName}",
            'tests' => [],
        ]);
        return $config;
    }

    public function testAddSubmodule(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', [
            'enabled' => true,
            'description' => 'Relatórios',
            'directory' => 'tests/financeiro/relatorios',
            'tests' => [],
        ]);

        $this->assertTrue($config->hasSubmodule('financeiro', 'relatorios'));
        $sub = $config->getSubmodule('financeiro', 'relatorios');
        $this->assertNotNull($sub);
        $this->assertSame('Relatórios', $sub['description']);
    }

    public function testAddSubmoduleThrowsIfDuplicate(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro/relatorios', 'tests' => []]);

        $this->expectException(InvalidArgumentException::class);
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro/relatorios', 'tests' => []]);
    }

    public function testAddSubmoduleThrowsIfModuleNotExists(): void
    {
        $config = new ConfigManager($this->tempDir);
        $config->init();
        $config->load();

        $this->expectException(InvalidArgumentException::class);
        $config->addSubmodule('nao-existe', 'sub', ['enabled' => true, 'description' => '', 'directory' => '', 'tests' => []]);
    }

    public function testRemoveSubmodule(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => '', 'tests' => []]);

        $config->removeSubmodule('financeiro', 'relatorios');
        $this->assertFalse($config->hasSubmodule('financeiro', 'relatorios'));
    }

    public function testRemoveSubmoduleThrowsIfNotExists(): void
    {
        $config = $this->configWithModule();

        $this->expectException(InvalidArgumentException::class);
        $config->removeSubmodule('financeiro', 'nao-existe');
    }

    public function testAddTestToSubmodule(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro/relatorios', 'tests' => []]);
        $config->addTestToSubmodule('financeiro', 'relatorios', 'RelatorioMensalTest');

        $sub = $config->getSubmodule('financeiro', 'relatorios');
        $this->assertContains('RelatorioMensalTest', $sub['tests']);
    }

    public function testAddTestToSubmoduleThrowsIfDuplicate(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => '', 'tests' => []]);
        $config->addTestToSubmodule('financeiro', 'relatorios', 'RelatorioMensalTest');

        $this->expectException(InvalidArgumentException::class);
        $config->addTestToSubmodule('financeiro', 'relatorios', 'RelatorioMensalTest');
    }

    public function testRemoveTestFromSubmodule(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => '', 'tests' => []]);
        $config->addTestToSubmodule('financeiro', 'relatorios', 'RelatorioMensalTest');
        $config->removeTestFromSubmodule('financeiro', 'relatorios', 'RelatorioMensalTest');

        $sub = $config->getSubmodule('financeiro', 'relatorios');
        $this->assertNotContains('RelatorioMensalTest', $sub['tests']);
    }

    public function testEnableDisableSubmodule(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => '', 'tests' => []]);

        $config->disableSubmodule('financeiro', 'relatorios');
        $sub = $config->getSubmodule('financeiro', 'relatorios');
        $this->assertFalse($sub['enabled']);

        $config->enableSubmodule('financeiro', 'relatorios');
        $sub = $config->getSubmodule('financeiro', 'relatorios');
        $this->assertTrue($sub['enabled']);
    }

    public function testGetEnabledSuitesIncludesEnabledSubmodules(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro/relatorios', 'tests' => []]);
        $config->addSubmodule('financeiro', 'auditoria', ['enabled' => false, 'description' => '', 'directory' => 'tests/financeiro/auditoria', 'tests' => []]);

        $suites = $config->getEnabledSuites();

        $this->assertArrayHasKey('financeiro', $suites);
        $this->assertArrayHasKey('financeiro/relatorios', $suites);
        $this->assertArrayNotHasKey('financeiro/auditoria', $suites);
    }

    public function testGetEnabledSuitesExcludesDisabledModule(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => '', 'tests' => []]);
        $config->disableModule('financeiro');

        $suites = $config->getEnabledSuites();

        $this->assertEmpty($suites);
    }

    public function testGetSuitesForModuleIncludesEnabledSubmodules(): void
    {
        $config = $this->configWithModule();
        $config->addSubmodule('financeiro', 'relatorios', ['enabled' => true, 'description' => '', 'directory' => 'tests/financeiro/relatorios', 'tests' => []]);
        $config->addSubmodule('financeiro', 'auditoria', ['enabled' => false, 'description' => '', 'directory' => '', 'tests' => []]);

        $suites = $config->getSuitesForModule('financeiro');

        $this->assertArrayHasKey('financeiro', $suites);
        $this->assertArrayHasKey('financeiro/relatorios', $suites);
        $this->assertArrayNotHasKey('financeiro/auditoria', $suites);
    }
}
