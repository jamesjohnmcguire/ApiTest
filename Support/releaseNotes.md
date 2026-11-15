# Release Notes

## Unreleased

### Changed

- Refresh Composer dependencies, including Guzzle 7.16.1, PHPUnit 13.4.7,
  and PHPStan 2.3.5.
- Upgrade the development dependency PHPMD from 2.15.0 to 3.0.0.
- Upgrade PHP_CodeSniffer from 3.13.6 to 4.0.4 and pin PHPCompatibility
  to 10.0.0-alpha2 for improved PHP 8 compatibility checks. Remove
  obsolete sniff exclusions and adjust bootstrap header spacing for PHPCS 4.

### Security

- Update the locked development dependencies `symfony/config` and
  `symfony/filesystem` to 8.1.11, resolving the advisories reported by
  Composer audit for the previous versions.
