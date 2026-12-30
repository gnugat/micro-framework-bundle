<?php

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
    private $projectDir;
    private $buildDir;

    public function __construct(string $projectDir, bool $debug, ?string $buildDir = null)
    {
        $this->projectDir = $projectDir;
        $this->buildDir = $buildDir;
        parent::__construct('temporary', $debug);
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);
        $loader->load("{$this->projectDir}/config/services.yaml");
    }

    public function getProjectDir(): string
    {
        return $this->projectDir;
    }

    public function getCacheDir(): string
    {
        return "{$this->projectDir}/var/cache";
    }

    public function getBuildDir(): string
    {
        return $this->buildDir ?? parent::getBuildDir();
    }

    protected function getContainerClass(): string
    {
        // PHP can only load a class once: each project directory needs its own
        return parent::getContainerClass().md5($this->projectDir);
    }
}
