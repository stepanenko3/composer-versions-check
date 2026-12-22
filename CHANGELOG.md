# Release Notes

* 3.0.0 (unreleased)

  * Requires PHP 8.2+ and Composer 2 (`composer-plugin-api` ^2.0).
  * Fix: `composer update` crashed with a `TypeError` after every update when a repository uses `only`,
    `exclude` or `canonical` (Composer 2 wraps it in a `FilterRepository`).
  * Fix: "latest is" was not always the highest version (the sort compared with `<>`, so the result depended
    on the order of the repository).
  * Fix: a package available in more than one repository was reported once per repository.
  * Fix: PHP 8.4 deprecation (implicitly nullable parameter) printed on every update.
  * Branch installs (`dev-main`) are no longer compared.
  * README: the option is `root-packages-only` (not `ignore-sub-dependencies`), and `vendor` defaults to `false`.
  * Tests: unit tests and end-to-end tests that run `composer update` in a temporary project; CI.

* 2.0.4 (2020-05-05)

  * Composer v2 support

* 2.0.3 (2017-06-16)

  * Fix wrong outdated output on aliased packages.

* 2.0.2 (2016-04-29)

  * Remove composer compatibility check.

* 2.0.1 (2016-04-26)

  * Fix `UnexpectedValueException` with `Semver::satisfies` issue
 try to update with `--no-plugins` to get this new version.

* 2.0.0 (2016-04-19)

  * Composer version compatibility check.
  * Remove composer BC version compare method.
  * Disable `show-links` option by default.

* 1.1.0 (2016-04-19)

  * More tiny and sexy outdated output words.
  * Outdated packages number on output.
  * Show outdated packages links if exist.

* 1.0.2 (2015-10-12)

  * Align output indent to Composer.
  * Plugin disabled with --prefer-lowest option.

* 1.0.1 (2015-10-06)

  * Cross-platform newline character support.
  * Fix composer versions without `composer/semver` enabled.
