# Upgrading

## Upgrade from 2.x to 3.0

PHP 8.2+ and Composer 2 are required. The configuration did not change. `VersionsCheck::checkPackages()`
takes any `RepositoryInterface`, and its last two arguments are optional and typed (`bool`, `string|false`).

## Upgrade from 1.x to 2.0

### Version requirement

Composer 1.0 is now the minimum requirement to get the plugin working.

### Code removal

`Stepanenko3\ComposerVersionsCheck\VersionsCheck::versionCompare` method is removed.
This method was here for BC and should never be used externally.

### Default options changes

`show-links` option is now disabled by default.
