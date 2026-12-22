<?php

namespace Stepanenko3\ComposerVersionsCheck\Tests;

use Composer\Package\CompletePackage;
use Composer\Package\Link;
use Composer\Package\RootPackage;
use Composer\Package\Version\VersionParser;
use Composer\Repository\ArrayRepository;
use Composer\Repository\InstalledArrayRepository;
use Composer\Semver\Constraint\Constraint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Stepanenko3\ComposerVersionsCheck\VersionsCheck;

class VersionsCheckTest extends TestCase
{
    public static function versionOrders(): array
    {
        return [
            'ascending' => [['1.1.0', '2.0.0', '2.5.0', '3.0.0', '10.0.0']],
            'descending' => [['10.0.0', '3.0.0', '2.5.0', '2.0.0', '1.1.0']],
            'mixed' => [['2.0.0', '10.0.0', '3.0.0', '1.1.0', '2.5.0']],
            'mixed again' => [['3.0.0', '1.1.0', '10.0.0', '2.5.0', '2.0.0']],
        ];
    }

    #[Test]
    #[DataProvider('versionOrders')]
    public function the_latest_is_the_highest_version_whatever_the_order(array $versions): void
    {
        $check = new VersionsCheck();
        $check->checkPackages(
            $this->repository('acme/tool', [...$versions, '11.0.0-RC1']),
            $this->installed(['acme/tool' => '1.0.0']),
            new RootPackage('root/project', '1.0.0.0', '1.0.0'),
        );

        $this->assertStringContainsString('acme/tool</info> (<comment>1.0.0</comment>) latest is <comment>10.0.0</comment>', $check->getOutput());
    }

    #[Test]
    public function links_show_who_requires_the_package(): void
    {
        $installed = $this->installed(['acme/tool' => '1.0.0', 'acme/app' => '1.0.0']);
        $app = $installed->findPackage('acme/app', '1.0.0');
        $app->setRequires(['acme/tool' => new Link('acme/app', 'acme/tool', new Constraint('>=', '1.0.0.0'), Link::TYPE_REQUIRE, '^1.0')]);

        $check = new VersionsCheck();
        $check->checkPackages($this->repository('acme/tool', ['2.0.0']), $installed, new RootPackage('root/project', '1.0.0.0', '1.0.0'));

        $this->assertStringContainsString('1 package is not up to date:', $check->getOutput());
        $this->assertStringContainsString('Required by <info>acme/app</info> (<comment>^1.0</comment>)', $check->getOutput(true));
        $this->assertStringNotContainsString('Required by', $check->getOutput(false));
    }

    private function repository(string $name, array $versions): ArrayRepository
    {
        $parser = new VersionParser();

        return new ArrayRepository(array_map(
            fn (string $version): CompletePackage => new CompletePackage($name, $parser->normalize($version), $version),
            $versions,
        ));
    }

    /**
     * @param array<string, string> $packages
     */
    private function installed(array $packages): InstalledArrayRepository
    {
        $parser = new VersionParser();
        $repository = new InstalledArrayRepository();

        foreach ($packages as $name => $version) {
            $repository->addPackage(new CompletePackage($name, $parser->normalize($version), $version));
        }

        return $repository;
    }
}
