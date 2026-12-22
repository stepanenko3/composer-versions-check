<?php

namespace Stepanenko3\ComposerVersionsCheck;

use Composer\Package\Link;
use Composer\Package\PackageInterface;

/**
 * @author Sullivan Senechal <soullivaneuh@gmail.com>
 */
final class OutdatedPackage
{
    /**
     * @param Link[] $links
     */
    public function __construct(
        private readonly PackageInterface $actual,
        private readonly PackageInterface $last,
        private readonly array $links = [],
    ) {}

    public function getActual(): PackageInterface
    {
        return $this->actual;
    }

    public function getLast(): PackageInterface
    {
        return $this->last;
    }

    /**
     * @return Link[]
     */
    public function getLinks(): array
    {
        return $this->links;
    }
}
