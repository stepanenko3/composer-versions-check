<?php

namespace Stepanenko3\ComposerVersionsCheck;

use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Package\RootPackageInterface;
use Composer\Plugin\CommandEvent;
use Composer\Plugin\PluginEvents;
use Composer\Plugin\PluginInterface;
use Composer\Repository\RepositoryManager;
use Composer\Script\ScriptEvents;

/**
 * @author Sullivan Senechal <soullivaneuh@gmail.com>
 */
final class VersionsCheckPlugin implements EventSubscriberInterface, PluginInterface
{
    private Composer $composer;

    private IOInterface $io;

    private bool $preferLowest = false;

    /**
     * @var array{root-packages-only: bool, show-links: bool, vendor: false|string}
     */
    private array $options;

    public static function getSubscribedEvents(): array
    {
        return [
            PluginEvents::COMMAND => [
                ['command'],
            ],
            ScriptEvents::POST_UPDATE_CMD => [
                ['postUpdate', -100],
            ],
        ];
    }

    public function activate(Composer $composer, IOInterface $io): void
    {
        $this->composer = $composer;
        $this->io = $io;
        $this->options = $this->resolveOptions();
    }

    public function deactivate(Composer $composer, IOInterface $io): void {}

    public function uninstall(Composer $composer, IOInterface $io): void {}

    public function command(CommandEvent $event): void
    {
        $input = $event->getInput();
        $this->preferLowest = $input->hasOption('prefer-lowest') && $input->getOption('prefer-lowest') === true;
    }

    public function postUpdate(): void
    {
        if ($this->preferLowest) {
            return;
        }

        $this->checkVersions($this->composer->getRepositoryManager(), $this->composer->getPackage());
    }

    /**
     * Tries to get plugin options and resolves them.
     *
     * @return array{root-packages-only: bool, show-links: bool, vendor: false|string}
     */
    private function resolveOptions(): array
    {
        $pluginConfig = $this->composer->getConfig()->get('stepanenko3-composer-versions-check');

        $options = [
            'root-packages-only' => false,
            'show-links' => false,
            'vendor' => false,
        ];

        if (!is_array($pluginConfig)) {
            return $options;
        }

        $options['root-packages-only'] = (bool) ($pluginConfig['root-packages-only'] ?? false);
        $options['show-links'] = (bool) ($pluginConfig['show-links'] ?? false);
        $options['vendor'] = isset($pluginConfig['vendor']) && is_string($pluginConfig['vendor']) && $pluginConfig['vendor'] !== ''
            ? $pluginConfig['vendor']
            : false;

        return $options;
    }

    private function checkVersions(RepositoryManager $repositoryManager, RootPackageInterface $rootPackage): void
    {
        // A new check per run: `composer update` can run more than once in one process.
        $versionsCheck = new VersionsCheck();

        foreach ($repositoryManager->getRepositories() as $repository) {
            $versionsCheck->checkPackages(
                $repository,
                $repositoryManager->getLocalRepository(),
                $rootPackage,
                $this->options['root-packages-only'],
                $this->options['vendor'],
            );
        }

        $this->io->write($versionsCheck->getOutput($this->options['show-links']), false);
    }
}
