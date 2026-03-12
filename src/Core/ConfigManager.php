<?php

declare(strict_types=1);

namespace LegacyTestSuite\Core;

use InvalidArgumentException;
use RuntimeException;

class ConfigManager
{
    private string $configFile;

    /** @var array<string, mixed> */
    private array $config = [];

    private const DEFAULT_CONFIG = [
        'version' => '1.0',
        'phpunit_binary' => 'vendor/bin/phpunit',
        'tests_directory' => 'tests',
        'modules' => [],
    ];

    public function __construct(string $workingDirectory = '')
    {
        $base = $workingDirectory !== '' ? $workingDirectory : (string) getcwd();
        $this->configFile = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'legacy-tests.json';
    }

    public function getConfigFile(): string
    {
        return $this->configFile;
    }

    public function exists(): bool
    {
        return file_exists($this->configFile);
    }

    public function load(): void
    {
        if (!$this->exists()) {
            throw new RuntimeException(
                "Configuration file not found: {$this->configFile}\n" .
                "Run 'legacy-test init' to create it."
            );
        }

        $json = file_get_contents($this->configFile);

        if ($json === false) {
            throw new RuntimeException("Unable to read configuration file: {$this->configFile}");
        }

        $config = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException(
                "Invalid JSON in configuration file: " . json_last_error_msg()
            );
        }

