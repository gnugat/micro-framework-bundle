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

use tests\Gnugat\MicroFrameworkBundle\BrokenBundle\src\BrokenBundle;

class BrokenAppKernel extends AppKernel
{
    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new BrokenBundle();
    }
}
