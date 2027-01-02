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

use Gnugat\MicroFrameworkBundle\GnugatMicroFrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;

/**
 * Only has MicroFrameworkBundle, and the services of the temporary project.
 */
class MinimalAppKernel extends TemporaryAppKernel
{
    #[\Override]
    public function registerBundles(): iterable
    {
        yield new GnugatMicroFrameworkBundle();
    }

    #[\Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load("{$this->getProjectDir()}/config/services.yaml");
    }
}
