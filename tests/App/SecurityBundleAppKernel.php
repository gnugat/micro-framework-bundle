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

use Symfony\Bundle\SecurityBundle\SecurityBundle;

class SecurityBundleAppKernel extends MinimalAppKernel
{
    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new SecurityBundle();
    }
}
