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

use Psr\Clock\ClockInterface as PsrClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\EventDispatcher\ListenerIntrospectionInterface;

/**
 * Services from the bundle that can be autowired.
 */
class Dependencies
{
    public function __construct(
        public ClockInterface $clock,
        public PsrClockInterface $psrClock,
        public EventDispatcherInterface $eventDispatcher,
        public PsrEventDispatcherInterface $psrEventDispatcher,
        public Filesystem $filesystem,
        public ListenerIntrospectionInterface $listeners,
        public ParameterBagInterface $parameterBag,
        public UrlGeneratorInterface $urlGenerator,
        public UrlHelper $urlHelper,
        public string $loadedEnvVar,
    ) {
    }
}
