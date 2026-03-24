# legacy-test-suite

CLI tool to manage PHPUnit test suites in legacy PHP systems. Instead of maintaining a complex `phpunit.xml` by hand, you declare modules and tests in a simple `legacy-tests.json` file and run them selectively.

---

## Installation

```bash
composer require --dev gustavorah/legacy-test-suite
```

---

## Getting started

### 1. Initialize the configuration file

Run this once in the root of your project:

```bash
vendor/bin/legacy-test init
```

This creates `legacy-tests.json` in your project root.

### 2. Add a module

A **module** groups related test files (e.g. by domain or subsystem).

```bash
vendor/bin/legacy-test module:add financeiro --description="Módulo financeiro do sistema"
```

By default the directory will be `tests/<module-name>`. Override it with `--directory`:

```bash
vendor/bin/legacy-test module:add financeiro \
  --description="Módulo financeiro" \
  --directory="tests/Finance"
```

### 3. Add test classes to a module

```bash
vendor/bin/legacy-test add financeiro CalculoJurosTest
vendor/bin/legacy-test add financeiro BoletoTest
vendor/bin/legacy-test add financeiro RelatorioFinanceiroTest
```

Use the class name **without** the `.php` extension.

### 4. Run the tests

```bash
# Run a single module
vendor/bin/legacy-test run financeiro

# Run all enabled modules at once
vendor/bin/legacy-test run --all
```

---

## Configuration file: `legacy-tests.json`

The file lives at the root of the user's project:

```json
{
  "version": "1.0",
  "phpunit_binary": "vendor/bin/phpunit",
  "tests_directory": "tests",
  "modules": {
    "financeiro": {
      "enabled": true,
      "description": "Módulo financeiro do sistema",
      "directory": "tests/financeiro",
      "tests": ["CalculoJurosTest", "BoletoTest", "RelatorioFinanceiroTest"]
    },
    "estoque": {
      "enabled": true,
      "description": "Controle de estoque e inventário",
      "directory": "tests/estoque",
      "tests": ["EntradaMercadoriaTest", "SaidaEstoqueTest"]
    }
  }
}
```

---

## Command reference

### `init`

Initialize `legacy-tests.json` in the current directory.

```bash
vendor/bin/legacy-test init
```

---

### `module:add <name>`

Add a new module.

```bash
vendor/bin/legacy-test module:add financeiro --description="Módulo financeiro"
vendor/bin/legacy-test module:add rh --description="Recursos humanos" --directory="tests/HR"
```

| Option | Description |
|---|---|
| `--description`, `-d` | Human-readable description |
| `--directory` | Path to the test directory (default: `tests/<name>`) |

---

### `module:remove <name>`

Remove a module and all its registered tests. Asks for confirmation.

```bash
vendor/bin/legacy-test module:remove financeiro
```

---

### `module:enable <name>` / `module:disable <name>`

Enable or disable a module without removing it. Disabled modules are skipped in `run --all`.

```bash
vendor/bin/legacy-test module:enable financeiro
vendor/bin/legacy-test module:disable estoque
```

---

### `add <module> <TestClass>`

Register a test class in a module.

```bash
vendor/bin/legacy-test add financeiro CalculoJurosTest
vendor/bin/legacy-test add estoque EntradaMercadoriaTest
```

---

### `remove <module> <TestClass>`

Unregister a test class from a module.

```bash
vendor/bin/legacy-test remove financeiro CalculoJurosTest
```

---

### `list`

Display a formatted table of all modules and their tests.

```bash
vendor/bin/legacy-test list
```

Output example:

```
 ──────────────────────────────────────────────────────────────
  Module      Status     Tests  Description         Directory
 ──────────────────────────────────────────────────────────────
  financeiro  ✓ enabled  3      Módulo financeiro   tests/financeiro
  estoque     ✗ disabled 2      Controle de estoque tests/estoque
 ──────────────────────────────────────────────────────────────
```

---

### `status`

Show a summary: total modules, enabled/disabled count, total tests, config path.

```bash
vendor/bin/legacy-test status
```

---

### `run <module>`

Run all tests registered in a specific module.

```bash
vendor/bin/legacy-test run financeiro
```

---

### `run --all`

Run all **enabled** modules.

```bash
vendor/bin/legacy-test run --all
```

A temporary `.legacy-test-phpunit.xml` file is generated before the run and deleted automatically afterwards.

---

## How the XML generation works

When you run a module, a temporary `phpunit.xml` is generated at `.legacy-test-phpunit.xml`:

- If the module has explicit test entries → uses `<file>` elements
- If the module has no entries → uses `<directory>` (PHPUnit discovers all tests in that folder)

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="vendor/autoload.php">
    <testsuites>
        <testsuite name="financeiro">
            <file>tests/financeiro/CalculoJurosTest.php</file>
            <file>tests/financeiro/BoletoTest.php</file>
        </testsuite>
        <testsuite name="estoque">
            <directory>tests/estoque</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

---

## Real-world workflow example

Imagine a legacy e-commerce system where you want to start adding tests incrementally without breaking the existing (absent) CI:

```bash
# 1. Enter the legacy project
cd /var/www/legacy-ecommerce

# 2. Install the tool
composer require --dev gustavorah/legacy-test-suite

# 3. Bootstrap
vendor/bin/legacy-test init

# 4. Create the first module for the most critical subsystem
vendor/bin/legacy-test module:add pedidos \
  --description="Fluxo de criação e pagamento de pedidos" \
  --directory="tests/Pedidos"

# 5. Register tests as you write them
vendor/bin/legacy-test add pedidos CriarPedidoTest
vendor/bin/legacy-test add pedidos PagamentoCartaoTest
vendor/bin/legacy-test add pedidos CancelamentoPedidoTest

# 6. Run only these tests (fast, isolated)
vendor/bin/legacy-test run pedidos

# 7. Add a second module for a subsystem still under development
vendor/bin/legacy-test module:add notificacoes \
  --description="E-mails e SMS transacionais"

vendor/bin/legacy-test add notificacoes EmailConfirmacaoTest

# 8. Temporarily disable it while it's still unstable
vendor/bin/legacy-test module:disable notificacoes

# 9. Run everything that is stable
vendor/bin/legacy-test run --all

# 10. Check the big picture at any time
vendor/bin/legacy-test status
vendor/bin/legacy-test list
```

This lets you grow the test coverage organically without touching `phpunit.xml` directly or running unrelated failing tests.

---

## Running the library's own tests

```bash
composer install
vendor/bin/phpunit tests/
```

---

## Requirements

- PHP 7.4 or 8.x
- PHPUnit 9.x or 10.x
- Symfony Console 5.x, 6.x, or 7.x
