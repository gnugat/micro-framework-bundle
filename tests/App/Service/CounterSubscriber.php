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

namespace tests\Gnugat\MicroFrameworkBundle\App\Service;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

class CounterSubscriber implements ServiceSubscriberInterface
{
    public function __construct(
        private readonly ContainerInterface $services,
    ) {
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        return [Counter::class];
    }

    public function increment(): int
    {
        return $this->services->get(Counter::class)->increment();
    }
}