        $this->config = $config;
    }

    public function init(): void
    {
        if ($this->exists()) {
            throw new RuntimeException(
                "Configuration file already exists: {$this->configFile}"
            );
        }

        $this->config = self::DEFAULT_CONFIG;
        $this->save();
    }

    public function save(): void
    {
        $json = json_encode($this->config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw new RuntimeException("Failed to encode configuration as JSON.");
        }

        if (file_put_contents($this->configFile, $json) === false) {
            throw new RuntimeException("Failed to write configuration file: {$this->configFile}");
        }
    }

    public function getPhpunitBinary(): string
    {
        return (string) ($this->config['phpunit_binary'] ?? 'vendor/bin/phpunit');
    }

    public function getTestsDirectory(): string
    {
        return (string) ($this->config['tests_directory'] ?? 'tests');
    }

    /** @return array<string, mixed> */
    public function getModules(): array
    {
        return (array) ($this->config['modules'] ?? []);
    }

    /** @return array<string, mixed>|null */
    public function getModule(string $name): ?array
    {
        $modules = $this->getModules();
        return $modules[$name] ?? null;
    }

    public function hasModule(string $name): bool
    {
        return isset($this->config['modules'][$name]);
    }

    /** @param array<string, mixed> $module */
    public function addModule(string $name, array $module): void
    {
        if ($this->hasModule($name)) {
            throw new InvalidArgumentException("Module '{$name}' already exists.");
        }

        $this->config['modules'][$name] = $module;
        $this->save();
    }

    public function removeModule(string $name): void
    {
        if (!$this->hasModule($name)) {
            throw new InvalidArgumentException("Module '{$name}' does not exist.");
        }

        unset($this->config['modules'][$name]);
        $this->save();
    }

    public function addTest(string $moduleName, string $testName): void
    {
        if (!$this->hasModule($moduleName)) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        $tests = (array) ($this->config['modules'][$moduleName]['tests'] ?? []);

        if (in_array($testName, $tests, true)) {
            throw new InvalidArgumentException(
                "Test '{$testName}' already exists in module '{$moduleName}'."
            );
        }

        $this->config['modules'][$moduleName]['tests'][] = $testName;
        $this->save();
    }

    public function removeTest(string $moduleName, string $testName): void
    {
        if (!$this->hasModule($moduleName)) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        $tests = (array) ($this->config['modules'][$moduleName]['tests'] ?? []);
        $index = array_search($testName, $tests, true);

        if ($index === false) {
            throw new InvalidArgumentException(
                "Test '{$testName}' does not exist in module '{$moduleName}'."
            );
        }

        array_splice($this->config['modules'][$moduleName]['tests'], (int) $index, 1);
        $this->save();
    }

    public function enableModule(string $name): void
    {
        if (!$this->hasModule($name)) {
            throw new InvalidArgumentException("Module '{$name}' does not exist.");
        }

        $this->config['modules'][$name]['enabled'] = true;
        $this->save();
    }

    public function disableModule(string $name): void
    {
        if (!$this->hasModule($name)) {
            throw new InvalidArgumentException("Module '{$name}' does not exist.");
        }

        $this->config['modules'][$name]['enabled'] = false;
        $this->save();
    }

    /** @return array<string, mixed> */
    public function getEnabledModules(): array
    {
        return array_filter($this->getModules(), static function (array $module): bool {
            return (bool) ($module['enabled'] ?? true);
        });
    }

    // -------------------------------------------------------------------------
    // Submodule methods
    // -------------------------------------------------------------------------

    public function hasSubmodule(string $moduleName, string $subName): bool
    {
        return isset($this->config['modules'][$moduleName]['submodules'][$subName]);
    }

    /** @return array<string, mixed>|null */
    public function getSubmodule(string $moduleName, string $subName): ?array
    {
        return $this->config['modules'][$moduleName]['submodules'][$subName] ?? null;
    }

    /** @return array<string, mixed> */
    public function getSubmodules(string $moduleName): array
    {
        if (!$this->hasModule($moduleName)) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        return (array) ($this->config['modules'][$moduleName]['submodules'] ?? []);
    }

    /** @param array<string, mixed> $submodule */
    public function addSubmodule(string $moduleName, string $subName, array $submodule): void
    {
        if (!$this->hasModule($moduleName)) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        if ($this->hasSubmodule($moduleName, $subName)) {
            throw new InvalidArgumentException(
                "Submodule '{$subName}' already exists in module '{$moduleName}'."
            );
        }

        $this->config['modules'][$moduleName]['submodules'][$subName] = $submodule;
        $this->save();
    }

    public function removeSubmodule(string $moduleName, string $subName): void
    {
        if (!$this->hasModule($moduleName)) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        if (!$this->hasSubmodule($moduleName, $subName)) {
            throw new InvalidArgumentException(
                "Submodule '{$subName}' does not exist in module '{$moduleName}'."
            );
        }

        unset($this->config['modules'][$moduleName]['submodules'][$subName]);
        $this->save();
    }

    public function enableSubmodule(string $moduleName, string $subName): void
    {
        $this->assertSubmoduleExists($moduleName, $subName);
        $this->config['modules'][$moduleName]['submodules'][$subName]['enabled'] = true;
        $this->save();
    }

    public function disableSubmodule(string $moduleName, string $subName): void
    {
        $this->assertSubmoduleExists($moduleName, $subName);
        $this->config['modules'][$moduleName]['submodules'][$subName]['enabled'] = false;
        $this->save();
    }

    public function addTestToSubmodule(string $moduleName, string $subName, string $testName): void
    {
        $this->assertSubmoduleExists($moduleName, $subName);

        $tests = (array) ($this->config['modules'][$moduleName]['submodules'][$subName]['tests'] ?? []);

        if (in_array($testName, $tests, true)) {
            throw new InvalidArgumentException(
                "Test '{$testName}' already exists in submodule '{$moduleName}/{$subName}'."
            );
        }

        $this->config['modules'][$moduleName]['submodules'][$subName]['tests'][] = $testName;
        $this->save();
    }

    public function removeTestFromSubmodule(string $moduleName, string $subName, string $testName): void
    {
        $this->assertSubmoduleExists($moduleName, $subName);

        $tests = (array) ($this->config['modules'][$moduleName]['submodules'][$subName]['tests'] ?? []);
        $index = array_search($testName, $tests, true);

        if ($index === false) {
            throw new InvalidArgumentException(
                "Test '{$testName}' does not exist in submodule '{$moduleName}/{$subName}'."
            );
        }

        array_splice($this->config['modules'][$moduleName]['submodules'][$subName]['tests'], (int) $index, 1);
        $this->save();
    }

    /**
     * Returns a flat map of all suites (modules + enabled submodules) for XML generation.
     * Keys use "module" or "module/submodule" notation.
     *
     * @return array<string, mixed>
     */
    public function getEnabledSuites(): array
    {
        $suites = [];

        foreach ($this->getEnabledModules() as $moduleName => $module) {
            $suites[(string) $moduleName] = $module;

            foreach ((array) ($module['submodules'] ?? []) as $subName => $sub) {
                if ((bool) ($sub['enabled'] ?? true)) {
                    $suites["{$moduleName}/{$subName}"] = $sub;
                }
            }
        }

        return $suites;
    }

    /**
     * Returns a flat map for a single module and its enabled submodules.
     *
     * @return array<string, mixed>
     */
    public function getSuitesForModule(string $moduleName): array
    {
        $module = $this->getModule($moduleName);

        if ($module === null) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        $suites = [$moduleName => $module];

        foreach ((array) ($module['submodules'] ?? []) as $subName => $sub) {
            if ((bool) ($sub['enabled'] ?? true)) {
                $suites["{$moduleName}/{$subName}"] = $sub;
            }
        }

        return $suites;
    }

    private function assertSubmoduleExists(string $moduleName, string $subName): void
    {
        if (!$this->hasModule($moduleName)) {
            throw new InvalidArgumentException("Module '{$moduleName}' does not exist.");
        }

        if (!$this->hasSubmodule($moduleName, $subName)) {
            throw new InvalidArgumentException(
                "Submodule '{$subName}' does not exist in module '{$moduleName}'."
            );
        }
    }
}
