<?php

namespace Stepanenko3\ComposerVersionsCheck;

use Composer\Package\AliasPackage;
use Composer\Package\Link;
use Composer\Package\PackageInterface;
use Composer\Package\RootPackageInterface;
use Composer\Repository\RepositoryInterface;
use Composer\Semver\Comparator;
use Composer\Semver\Constraint\Constraint;

/**
 * @author Sullivan Senechal <soullivaneuh@gmail.com>
 */
final class VersionsCheck
{
    /**
     * Keyed by package name: a package found in several repositories is reported once.
     *
     * @var array<string, OutdatedPackage>
     */
    private array $outdatedPackages = [];

    /**
     * @param RepositoryInterface $distRepository any repository (Composer 2 wraps filtered ones in a FilterRepository)
     */
    public function checkPackages(
        RepositoryInterface $distRepository,
        RepositoryInterface $localRepository,
        RootPackageInterface $rootPackage,
        bool $rootPackagesOnly = false,
        string | false $vendorName = false,
    ): void {
        $rootRequires = array_keys($rootPackage->getRequires() + $rootPackage->getDevRequires());

        foreach ($localRepository->getPackages() as $package) {
            // Do not compare aliases. Aliased packages are also provided.
            if ($package instanceof AliasPackage) {
                continue;
            }

            // A dev branch (dev-main) has no version to compare.
            if ($package->isDev()) {
                continue;
            }

            if ($rootPackagesOnly && !in_array($package->getName(), $rootRequires, true)) {
                continue;
            }

            if ($vendorName !== false && explode('/', $package->getName())[0] !== $vendorName) {
                continue;
            }

            $latest = $this->latestStable(
                $distRepository->findPackages($package->getName(), new Constraint('>', $package->getVersion())),
            );

            if ($latest === null) {
                continue;
            }

            $known = $this->outdatedPackages[$package->getName()] ?? null;

            if ($known === null || Comparator::greaterThan($latest->getVersion(), $known->getLast()->getVersion())) {
                $this->outdatedPackages[$package->getName()] = new OutdatedPackage(
                    $package,
                    $latest,
                    $this->getPackageDepends($localRepository, $package),
                );
            }
        }
    }

    public function getOutput(bool $showDepends = true): string
    {
        $output = [];

        if (count($this->outdatedPackages) === 0) {
            $output[] = '<info>All packages are up to date.</info>';
        } else {
            $this->createNotUpToDateOutput($output, $showDepends);
        }

        return implode(PHP_EOL, $output) . PHP_EOL;
    }

    /**
     * @param PackageInterface[] $packages
     */
    private function latestStable(array $packages): ?PackageInterface
    {
        $latest = null;

        foreach ($packages as $package) {
            if ($package instanceof AliasPackage || $package->getStability() !== 'stable') {
                continue;
            }

            if ($latest === null || Comparator::greaterThan($package->getVersion(), $latest->getVersion())) {
                $latest = $package;
            }
        }

        return $latest;
    }

    /**
     * @return Link[]
     */
    private function getPackageDepends(RepositoryInterface $localRepository, PackageInterface $needle): array
    {
        $depends = [];

        foreach ($localRepository->getPackages() as $package) {
            // Skip root package
            if ($package instanceof RootPackageInterface || $package instanceof AliasPackage) {
                continue;
            }

            foreach ($package->getRequires() as $link) {
                if ($link->getTarget() === $needle->getName() && !in_array($link, $depends, true)) {
                    $depends[] = $link;
                }
            }
        }

        return $depends;
    }

    /**
     * @param list<string> $output
     */
    private function createNotUpToDateOutput(array &$output, bool $showLinks = true): void
    {
        $outdatedPackagesCount = count($this->outdatedPackages);
        $output[] = sprintf(
            '<warning>%d %s not up to date:</warning>',
            $outdatedPackagesCount,
            $outdatedPackagesCount !== 1 ? 'packages are' : 'package is',
        );
        $output[] = '';

        foreach ($this->outdatedPackages as $outdatedPackage) {
            $output[] = sprintf(
                '  - <info>%s</info> (<comment>%s</comment>) latest is <comment>%s</comment>',
                $outdatedPackage->getActual()->getPrettyName(),
                $outdatedPackage->getActual()->getPrettyVersion(),
                $outdatedPackage->getLast()->getPrettyVersion(),
            );

            if ($showLinks) {
                foreach ($outdatedPackage->getLinks() as $depend) {
                    $output[] = sprintf(
                        '    Required by <info>%s</info> (<comment>%s</comment>)',
                        $depend->getSource(),
                        $depend->getPrettyConstraint(),
                    );
                }
            }

            $output[] = '';
        }
    }
}
