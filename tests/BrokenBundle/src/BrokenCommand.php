<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle\BrokenBundle\src;

use Symfony\Component\Console\Command\Command;

/**
 * It doesn't have a name, so the console has to construct it to register it.
 */
class BrokenCommand extends Command
{
    public function __construct()
    {
        throw new \TypeError('Broken command service');
    }
}
