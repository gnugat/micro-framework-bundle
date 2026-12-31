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

namespace tests\Gnugat\MicroFrameworkBundle\App\Extra;

use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Routing\RouteCollection;

/**
 * Not registered by default: RoutingCacheTest uses it to know when route loaders are created.
 */
class CountingLoader extends Loader
{
    public static int $instances = 0;

    public function __construct()
    {
        parent::__construct();
        ++self::$instances;
    }

    #[\Override]
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        return new RouteCollection();
    }

    #[\Override]
    public function supports(mixed $resource, ?string $type = null): bool
    {
        return false;
    }
}
