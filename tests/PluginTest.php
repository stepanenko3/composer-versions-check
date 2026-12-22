<?php

namespace Stepanenko3\ComposerVersionsCheck\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Runs the real `composer update` in a temporary project with the plugin installed from this folder and
 * packages from offline "package" repositories.
 */
class PluginTest extends TestCase
{
    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/versions-check-' . bin2hex(random_bytes(4));
        mkdir($this->project);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->project));
    }

    #[Test]
    public function it_reports_the_highest_stable_version_once(): void
    {
        $output = $this->update(
            ['acme/tool' => '^1.0', 'acme/lib' => '^1.0'],
            [
                $this->packages('acme/tool', ['1.0.0', '1.5.0', '2.0.0', '2.10.0', '2.9.0', '3.0.0-beta1']),
                $this->packages('acme/lib', ['1.0.0', '1.2.0']),
                // The same package in a second repository (a mirror).
                $this->packages('acme/tool', ['2.10.0', '2.2.0']),
            ],
        );

        $this->assertStringContainsString('1 package is not up to date:', $output);
        $this->assertStringContainsString('acme/tool (1.5.0) latest is 2.10.0', $output);
        $this->assertSame(1, substr_count($output, 'acme/tool (1.5.0) latest'), $output);
        $this->assertStringNotContainsString('acme/lib (1.2.0) latest', $output);
    }

    #[Test]
    public function it_works_with_filtered_repositories(): void
    {
        $repository = $this->packages('acme/tool', ['1.0.0', '2.0.0']);
        $repository['only'] = ['acme/*'];

        $output = $this->update(['acme/tool' => '^1.0'], [$repository]);

        $this->assertStringContainsString('acme/tool (1.0.0) latest is 2.0.0', $output);
    }

    #[Test]
    public function options_limit_the_report(): void
    {
        $repositories = [
            $this->packages('acme/tool', ['1.0.0', '2.0.0'], ['other/dep' => '^1.0']),
            $this->packages('other/dep', ['1.0.0', '2.0.0']),
            $this->packages('other/root', ['1.0.0', '2.0.0']),
        ];
        $requires = ['acme/tool' => '^1.0', 'other/root' => '^1.0'];

        $all = $this->update($requires, $repositories);
        $this->assertStringContainsString('3 packages are not up to date:', $all);

        $rootOnly = $this->update($requires, $repositories, ['root-packages-only' => true, 'show-links' => true]);
        $this->assertStringContainsString('2 packages are not up to date:', $rootOnly);
        $this->assertStringNotContainsString('other/dep (1.0.0) latest', $rootOnly);

        $vendor = $this->update($requires, $repositories, ['vendor' => 'other', 'show-links' => true]);
        $this->assertStringContainsString('2 packages are not up to date:', $vendor);
        $this->assertStringContainsString('Required by acme/tool (^1.0)', $vendor);
        $this->assertStringNotContainsString('acme/tool (1.0.0) latest', $vendor);
    }

    #[Test]
    public function up_to_date_and_prefer_lowest(): void
    {
        $repositories = [$this->packages('acme/tool', ['1.0.0', '1.1.0'])];

        $this->assertStringContainsString('All packages are up to date.', $this->update(['acme/tool' => '^1.0'], $repositories));

        $lowest = $this->update(['acme/tool' => '^1.0'], [$this->packages('acme/tool', ['1.0.0', '2.0.0'])], [], ['--prefer-lowest']);
        $this->assertStringNotContainsString('not up to date', $lowest);
        $this->assertStringNotContainsString('All packages are up to date', $lowest);
    }

    #[Test]
    public function dev_versions_are_not_compared(): void
    {
        $output = $this->update(
            ['acme/tool' => 'dev-main'],
            [$this->packages('acme/tool', ['dev-main', '1.0.0', '2.0.0'])],
            [],
            [],
            'dev',
        );

        $this->assertStringContainsString('All packages are up to date.', $output);
    }

    /**
     * @param array<string, string> $requires
     */
    private function packages(string $name, array $versions, array $requires = []): array
    {
        return [
            'type' => 'package',
            'package' => array_map(fn (string $version): array => [
                'name' => $name,
                'version' => $version,
                'type' => 'metapackage',
                'require' => $requires ?: new \stdClass(),
            ], $versions),
        ];
    }

    private function update(array $requires, array $repositories, array $options = [], array $arguments = [], string $stability = 'stable'): string
    {
        $plugin = 'stepanenko3/composer-versions-check';

        $composerJson = [
            'name' => 'test/project',
            'version' => '1.0.0',
            'require' => $requires + [$plugin => '*'],
            'repositories' => [
                ['type' => 'path', 'url' => dirname(__DIR__), 'options' => ['symlink' => false, 'versions' => [$plugin => '3.0.0']]],
                ...$repositories,
                ['packagist.org' => false],
            ],
            'minimum-stability' => $stability,
            'prefer-stable' => true,
            'config' => [
                'allow-plugins' => [$plugin => true],
                'stepanenko3-composer-versions-check' => $options ?: new \stdClass(),
            ],
        ];

        file_put_contents($this->project . '/composer.json', json_encode($composerJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        @unlink($this->project . '/composer.lock');

        $command = sprintf(
            'cd %s && COMPOSER_HOME=%s composer update --no-interaction --no-ansi --no-progress %s 2>&1',
            escapeshellarg($this->project),
            escapeshellarg($this->project . '/.composer'),
            implode(' ', array_map('escapeshellarg', $arguments)),
        );

        exec($command, $lines, $exitCode);
        $output = implode("\n", $lines);

        $this->assertSame(0, $exitCode, $output);

        return $output;
    }
}
