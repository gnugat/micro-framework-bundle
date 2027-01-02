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

/**
 * There's no `config/routes.yaml` nor `config/routes/` in its project directory.
 */
class NoRoutesAppKernel extends AppKernel
{
    #[\Override]
    public function getProjectDir(): string
    {
        return __DIR__.'/Game';
    }
}
