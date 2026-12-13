# Release Notes

## [Unreleased](https://github.com/avonez-tech/avonez-laravel-sms-client/compare/Initial release...HEAD)

### Changed

- **Breaking:** Feature slugs must now be enabled in the `features` map of `config/avonez-laravel-sms-client.php` (for example `'messages' => true`). `availability()`, `available()`, `consume()`, `release()`, and the `@avonezFeature` Blade directive throw `InvalidArgumentException` before calling the API for a missing or `false` slug.
- Publishing the package config (`php artisan vendor:publish --tag="avonez-laravel-sms-client-config"`) is now a required setup step rather than optional.

### Added

- `features` option in the package config for listing enabled feature slugs.
- `toggleEnabled($type, $id, $slug)` method to get the full toggle feature envelope from the grants endpoint.
- `isToggleEnabled($type, $id, $slug)` method to get a boolean indicating if a toggle feature is enabled for a subscriber.

### Upgrade Notes

Publish the config, then list every feature slug your application uses:

```php
'features' => [
    'messages' => true,
],

```

Toggle features (boolean on/off features) are now properly handled via the grants endpoint. Use `isToggleEnabled()` or `toggleEnabled()` to check their status instead of assuming they are enabled when present in the entitlements list.
## [v0.1.0](https://github.com/avonez-tech/avonez-laravel-sms-client/compare/...v0.1.0) - 202x-xx-xx

Initial pre-release.

## [Initial release](https://github.com/avonez-tech/avonez-laravel-sms-client/compare/v1.0.0...Initial release) - 2026-12-10

<!-- Release notes generated using configuration in .github/release.yml at main -->
**Full Changelog**: https://github.com/AvonezTech/avonez-laravel-sms-client/compare/v1.0.0...v1.0.1
