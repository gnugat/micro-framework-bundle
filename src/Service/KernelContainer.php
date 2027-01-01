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

namespace Gnugat\MicroFrameworkBundle\Service;

use Psr\Container\ContainerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Only boots the kernel when `KernelApplication` needs its container,
 * so that the errors from the configuration are displayed as the ones from the commands.
 */
class KernelContainer implements ContainerInterface
{
    public function __construct(
        private readonly KernelInterface $kernel,
    ) {
    }

    #[\Override]
    public function get(string $id): mixed
    {
        $this->kernel->boot();
        $container = $this->kernel->getContainer();

        // The IDs of the commands are in parameters
        return $container->hasParameter($id) ? $container->getParameter($id) : $container->get($id);
    }

    #[\Override]
    public function has(string $id): bool
    {
        $this->kernel->boot();
        $container = $this->kernel->getContainer();

        return $container->hasParameter($id) || $container->has($id);
    }
}
