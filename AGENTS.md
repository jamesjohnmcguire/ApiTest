# Repository Guidelines

## Project Structure & Module Organization

ApiTest is a PHP library for testing web APIs and HTML pages using Guzzle and PHPUnit. `SourceCode/` contains `APITester`, `PageTester`, and `TestOptions`, autoloaded under `DigitalZenWorks\ApiTest\`. `SourceCode/stubs/` supports static analysis. `Tests/` contains the test suite, shared base class, bootstrap, and PHPUnit configuration. `DevelopmentTools/` provides Windows and Bash scripts; `Support/` holds maintenance notes. Composer manages `vendor/`; do not edit dependencies directly.

## Build, Test, and Development Commands

Run commands from the repository root. Use PHP compatible with the locked dependencies; CI uses PHP 8.4.

- `composer install --prefer-dist`: install dependencies from the lockfile.
- `composer validate --strict`: validate Composer metadata.
- `composer test`: run PHPUnit with `Tests/phpunit.xml`.
- `vendor/bin/phpunit -c Tests/phpunit.xml --filter getSuccess`: run a focused test.
- `vendor/bin/phpstan analyse --configuration=Configuration/phpstan.neon`: analyze source and tests at level 9.
- `vendor/bin/phpcs --standard=Configuration/ruleset.xml SourceCode`: check source style.
- `vendor/bin/phpcs --standard=Configuration/ruleset.tests.xml Tests`: check test style.
- `DevelopmentTools\build.cmd` (Windows) or `bash DevelopmentTools/build.sh`: install dependencies, validate metadata, lint syntax, analyze code, check style, and run tests.

This library has no standalone application server to launch.

## Coding Style & Naming Conventions

Follow `.editorconfig`: UTF-8, final newlines, no trailing whitespace, and tabs displayed at width four for PHP and shell scripts. Use LF for PHP/shell files and CRLF for `.cmd` files. Match existing Allman braces and `declare(strict_types=1)`. Use descriptive English names, PascalCase classes, camelCase methods/properties, and one operation per line. Aim for 80-character lines; the configured absolute limit is 120. Apply the repository's custom PHPCS rules rather than assuming unmodified PSR formatting.

## Testing Guidelines

Add regression coverage in `Tests/APITests.php`, using descriptive camelCase methods with `#[Test]` and relevant `#[Group(...)]` attributes. Register additional test files explicitly in `Tests/phpunit.xml`. Tests call `https://httpbin.org`, so network access and service availability affect results. No minimum coverage percentage is configured.

## Commit & Pull Request Guidelines

Use short, imperative, capitalized commit subjects, matching history such as `Update Test Configuration` and `Order Use Statements`. Work on a focused branch, for example `feature/AmazingFeature`, and open a pull request targeting `main`. Describe the behavior change, link related issues, and report checks run and any network-related test failures. Update README examples when public behavior changes.
