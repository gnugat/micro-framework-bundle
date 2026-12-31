<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gnugat\MicroFrameworkBundle\Routing;

use Symfony\Component\Config\Loader\DelegatingLoader as BaseDelegatingLoader;
use Symfony\Component\Routing\RouteCollection;

/**
 * Enables the `utf8` option of the routes, unless they already have one.
 */
class DelegatingLoader extends BaseDelegatingLoader
{
    #[\Override]
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $routes = parent::load($resource, $type);
        foreach ($routes as $route) {
            $route->setOptions($route->getOptions() + ['utf8' => true]);
        }

        return $routes;
    }
}
