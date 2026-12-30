<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle\App\Service;

use Symfony\Contracts\EventDispatcher\ListenerIntrospectionInterface;

/**
 * Not registered by default, as it requires Symfony 8.2.
 */
class ListenerReader
{
    public function __construct(
        private ListenerIntrospectionInterface $listeners,
    ) {
    }

    public function listens(string $eventName): bool
    {
        return $this->listeners->hasListeners($eventName);
    }
}
