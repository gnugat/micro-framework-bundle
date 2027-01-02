<?php

declare(strict_types=1);

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle\App;

use Symfony\Component\Config\Loader\LoaderInterface;

/**
 * Its configuration can be changed by the tests, as it's in a temporary project directory.
 */
class TemporaryAppKernel extends AppKernel
{
    public function __construct(
        private readonly string $projectDir,
        bool $debug,
        private readonly ?string $buildDir = null,
        string $environment = 'temporary',
    ) {
        parent::__construct($environment, $debug);
    }

    #[\Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);
        $loader->load("{$this->projectDir}/config/services.yaml");
    }

    #[\Override]
    public function getProjectDir(): string
    {
        return $this->projectDir;
    }

    #[\Override]
    public function getCacheDir(): string
    {
        return "{$this->projectDir}/var/cache";
    }

    #[\Override]
    public function getBuildDir(): string
    {
        return $this->buildDir ?? parent::getBuildDir();
    }

    #[\Override]
    protected function getContainerClass(): string
    {
        // PHP can only load a class once: each project directory needs its own
        return parent::getContainerClass().hash('xxh32', $this->projectDir);
    }
}
